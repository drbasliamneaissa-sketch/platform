<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\MedicalReport;
use App\Models\PlatformSubscription;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Step6VerifyAndAdminPlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_verify_token_reads_tenant_two_metadata_even_when_suspended_or_expired(): void
    {
        $this->seed(DatabaseSeeder::class);

        $doc2 = Doctor::factory()->create([
            'slug' => 'khelifi',
            'full_name' => 'Dr. Nadia Khelifi',
            'specialty' => 'Rhumatologie & Rachis',
            'order_number' => '99/2021-OR',
            'clinic_city' => 'Oran',
            'clinic_country' => 'DZ',
            'subscription_status' => Doctor::SUB_SUSPENDED,
            'is_active' => false,
        ]);

        $patient = User::factory()->create(['name' => 'Youssef Amrani']);
        $staff2 = User::factory()->doctor()->create(['doctor_id' => $doc2->id]);

        $case2 = MedicalCase::create([
            'doctor_id' => $doc2->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Spine',
            'clinical_summary' => 'Private text never shown on verify.',
            'status' => MedicalCase::STATUS_COMPLETED,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_PAID,
        ]);

        $report2 = MedicalReport::create([
            'doctor_id' => $doc2->id,
            'dossier_id' => $case2->id,
            'doctor_user_id' => $staff2->id,
            'language' => 'fr',
            'plain_summary' => 'Confidential clinical verdict.',
            'scan_verification' => 'OK',
            'treatment_options' => 'Rehab',
            'next_steps' => 'Follow-up',
            'local_doctor_questions' => 'Q1',
            'verification_token' => 'AB-ORAN-2026-TEST',
            'is_locked' => true,
            'signed_at' => now(),
        ]);

        // Public verification works from BOTH main host and suspended subdomain, showing tenant #2 DB data
        foreach (['http://draissabaslimane.com', 'http://khelifi.draissabaslimane.com'] as $host) {
            $this->get("{$host}/verify/{$report2->verification_token}")
                ->assertStatus(200)
                ->assertSee('AB-ORAN-2026-TEST')
                ->assertSee('Dr. Nadia Khelifi')
                ->assertSee('Rhumatologie & Rachis')
                ->assertSee('99/2021-OR')
                ->assertSee('Oran, DZ')
                ->assertSee('Y. A.')
                ->assertDontSee('47/2016-DZ')
                ->assertDontSee('Dr. Aïssa Baslimane')
                ->assertDontSee('Youssef Amrani')
                ->assertDontSee('Confidential clinical verdict.');
        }

        // Suspended tenant #2 public homepage returns clean HTTP 503
        $this->get('http://khelifi.draissabaslimane.com/')->assertStatus(503);

        // Tenant #1 remains completely unaffected (HTTP 200)
        $this->get('http://draissabaslimane.com/')->assertStatus(200);
    }

    public function test_expired_tenant_returns_503_without_blocking_platform_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $expiredDoc = Doctor::factory()->expired()->create(['slug' => 'expired-doc']);
        $platformAdmin = User::where('email', 'admin@draissabaslimane.com')->firstOrFail();

        $this->get('http://expired-doc.draissabaslimane.com/')->assertStatus(503);
        $this->actingAs($platformAdmin)
            ->get('http://expired-doc.draissabaslimane.com/admin-platform')
            ->assertStatus(200)
            ->assertSee($expiredDoc->full_name);
    }

    public function test_admin_platform_access_control_and_manual_subscription_management(): void
    {
        $this->seed(DatabaseSeeder::class);

        $baslimane = Doctor::where('slug', 'baslimane')->firstOrFail();
        $doc2 = Doctor::factory()->suspended()->create(['slug' => 'khelifi']);

        $patient = User::factory()->create();
        $assistant = User::factory()->assistant()->create(['doctor_id' => $baslimane->id]);
        $doctor = User::factory()->doctor()->create(['doctor_id' => $baslimane->id]);
        $tenantOnlyAdmin = User::factory()->admin()->create(['doctor_id' => $baslimane->id]);
        $platformAdmin = User::where('email', 'admin@draissabaslimane.com')->firstOrFail();

        $this->get('/admin-platform')->assertRedirect('/login');
        $this->actingAs($patient)->get('/admin-platform')->assertStatus(403);
        $this->actingAs($assistant)->get('/admin-platform')->assertStatus(403);
        $this->actingAs($doctor)->get('/admin-platform')->assertStatus(403);
        $this->actingAs($tenantOnlyAdmin)->get('/admin-platform')->assertStatus(403);

        // Platform admin views dashboard & toggles tenant active flag
        $this->actingAs($platformAdmin)
            ->get('/admin-platform')
            ->assertStatus(200)
            ->assertSee('baslimane')
            ->assertSee('khelifi');

        $this->actingAs($platformAdmin)
            ->patch("/admin-platform/doctors/{$doc2->id}/toggle-active")
            ->assertRedirect('/admin-platform');
        $this->assertFalse($doc2->fresh()->is_active);

        $this->actingAs($platformAdmin)
            ->patch("/admin-platform/doctors/{$doc2->id}/toggle-active")
            ->assertRedirect('/admin-platform');
        $this->assertTrue($doc2->fresh()->is_active);

        // Log & activate manual SaaS subscription (fixed fee — zero commission)
        $endsAt = now()->addMonth()->toDateString();
        $this->actingAs($platformAdmin)
            ->post("/admin-platform/doctors/{$doc2->id}/subscriptions", [
                'plan_name' => 'pro',
                'billing_cycle' => 'monthly',
                'amount' => 15000,
                'currency' => 'DZD',
                'status' => PlatformSubscription::STATUS_ACTIVE,
                'starts_at' => now()->toDateString(),
                'ends_at' => $endsAt,
                'notes' => 'Virement bancaire reçu',
            ])
            ->assertRedirect('/admin-platform');

        $doc2->refresh();
        $this->assertTrue($doc2->hasActiveSubscription());
        $this->assertSame(Doctor::SUB_ACTIVE, $doc2->subscription_status);
        $this->assertDatabaseHas('platform_subscriptions', [
            'doctor_id' => $doc2->id,
            'plan_name' => 'pro',
            'amount' => 15000,
            'currency' => 'DZD',
        ]);

        // Once renewed, tenant #2 space is live again (HTTP 200)
        $this->get('http://khelifi.draissabaslimane.com/')->assertStatus(200);
    }
}
