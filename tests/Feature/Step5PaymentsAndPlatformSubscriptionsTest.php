<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\Plan;
use App\Models\PlatformSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Step5PaymentsAndPlatformSubscriptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_has_active_subscription_covers_all_statuses_and_dates(): void
    {
        $activeNull = Doctor::factory()->create(['subscription_status' => Doctor::SUB_ACTIVE, 'subscription_ends_at' => null, 'is_active' => true]);
        $activeFuture = Doctor::factory()->create(['subscription_status' => Doctor::SUB_ACTIVE, 'subscription_ends_at' => now()->addMonth(), 'is_active' => true]);
        $trialFuture = Doctor::factory()->create(['subscription_status' => Doctor::SUB_TRIAL, 'subscription_ends_at' => now()->addWeek(), 'is_active' => true]);
        $activeExpired = Doctor::factory()->expired()->create();
        $suspended = Doctor::factory()->suspended()->create();
        $pastDue = Doctor::factory()->create(['subscription_status' => Doctor::SUB_PAST_DUE]);
        $cancelled = Doctor::factory()->create(['subscription_status' => Doctor::SUB_CANCELLED]);
        $inactive = Doctor::factory()->inactive()->create();

        $this->assertTrue($activeNull->hasActiveSubscription());
        $this->assertTrue($activeFuture->hasActiveSubscription());
        $this->assertTrue($trialFuture->hasActiveSubscription());
        $this->assertFalse($activeExpired->hasActiveSubscription());
        $this->assertFalse($suspended->hasActiveSubscription());
        $this->assertFalse($pastDue->hasActiveSubscription());
        $this->assertFalse($cancelled->hasActiveSubscription());
        $this->assertFalse($inactive->hasActiveSubscription());
    }

    public function test_payment_credentials_are_encrypted_at_rest_and_hidden_in_json(): void
    {
        $doctor = Doctor::factory()->create([
            'chargily_secret_key' => 'test_secret_chargily_plain',
            'stripe_webhook_secret' => 'whsec_plain_stripe',
        ]);

        $rawRow = DB::table('doctors')->where('id', $doctor->id)->first();
        $this->assertNotSame('test_secret_chargily_plain', $rawRow->chargily_secret_key);
        $this->assertNotSame('whsec_plain_stripe', $rawRow->stripe_webhook_secret);

        $this->assertSame('test_secret_chargily_plain', $doctor->fresh()->chargily_secret_key);
        $this->assertArrayNotHasKey('chargily_secret_key', $doctor->toArray());
        $this->assertArrayNotHasKey('stripe_webhook_secret', $doctor->toArray());
    }

    public function test_chargily_webhook_resolves_tenant_two_by_secret_and_prevents_cross_tenant_crediting(): void
    {
        $doc1 = Doctor::factory()->create(['slug' => 'baslimane', 'chargily_secret_key' => 'secret_doc_1']);
        $doc2 = Doctor::factory()->create(['slug' => 'khelifi', 'chargily_secret_key' => 'secret_doc_2']);
        $patient = User::factory()->create();

        $plan1 = Plan::create(['doctor_id' => $doc1->id, 'slug' => 'opinion', 'name' => ['fr' => 'T1'], 'description' => ['fr' => 'D'], 'price_dzd' => 5000, 'price_eur' => 5000, 'price_usd' => 5500, 'billing_cycle' => 'one_time', 'features' => ['fr' => []], 'is_active' => true]);
        $plan2 = Plan::create(['doctor_id' => $doc2->id, 'slug' => 'opinion', 'name' => ['fr' => 'T2'], 'description' => ['fr' => 'D'], 'price_dzd' => 8000, 'price_eur' => 8000, 'price_usd' => 8500, 'billing_cycle' => 'one_time', 'features' => ['fr' => []], 'is_active' => true]);

        $case1 = MedicalCase::create([
            'doctor_id' => $doc1->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Knee',
            'clinical_summary' => 'Tenant 1 eligible case.',
            'status' => MedicalCase::STATUS_ELIGIBLE_FOR_PAYMENT,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
        ]);
        $case2 = MedicalCase::create([
            'doctor_id' => $doc2->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Spine',
            'clinical_summary' => 'Tenant 2 eligible case.',
            'status' => MedicalCase::STATUS_ELIGIBLE_FOR_PAYMENT,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
        ]);

        // Cross-tenant attempt: signed with doc2 secret trying to credit doc1 case -> case1 stays UNPAID
        $crossPayload = json_encode([
            'type' => 'checkout.paid',
            'data' => [
                'id' => 'chk_cross_attempt',
                'metadata' => [
                    'user_id' => $patient->id,
                    'plan_id' => $plan2->id,
                    'medical_case_id' => $case1->id,
                ],
            ],
        ]);
        $crossSig = hash_hmac('sha256', $crossPayload, 'secret_doc_2');
        $this->call('POST', '/webhooks/chargily', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_SIGNATURE' => $crossSig,
        ], $crossPayload)->assertStatus(200);

        $this->assertSame(MedicalCase::PAYMENT_UNPAID, $case1->fresh()->payment_status);

        // Valid doc2 webhook credits doc2 case directly (zero commission)
        $validPayload = json_encode([
            'type' => 'checkout.paid',
            'data' => [
                'id' => 'chk_doc2_valid',
                'metadata' => [
                    'user_id' => $patient->id,
                    'plan_id' => $plan2->id,
                    'medical_case_id' => $case2->id,
                ],
            ],
        ]);
        $validSig = hash_hmac('sha256', $validPayload, 'secret_doc_2');
        $this->call('POST', '/webhooks/chargily', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_SIGNATURE' => $validSig,
        ], $validPayload)->assertStatus(200);

        $case2->refresh();
        $this->assertSame(MedicalCase::PAYMENT_PAID, $case2->payment_status);
        $this->assertSame(MedicalCase::STATUS_PAID, $case2->status);
        $this->assertSame($plan2->id, $case2->plan_id);
        $this->assertSame(8000, $plan2->price_dzd);
    }

    public function test_stripe_webhook_resolves_tenant_two_and_checkout_rejects_cross_tenant_plan(): void
    {
        $doc1 = Doctor::factory()->create(['slug' => 'baslimane']);
        $doc2 = Doctor::factory()->create(['slug' => 'khelifi', 'stripe_webhook_secret' => 'whsec_doc_2']);
        $patient = User::factory()->create();

        $plan1 = Plan::create(['doctor_id' => $doc1->id, 'slug' => 'opinion', 'name' => ['fr' => 'T1'], 'description' => ['fr' => 'D'], 'price_dzd' => 5000, 'price_eur' => 5000, 'price_usd' => 5500, 'billing_cycle' => 'one_time', 'features' => ['fr' => []], 'is_active' => true]);
        $plan2 = Plan::create(['doctor_id' => $doc2->id, 'slug' => 'opinion', 'name' => ['fr' => 'T2'], 'description' => ['fr' => 'D'], 'price_dzd' => 8000, 'price_eur' => 9500, 'price_usd' => 9900, 'billing_cycle' => 'one_time', 'features' => ['fr' => []], 'is_active' => true]);

        $case2 = MedicalCase::create([
            'doctor_id' => $doc2->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Hip',
            'clinical_summary' => 'Tenant 2 Stripe case.',
            'status' => MedicalCase::STATUS_ELIGIBLE_FOR_PAYMENT,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
        ]);

        // Patient on doc2 host cannot submit doc1's plan_id
        $this->actingAs($patient)
            ->post("http://khelifi.draissabaslimane.com/dashboard/cases/{$case2->id}/checkout", [
                'plan_id' => $plan1->id,
                'provider' => 'stripe',
                'currency' => 'EUR',
            ])
            ->assertSessionHasErrors('plan_id');

        // Signed Stripe webhook using doc2's webhook secret marks case2 paid
        $timestamp = time();
        $payload = json_encode([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_doc2_123',
                    'client_reference_id' => (string) $patient->id,
                    'metadata' => [
                        'user_id' => (string) $patient->id,
                        'plan_id' => (string) $plan2->id,
                        'medical_case_id' => (string) $case2->id,
                    ],
                ],
            ],
        ]);
        $sig = hash_hmac('sha256', "{$timestamp}.{$payload}", 'whsec_doc_2');
        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$sig}",
        ], $payload)->assertStatus(200);

        $this->assertSame(MedicalCase::PAYMENT_PAID, $case2->fresh()->payment_status);

        // Platform SaaS fixed subscription history record (no commission columns)
        $sub = PlatformSubscription::create([
            'doctor_id' => $doc2->id,
            'plan_name' => 'pro',
            'billing_cycle' => 'monthly',
            'amount' => 15000,
            'currency' => 'DZD',
            'status' => PlatformSubscription::STATUS_ACTIVE,
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        $this->assertSame(1, $doc2->platformSubscriptions()->count());
        $this->assertSame('pro', $sub->plan_name);
    }
}
