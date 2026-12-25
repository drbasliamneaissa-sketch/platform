<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    public function test_subscription_is_tenant_scoped_and_submit_draft_always_requires_consents(): void
    {
        Storage::fake('local');

        $doc1 = Doctor::factory()->create(['slug' => 'baslimane']);
        $doc2 = Doctor::factory()->create(['slug' => 'khelifi']);
        $patient = User::factory()->create();

        $plan1 = Plan::create([
            'doctor_id' => $doc1->id,
            'slug' => 'followup',
            'name' => ['fr' => 'Suivi T1'],
            'description' => ['fr' => 'D1'],
            'price_dzd' => 12000,
            'price_eur' => 12000,
            'price_usd' => 13000,
            'billing_cycle' => 'monthly',
            'features' => ['fr' => []],
            'is_active' => true,
        ]);

        // Patient holds active subscription ONLY with doc1
        Subscription::create([
            'user_id' => $patient->id,
            'plan_id' => $plan1->id,
            'provider' => 'stripe',
            'provider_subscription_id' => 'sub_doc1_active',
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(29),
        ]);

        $this->assertTrue($patient->hasActiveSubscription($doc1));
        $this->assertFalse($patient->hasActiveSubscription($doc2));

        // 1. Even for doc1 (subscribed), submitDraft MUST require both legal consent checkboxes
        $case1 = MedicalCase::create([
            'doctor_id' => $doc1->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Knee',
            'clinical_summary' => 'Sufficiently detailed summary for knee follow-up.',
            'dicom_archive_path' => "doctors/{$doc1->id}/cases/1/mri.pdf",
            'status' => MedicalCase::STATUS_DRAFT,
            'triage_status' => MedicalCase::TRIAGE_PENDING,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
        ]);

        $this->actingAs($patient)
            ->post("http://draissabaslimane.com/dashboard/drafts/{$case1->id}/submit", [])
            ->assertSessionHasErrors(['privacy_consent', 'triage_disclaimer']);
        $this->assertSame(MedicalCase::STATUS_DRAFT, $case1->fresh()->status);

        // 2. With doc2 (NOT subscribed), doc1's subscription MUST NOT bypass triage/payment
        $case2 = MedicalCase::create([
            'doctor_id' => $doc2->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Spine',
            'clinical_summary' => 'Sufficiently detailed summary for spine second opinion.',
            'dicom_archive_path' => "doctors/{$doc2->id}/cases/2/mri.pdf",
            'status' => MedicalCase::STATUS_DRAFT,
            'triage_status' => MedicalCase::TRIAGE_PENDING,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
        ]);

        $this->actingAs($patient)
            ->post("http://khelifi.draissabaslimane.com/dashboard/drafts/{$case2->id}/submit", [
                'privacy_consent' => '1',
                'triage_disclaimer' => '1',
            ])
            ->assertRedirect('/dashboard');

        $case2->refresh();
        $this->assertSame(MedicalCase::STATUS_PENDING_TRIAGE, $case2->status);
        $this->assertSame(MedicalCase::PAYMENT_UNPAID, $case2->payment_status);
        $this->assertNotNull($case2->privacy_consent_at);
        $this->assertNotNull($case2->triage_disclaimer_at);
    }

    public function test_paypal_webhook_resolves_tenant_two_on_main_host_and_rejects_malformed_custom_id(): void
    {
        $doc1 = Doctor::factory()->create([
            'slug' => 'baslimane',
            'paypal_client_id' => 'cid_doc1',
            'paypal_secret' => 'sec_doc1',
            'paypal_webhook_id' => 'wh_doc1',
        ]);
        $doc2 = Doctor::factory()->create([
            'slug' => 'khelifi',
            'paypal_client_id' => 'cid_doc2',
            'paypal_secret' => 'sec_doc2',
            'paypal_webhook_id' => 'wh_doc2',
            'paypal_base_url' => 'https://api-m.sandbox.paypal.com',
        ]);
        $patient = User::factory()->create();

        $plan1 = Plan::create([
            'doctor_id' => $doc1->id,
            'slug' => 'opinion',
            'name' => ['fr' => 'T1'],
            'description' => ['fr' => 'D'],
            'price_dzd' => 5000,
            'price_eur' => 5000,
            'price_usd' => 5500,
            'billing_cycle' => 'one_time',
            'features' => ['fr' => []],
            'is_active' => true,
        ]);
        $plan2 = Plan::create([
            'doctor_id' => $doc2->id,
            'slug' => 'opinion',
            'name' => ['fr' => 'T2'],
            'description' => ['fr' => 'D'],
            'price_dzd' => 8000,
            'price_eur' => 8000,
            'price_usd' => 9000,
            'billing_cycle' => 'one_time',
            'features' => ['fr' => []],
            'is_active' => true,
        ]);

        $case2 = MedicalCase::create([
            'doctor_id' => $doc2->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Hip',
            'clinical_summary' => 'Tenant 2 PayPal eligible dossier.',
            'status' => MedicalCase::STATUS_ELIGIBLE_FOR_PAYMENT,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
        ]);

        // 1. Missing/malformed custom_id returns HTTP 401 (never falls back to baslimane)
        $this->postJson('http://draissabaslimane.com/webhooks/paypal', [
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => ['id' => 'CAP_BAD', 'custom_id' => 'invalid'],
        ])->assertStatus(401);

        // 2. Valid webhook for Tenant #2 arriving at main domain credits Tenant #2 dossier
        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'tok_doc2'], 200),
            'https://api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS'], 200),
        ]);

        $this->postJson('http://draissabaslimane.com/webhooks/paypal', [
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'id' => 'CAP_DOC2_OK',
                // Intentionally send foreign plan1 ID to verify plan ownership check skips it
                'custom_id' => "{$patient->id}:{$case2->id}:{$plan1->id}",
            ],
        ])->assertStatus(200);

        $case2->refresh();
        $this->assertSame(MedicalCase::PAYMENT_PAID, $case2->payment_status);
        $this->assertSame(MedicalCase::STATUS_PAID, $case2->status);
        $this->assertSame('paypal', $case2->payment_provider);
        $this->assertNull($case2->plan_id); // foreign plan1 rejected

        // Verify PayPal signature check used doc2's webhook_id
        Http::assertSent(fn ($req) => str_contains($req->url(), 'verify-webhook-signature') && ($req['webhook_id'] ?? null) === 'wh_doc2');

        // 3. Valid plan2 assignment succeeds
        $case2b = MedicalCase::create([
            'doctor_id' => $doc2->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Shoulder',
            'clinical_summary' => 'Tenant 2 PayPal valid plan.',
            'status' => MedicalCase::STATUS_ELIGIBLE_FOR_PAYMENT,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
        ]);

        $this->postJson('http://draissabaslimane.com/webhooks/paypal', [
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'id' => 'CAP_DOC2_PLAN2',
                'custom_id' => "{$patient->id}:{$case2b->id}:{$plan2->id}",
            ],
        ])->assertStatus(200);

        $this->assertSame($plan2->id, $case2b->fresh()->plan_id);
    }

    public function test_dynamic_robots_and_llms_are_tenant_scoped_and_legacy_paths_blocked(): void
    {
        Storage::fake('local');

        $doc1 = Doctor::factory()->create(['slug' => 'baslimane', 'full_name' => 'Dr. Aïssa Baslimane']);
        $doc2 = Doctor::factory()->create([
            'slug' => 'khelifi',
            'full_name' => 'Dr. Nadia Khelifi',
            'email' => 'contact@khelifi.dz',
            'clinic_city' => 'Oran',
            'subscription_status' => Doctor::SUB_SUSPENDED,
            'is_active' => false,
        ]);

        // Dynamic robots.txt & llms.txt work per tenant (even when suspended) with zero Baslimane leak
        $this->get('http://khelifi.draissabaslimane.com/robots.txt')
            ->assertStatus(200)
            ->assertSee('Sitemap: http://khelifi.draissabaslimane.com/sitemap.xml', false)
            ->assertSee('Disallow: /admin-platform', false)
            ->assertDontSee('http://draissabaslimane.com/sitemap.xml', false);

        $this->get('http://khelifi.draissabaslimane.com/llms.txt')
            ->assertStatus(200)
            ->assertSee('Dr. Nadia Khelifi')
            ->assertSee('contact@khelifi.dz')
            ->assertDontSee('Dr. Aïssa Baslimane');

        // Unconditional DoctorStorage::isPathOwnedByDoctor rejects legacy non-doctors/ paths
        $patient = User::factory()->create();
        $case = MedicalCase::create([
            'doctor_id' => $doc1->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Knee',
            'clinical_summary' => 'Legacy path test.',
            'dicom_archive_path' => 'cases/1/legacy.pdf',
            'status' => MedicalCase::STATUS_PAID,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_PAID,
        ]);
        Storage::disk('local')->put('cases/1/legacy.pdf', '%PDF-legacy');

        $this->actingAs($patient)
            ->get("http://draissabaslimane.com/cases/{$case->id}/download/dicom")
            ->assertStatus(403);
    }

    public function test_staff_login_rejects_cross_tenant_staff_cleanly(): void
    {
        $doc1 = Doctor::factory()->create(['slug' => 'baslimane']);
        $doc2 = Doctor::factory()->create(['slug' => 'khelifi']);
        $staff2 = User::factory()->doctor()->create([
            'doctor_id' => $doc2->id,
            'email' => 'dr.khelifi@example.com',
            'password' => bcrypt('SecretStaff#2026'),
        ]);

        $this->post('http://draissabaslimane.com/staff/login', [
            'email' => 'dr.khelifi@example.com',
            'password' => 'SecretStaff#2026',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post('http://khelifi.draissabaslimane.com/staff/login', [
            'email' => 'dr.khelifi@example.com',
            'password' => 'SecretStaff#2026',
        ])->assertRedirect('/doctor/cases');

        $this->assertAuthenticatedAs($staff2);
    }
}
