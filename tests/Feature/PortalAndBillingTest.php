<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\DossierPurgeAudit;
use App\Models\MedicalCase;
use App\Models\Plan;
use App\Models\User;
use App\Notifications\CaseEligibilityUpdated;
use Database\Seeders\DoctorSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalAndBillingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DoctorSeeder::class);
        $this->seed(PlanSeeder::class);
    }

    public function test_auth_and_portal_pages_render_in_fr_en_and_ar_rtl_and_pricing_requires_eligibility(): void
    {
        $user = User::factory()->create();

        // Guest users cannot view /pricing publicly
        $this->get('/pricing')->assertRedirect('/login');

        foreach (['fr' => 'ltr', 'en' => 'ltr', 'ar' => 'rtl'] as $locale => $dir) {
            auth()->logout();

            $this->withSession(['locale' => $locale])
                ->get('/login')
                ->assertStatus(200)
                ->assertSee('dir="'.$dir.'"', false)
                ->assertSee('lang="'.$locale.'"', false);

            $this->withSession(['locale' => $locale])
                ->get('/register')
                ->assertStatus(200)
                ->assertSee('dir="'.$dir.'"', false);

            // Patient without eligible dossier visiting /pricing is calmly redirected back to /dashboard
            $this->actingAs($user)
                ->withSession(['locale' => $locale])
                ->get('/pricing')
                ->assertRedirect('/dashboard');

            $this->actingAs($user)
                ->withSession(['locale' => $locale])
                ->get('/dashboard')
                ->assertStatus(200)
                ->assertSee('dir="'.$dir.'"', false)
                ->assertDontSee('Free Account', false);
        }
    }

    public function test_patient_cannot_access_doctor_workspace(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $doctor = User::factory()->doctor()->create();

        $this->actingAs($patient)->get('/doctor/cases')->assertStatus(403);
        $this->actingAs($doctor)->get('/doctor/cases')->assertStatus(200);
    }

    public function test_account_first_lifecycle_triage_eligibility_unlock_and_verified_payment_webhooks(): void
    {
        Storage::fake('local');
        Notification::fake();

        $patient = User::factory()->create();
        $otherPatient = User::factory()->create();
        $doctor = User::factory()->doctor()->create();
        $writtenPlan = Plan::where('slug', 'second-opinion')->firstOrFail();

        // 1. Upload fails if legal consents are missing, succeeds once checked & logs timestamps/IP
        $mriFile = UploadedFile::fake()->create('knee_mri.zip', 250, 'application/zip');
        $this->actingAs($patient)
            ->post('/dashboard/drafts', [
                'anatomical_region' => 'Knee',
                'clinical_summary' => 'Anterior knee pain worsening on stairs over 5 months with MRI available.',
                'medical_file' => $mriFile,
            ])
            ->assertSessionHasErrors(['privacy_consent', 'triage_disclaimer']);

        $this->assertEquals(0, MedicalCase::count());

        $this->actingAs($patient)
            ->post('/dashboard/drafts', [
                'anatomical_region' => 'Knee',
                'clinical_summary' => 'Anterior knee pain worsening on stairs over 5 months with MRI available.',
                'medical_file' => $mriFile,
                'privacy_consent' => '1',
                'triage_disclaimer' => '1',
            ])
            ->assertRedirect('/dashboard');

        $case = MedicalCase::firstOrFail();
        $this->assertEquals(MedicalCase::STATUS_DRAFT, $case->status);
        $this->assertEquals(MedicalCase::TRIAGE_PENDING, $case->triage_status);
        $this->assertNotNull($case->privacy_consent_at);
        $this->assertNotNull($case->triage_disclaimer_at);
        $this->assertSame('v1.0', $case->consent_version);
        $this->assertNotNull($case->consent_ip);
        $this->assertEquals(75, $case->readinessScore());
        $this->assertTrue($case->isReadyForTriage());
        Storage::disk('local')->assertExists($case->dicom_archive_path);

        // Unsigned public /storage/... must remain forbidden (403)
        $this->get('/storage/'.$case->dicom_archive_path)->assertStatus(403);

        // Before eligibility confirmation, fees are hidden and checkout is forbidden (403)
        $this->actingAs($patient)
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertDontSee('5,000 DZD', false);

        $this->actingAs($patient)
            ->post("/dashboard/cases/{$case->id}/checkout", [
                'plan_id' => $writtenPlan->id,
                'provider' => 'chargily',
                'currency' => 'DZD',
            ])
            ->assertStatus(403);

        // 2. Patient submits complete file to clinical triage queue (requires consent checkboxes)
        $this->actingAs($patient)
            ->post("/dashboard/cases/{$case->id}/triage", [])
            ->assertSessionHasErrors(['privacy_consent', 'triage_disclaimer']);

        $this->actingAs($patient)
            ->post("/dashboard/cases/{$case->id}/triage", [
                'privacy_consent' => '1',
                'triage_disclaimer' => '1',
            ])
            ->assertRedirect('/dashboard');

        $case->refresh();
        $this->assertEquals(MedicalCase::STATUS_PENDING_TRIAGE, $case->status);
        $this->assertEquals(MedicalCase::TRIAGE_PENDING, $case->triage_status);

        // 3. Doctor sees case in Pending Triage Queue & accepts case -> triage_approved unlocks consultation
        $this->actingAs($doctor)
            ->get('/doctor/cases')
            ->assertStatus(200)
            ->assertSee('Knee');

        $this->actingAs($doctor)
            ->post("/doctor/cases/{$case->id}/triage", [
                'decision' => 'approve',
                'triage_note' => 'MRI series readable and suitable for remote second opinion.',
            ])
            ->assertRedirect("/doctor/cases/{$case->id}");

        $case->refresh();
        $this->assertEquals(MedicalCase::STATUS_ELIGIBLE_FOR_PAYMENT, $case->status);
        $this->assertEquals(MedicalCase::TRIAGE_APPROVED, $case->triage_status);
        $this->assertNotNull($case->triage_reviewed_at);
        $this->assertNotNull($case->triaged_at);
        $this->assertEquals(100, $case->readinessScore());

        Notification::assertSentTo($patient, CaseEligibilityUpdated::class);

        // 4. Eligible patient now sees fee tiers in /dashboard & can create server-enforced checkout
        $this->actingAs($patient)
            ->withSession(['locale' => 'en'])
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('5,000 DZD', false)
            ->assertSee('7,000 DZD', false)
            ->assertSee('12,000 DZD', false);

        config()->set('services.chargily.secret', 'chargily_test_secret');
        config()->set('services.chargily.base_url', 'https://pay.chargily.net/test/api/v2');
        config()->set('services.stripe.secret', 'sk_test_123');

        Http::fake([
            'https://pay.chargily.net/test/api/v2/checkouts' => Http::response([
                'checkout_url' => 'https://pay.chargily.net/test/checkouts/chk_case_1',
            ], 201),
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'url' => 'https://checkout.stripe.com/c/pay/cs_case_1',
            ], 200),
        ]);

        $this->actingAs($patient)
            ->post("/dashboard/cases/{$case->id}/checkout", [
                'plan_id' => $writtenPlan->id,
                'provider' => 'chargily',
                'currency' => 'DZD',
            ])
            ->assertRedirect('https://pay.chargily.net/test/checkouts/chk_case_1');

        Http::assertSent(function ($request) use ($case) {
            return $request['amount'] === 5000
                && ($request['metadata']['medical_case_id'] ?? null) === (string) $case->id;
        });

        // 5. Chargily HMAC-verified webhook transitions case -> paid
        $chargilyPayload = json_encode([
            'type' => 'checkout.paid',
            'data' => [
                'id' => 'chk_case_1',
                'metadata' => [
                    'user_id' => (string) $patient->id,
                    'plan_id' => (string) $writtenPlan->id,
                    'medical_case_id' => (string) $case->id,
                ],
            ],
        ]);
        $chargilySig = hash_hmac('sha256', $chargilyPayload, 'chargily_test_secret');

        $this->call('POST', '/webhooks/chargily', [], [], [], [
            'HTTP_SIGNATURE' => $chargilySig,
            'CONTENT_TYPE' => 'application/json',
        ], $chargilyPayload)->assertStatus(200);

        $case->refresh();
        $this->assertEquals(MedicalCase::STATUS_PAID, $case->status);
        $this->assertEquals('chargily', $case->payment_provider);
        $this->assertNotNull($case->paid_at);

        // 6. Doctor uploads private PDF report & completes consultation
        $pdf = UploadedFile::fake()->create('specialist_report.pdf', 120, 'application/pdf');
        $this->actingAs($doctor)
            ->patch("/doctor/cases/{$case->id}", [
                'status' => 'completed',
                'doctor_notes' => 'Conservative rehabilitation recommended for 12 weeks.',
                'doctor_report' => $pdf,
            ])
            ->assertRedirect("/doctor/cases/{$case->id}");

        $case->refresh();
        $this->assertEquals(MedicalCase::STATUS_COMPLETED, $case->status);
        Storage::disk('local')->assertExists($case->doctor_report_path);

        $this->actingAs($patient)->get("/cases/{$case->id}/download/report")->assertStatus(200);
        $this->actingAs($otherPatient)->get("/cases/{$case->id}/download/report")->assertStatus(403);
    }

    public function test_stripe_webhook_marks_eligible_case_as_paid(): void
    {
        $patient = User::factory()->create();
        $plan = Plan::where('slug', 'video-consultation')->firstOrFail();

        $case = MedicalCase::create([
            'doctor_id' => Doctor::where('slug', 'baslimane')->value('id'),
            'user_id' => $patient->id,
            'anatomical_region' => 'Spine',
            'clinical_summary' => 'Lumbar disc protrusion L5-S1 with intermittent radicular pain.',
            'status' => MedicalCase::STATUS_ELIGIBLE_FOR_PAYMENT,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
            'triage_reviewed_at' => now(),
            'triaged_at' => now(),
        ]);

        config()->set('services.stripe.webhook_secret', 'whsec_test_123');
        $timestamp = time();
        $stripePayload = json_encode([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_case_stripe_1',
                    'client_reference_id' => (string) $patient->id,
                    'metadata' => [
                        'user_id' => (string) $patient->id,
                        'plan_id' => (string) $plan->id,
                        'medical_case_id' => (string) $case->id,
                    ],
                ],
            ],
        ]);
        $stripeSig = hash_hmac('sha256', "{$timestamp}.{$stripePayload}", 'whsec_test_123');

        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$stripeSig}",
            'CONTENT_TYPE' => 'application/json',
        ], $stripePayload)->assertStatus(200);

        $case->refresh();
        $this->assertEquals(MedicalCase::STATUS_PAID, $case->status);
        $this->assertEquals('stripe', $case->payment_provider);
        $this->assertEquals($plan->id, $case->plan_id);
    }

    public function test_doctor_can_decline_case_and_refer_to_emergency_care(): void
    {
        $patient = User::factory()->create();
        $doctor = User::factory()->doctor()->create();

        $case = MedicalCase::create([
            'doctor_id' => Doctor::where('slug', 'baslimane')->value('id'),
            'user_id' => $patient->id,
            'anatomical_region' => 'Spine',
            'clinical_summary' => 'Acute progressive bilateral leg weakness and sphincter symptoms.',
            'status' => MedicalCase::STATUS_PENDING_TRIAGE,
        ]);

        $this->actingAs($doctor)
            ->post("/doctor/cases/{$case->id}/triage", [
                'decision' => 'decline_er',
                'triage_note' => 'Potential cauda equina red flags: immediate in-person emergency evaluation required.',
            ])
            ->assertRedirect("/doctor/cases/{$case->id}");

        $case->refresh();
        $this->assertEquals(MedicalCase::STATUS_DECLINED_ER, $case->status);
        $this->assertSame('Potential cauda equina red flags: immediate in-person emergency evaluation required.', $case->triage_note);

        // Database notification recorded and shown in dashboard without payment options
        $this->actingAs($patient)
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Potential cauda equina red flags', false)
            ->assertDontSee('5,000 DZD', false);
    }

    public function test_case_draft_deletion_and_private_storage_isolation(): void
    {
        Storage::fake('local');

        $patient = User::factory()->create();
        $otherPatient = User::factory()->create();

        $draftFile = UploadedFile::fake()->create('hip_xray.pdf', 120, 'application/pdf');
        $this->actingAs($patient)
            ->post('/dashboard/drafts', [
                'anatomical_region' => 'Hip',
                'clinical_summary' => 'Left hip stiffness with morning discomfort for 3 months.',
                'medical_file' => $draftFile,
                'privacy_consent' => '1',
                'triage_disclaimer' => '1',
            ])
            ->assertRedirect('/dashboard');

        $draft = MedicalCase::firstOrFail();
        $this->assertFileDoesNotExist(public_path($draft->dicom_archive_path));
        $this->assertFileDoesNotExist(public_path('storage/'.$draft->dicom_archive_path));

        // Other patient cannot edit, submit triage, or delete
        $this->actingAs($otherPatient)
            ->patch("/dashboard/cases/{$draft->id}", [
                'anatomical_region' => 'Knee',
                'clinical_summary' => 'Unauthorized edit attempt on foreign dossier.',
            ])
            ->assertStatus(403);

        $this->actingAs($otherPatient)
            ->delete("/dashboard/drafts/{$draft->id}")
            ->assertStatus(403);

        // Owner can delete draft cleanly
        $this->actingAs($patient)
            ->delete("/dashboard/drafts/{$draft->id}")
            ->assertRedirect('/dashboard');

        $this->assertDatabaseMissing('medical_cases', ['id' => $draft->id]);
    }

    public function test_role_aware_login_and_staff_portal_redirects(): void
    {
        $doctor = User::factory()->doctor()->create();
        $assistant = User::factory()->assistant()->create();
        $patient = User::factory()->create(['role' => 'patient']);

        // Shared /login routes staff straight to their clinical workspace
        $this->post('/login', [
            'email' => $doctor->email,
            'password' => 'password',
        ])->assertRedirect('/doctor/cases');
        $this->post('/logout');

        $this->post('/login', [
            'email' => $assistant->email,
            'password' => 'password',
        ])->assertRedirect('/assistant/cases');
        $this->post('/logout');

        // Dedicated /staff/login rejects patients and admits doctors/assistants
        $this->get('/staff/login')->assertStatus(200);

        $this->post('/staff/login', [
            'email' => $patient->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/staff/login', [
            'email' => $assistant->email,
            'password' => 'password',
        ])->assertRedirect('/assistant/cases');
        $this->assertAuthenticatedAs($assistant);
    }

    public function test_assistant_can_screen_intake_and_request_docs_without_doctor_report_access(): void
    {
        Storage::fake('local');
        Notification::fake();

        $patient = User::factory()->create();
        $assistant = User::factory()->assistant()->create();
        $doctor = User::factory()->doctor()->create();

        $case = MedicalCase::create([
            'doctor_id' => Doctor::where('slug', 'baslimane')->value('id'),
            'user_id' => $patient->id,
            'anatomical_region' => 'Shoulder',
            'clinical_summary' => 'Rotator cuff pain when lifting arm overhead for 2 months.',
            'status' => MedicalCase::STATUS_PENDING_TRIAGE,
        ]);

        // Assistant can inspect /assistant/cases and request clearer scans
        $this->actingAs($assistant)
            ->get('/assistant/cases')
            ->assertStatus(200)
            ->assertSee('Shoulder');

        $this->actingAs($assistant)
            ->post("/assistant/cases/{$case->id}/intake", [
                'action' => 'request_docs',
                'assistant_notes' => 'Uploaded archive was corrupt; please re-upload complete DICOM .zip.',
            ])
            ->assertRedirect("/assistant/cases/{$case->id}");

        $case->refresh();
        $this->assertEquals(MedicalCase::STATUS_DOCUMENTS_REQUESTED, $case->status);
        $this->assertSame('Uploaded archive was corrupt; please re-upload complete DICOM .zip.', $case->assistant_notes);
        Notification::assertSentTo($patient, CaseEligibilityUpdated::class);

        // Patient sees assistant note in /dashboard & can upload replacement file + resubmit
        $this->actingAs($patient)
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Uploaded archive was corrupt', false);

        $replacement = UploadedFile::fake()->create('shoulder_dicom.zip', 300, 'application/zip');
        $this->actingAs($patient)
            ->patch("/dashboard/cases/{$case->id}", [
                'anatomical_region' => 'Shoulder',
                'clinical_summary' => 'Rotator cuff pain with MRI CD uploaded cleanly.',
                'medical_file' => $replacement,
            ])
            ->assertRedirect('/dashboard');

        // Assistant marks intake verified for Doctor triage
        $this->actingAs($assistant)
            ->post("/assistant/cases/{$case->id}/intake", [
                'action' => 'verify',
                'assistant_notes' => 'All sagittal and coronal MRI slices verified readable.',
            ])
            ->assertRedirect("/assistant/cases/{$case->id}");

        $case->refresh();
        $this->assertEquals(MedicalCase::STATUS_PENDING_TRIAGE, $case->status);
        $this->assertNotNull($case->intake_verified_at);
        $this->assertEquals($assistant->id, $case->intake_verified_by);

        // Assistant MUST be blocked (403) from Doctor workspace, payment unlock triage, & PDF reports
        $this->actingAs($assistant)->get('/doctor/cases')->assertStatus(403);
        $this->actingAs($assistant)
            ->post("/doctor/cases/{$case->id}/triage", ['decision' => 'approve'])
            ->assertStatus(403);
        $this->actingAs($assistant)
            ->patch("/doctor/cases/{$case->id}", ['status' => 'completed'])
            ->assertStatus(403);

        // Doctor sees assistant pre-verification inside /doctor/cases/{id}
        $this->actingAs($doctor)
            ->withSession(['locale' => 'en'])
            ->get("/doctor/cases/{$case->id}")
            ->assertStatus(200)
            ->assertSee('All sagittal and coronal MRI slices verified readable.', false);
    }

    public function test_dossiers_purge_expired_deletes_files_after_seven_days_and_keeps_anonymized_audit(): void
    {
        Storage::fake('local');

        $patient = User::factory()->create();
        $consentAt = now()->subDays(9);

        $baslimaneId = Doctor::where('slug', 'baslimane')->value('id');

        // 1. Rejected dossier reviewed 8 days ago -> MUST purge
        $rejectedCase = MedicalCase::create([
            'doctor_id' => $baslimaneId,
            'user_id' => $patient->id,
            'anatomical_region' => 'Spine',
            'clinical_summary' => 'Sensitive clinical history to redact.',
            'dicom_archive_path' => 'cases/1/rejected_scan.zip',
            'status' => MedicalCase::STATUS_DECLINED_ER,
            'triage_status' => MedicalCase::TRIAGE_REJECTED,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
            'triage_reviewed_at' => now()->subDays(8),
            'privacy_consent_at' => $consentAt,
            'triage_disclaimer_at' => $consentAt,
            'consent_version' => 'v1.0',
            'consent_ip' => '192.0.2.10',
        ]);
        Storage::disk('local')->put("cases/{$rejectedCase->id}/rejected_scan.zip", 'scan-bytes');
        $rejectedCase->update(['dicom_archive_path' => "cases/{$rejectedCase->id}/rejected_scan.zip"]);

        // 2. Approved & unpaid dossier reviewed 8 days ago -> MUST purge
        $unpaidCase = MedicalCase::create([
            'doctor_id' => $baslimaneId,
            'user_id' => $patient->id,
            'anatomical_region' => 'Knee',
            'clinical_summary' => 'Approved unpaid clinical summary.',
            'status' => MedicalCase::STATUS_ELIGIBLE_FOR_PAYMENT,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
            'triage_reviewed_at' => now()->subDays(8),
            'privacy_consent_at' => $consentAt,
            'triage_disclaimer_at' => $consentAt,
            'consent_version' => 'v1.0',
            'consent_ip' => '192.0.2.11',
        ]);
        Storage::disk('local')->put("cases/{$unpaidCase->id}/unpaid_mri.zip", 'scan-bytes');
        $unpaidCase->update(['dicom_archive_path' => "cases/{$unpaidCase->id}/unpaid_mri.zip"]);

        // 3. Approved & paid dossier reviewed 10 days ago -> MUST NOT purge
        $paidCase = MedicalCase::create([
            'doctor_id' => $baslimaneId,
            'user_id' => $patient->id,
            'anatomical_region' => 'Hip',
            'clinical_summary' => 'Paid consultation dossier preserved.',
            'status' => MedicalCase::STATUS_PAID,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_PAID,
            'triage_reviewed_at' => now()->subDays(10),
            'paid_at' => now()->subDays(9),
        ]);
        Storage::disk('local')->put("cases/{$paidCase->id}/paid_mri.zip", 'scan-bytes');
        $paidCase->update(['dicom_archive_path' => "cases/{$paidCase->id}/paid_mri.zip"]);

        // 4. Rejected dossier reviewed only 3 days ago -> MUST NOT purge yet
        $recentRejectedCase = MedicalCase::create([
            'doctor_id' => $baslimaneId,
            'user_id' => $patient->id,
            'anatomical_region' => 'Shoulder',
            'clinical_summary' => 'Recent rejection under 7-day window.',
            'status' => MedicalCase::STATUS_DECLINED_ER,
            'triage_status' => MedicalCase::TRIAGE_REJECTED,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
            'triage_reviewed_at' => now()->subDays(3),
        ]);
        Storage::disk('local')->put("cases/{$recentRejectedCase->id}/recent_scan.zip", 'scan-bytes');
        $recentRejectedCase->update(['dicom_archive_path' => "cases/{$recentRejectedCase->id}/recent_scan.zip"]);

        $this->artisan('dossiers:purge-expired')
            ->expectsOutput('Purged 2 expired dossier(s).')
            ->assertExitCode(0);

        // Purged files removed, personal paths/IP scrubbed, anonymized audit created
        Storage::disk('local')->assertMissing("cases/{$rejectedCase->id}/rejected_scan.zip");
        Storage::disk('local')->assertMissing("cases/{$unpaidCase->id}/unpaid_mri.zip");

        $rejectedCase->refresh();
        $unpaidCase->refresh();
        $this->assertNull($rejectedCase->dicom_archive_path);
        $this->assertNull($rejectedCase->consent_ip);
        $this->assertNotNull($rejectedCase->files_purged_at);
        $this->assertSame('[EXPIRED DOSSIER REDACTED]', $rejectedCase->clinical_summary);
        $this->assertNull($unpaidCase->dicom_archive_path);
        $this->assertNotNull($unpaidCase->files_purged_at);

        $this->assertEquals(2, DossierPurgeAudit::count());
        $this->assertDatabaseHas('dossier_purge_audits', [
            'medical_case_id' => $rejectedCase->id,
            'triage_status' => MedicalCase::TRIAGE_REJECTED,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
            'consent_version' => 'v1.0',
        ]);
        $this->assertDatabaseHas('dossier_purge_audits', [
            'medical_case_id' => $unpaidCase->id,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
        ]);

        // Paid & recent dossiers stay untouched
        Storage::disk('local')->assertExists("cases/{$paidCase->id}/paid_mri.zip");
        Storage::disk('local')->assertExists("cases/{$recentRejectedCase->id}/recent_scan.zip");
        $this->assertNull($paidCase->fresh()->files_purged_at);
        $this->assertNull($recentRejectedCase->fresh()->files_purged_at);
    }
}
