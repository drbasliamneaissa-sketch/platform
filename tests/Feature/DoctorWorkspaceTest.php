<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\MedicalCaseFile;
use App\Models\MedicalReport;
use App\Models\User;
use App\Services\DoctorStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DoctorWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private Doctor $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Doctor::factory()->create(['slug' => 'baslimane']);
    }

    public function test_workspace_requires_doctor_role_assignment_and_paid_or_triage_approved_dossier(): void
    {
        $patient = User::factory()->create();
        $assistant = User::factory()->assistant()->create();
        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();

        $draftDossier = MedicalCase::create([
            'doctor_id' => $this->tenant->id,
            'user_id' => $patient->id,
            'assigned_doctor_id' => $doctorA->id,
            'anatomical_region' => 'Spine',
            'clinical_summary' => 'Low back pain awaiting triage.',
            'status' => MedicalCase::STATUS_DRAFT,
            'triage_status' => MedicalCase::TRIAGE_PENDING,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
        ]);

        $approvedDossier = MedicalCase::create([
            'doctor_id' => $this->tenant->id,
            'user_id' => $patient->id,
            'assigned_doctor_id' => $doctorA->id,
            'anatomical_region' => 'Knee',
            'patient_age' => 54,
            'patient_gender' => 'Male',
            'pain_duration' => '6 months',
            'clinical_summary' => 'Medial knee pain climbing stairs.',
            'patient_questions' => 'Is surgery really needed before physiotherapy?',
            'status' => MedicalCase::STATUS_PAID,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_PAID,
            'triage_reviewed_at' => now(),
            'paid_at' => now(),
        ]);

        // Unauthenticated / patient / assistant blocked
        $this->get("/doctor/dossiers/{$approvedDossier->id}/workspace")->assertRedirect('/login');
        $this->actingAs($patient)->get("/doctor/dossiers/{$approvedDossier->id}/workspace")->assertStatus(403);
        $this->actingAs($assistant)->get("/doctor/dossiers/{$approvedDossier->id}/workspace")->assertStatus(403);

        // Unapproved draft dossier blocked even for assigned doctor
        $this->actingAs($doctorA)->get("/doctor/dossiers/{$draftDossier->id}/workspace")->assertStatus(403);

        // Other doctor blocked from dossier assigned to doctorA
        $this->actingAs($doctorB)->get("/doctor/dossiers/{$approvedDossier->id}/workspace")->assertStatus(403);

        // Assigned doctor opens workspace cleanly & creates draft report
        $this->actingAs($doctorA)
            ->get("/doctor/dossiers/{$approvedDossier->id}/workspace")
            ->assertStatus(200)
            ->assertSee('54', false)
            ->assertSee('6 months', false)
            ->assertSee('Is surgery really needed before physiotherapy?', false)
            ->assertSee('lg:h-screen lg:overflow-hidden', false);

        $this->assertDatabaseHas('medical_reports', [
            'doctor_id' => $this->tenant->id,
            'dossier_id' => $approvedDossier->id,
            'doctor_user_id' => $doctorA->id,
            'is_locked' => false,
        ]);
    }

    public function test_private_file_streaming_serves_inline_and_blocks_cross_dossier_access(): void
    {
        Storage::fake('local');

        $patient = User::factory()->create();
        $doctor = User::factory()->doctor()->create();

        $dossierA = MedicalCase::create([
            'doctor_id' => $this->tenant->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Knee',
            'clinical_summary' => 'Paid knee dossier.',
            'status' => MedicalCase::STATUS_PAID,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_PAID,
        ]);

        $dossierB = MedicalCase::create([
            'doctor_id' => $this->tenant->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Hip',
            'clinical_summary' => 'Paid hip dossier.',
            'status' => MedicalCase::STATUS_PAID,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_PAID,
        ]);

        $pathA = DoctorStorage::caseDirectory($this->tenant, $dossierA).'/xray_ap.png';
        Storage::disk('local')->put($pathA, 'fake-png-bytes');

        $fileA = MedicalCaseFile::create([
            'doctor_id' => $this->tenant->id,
            'medical_case_id' => $dossierA->id,
            'original_name' => 'xray_ap.png',
            'file_path' => $pathA,
            'mime_type' => 'image/png',
            'file_size' => 14,
        ]);

        $response = $this->actingAs($doctor)
            ->get("/doctor/dossiers/{$dossierA->id}/files/{$fileA->id}");

        $response->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));

        // Cross-dossier file reference returns 404
        $this->actingAs($doctor)
            ->get("/doctor/dossiers/{$dossierB->id}/files/{$fileA->id}")
            ->assertStatus(404);
    }

    public function test_report_draft_autosave_sign_and_lock_enforcement(): void
    {
        Storage::fake('local');

        $patient = User::factory()->create();
        $doctor = User::factory()->doctor()->create();

        $dossier = MedicalCase::create([
            'doctor_id' => $this->tenant->id,
            'user_id' => $patient->id,
            'assigned_doctor_id' => $doctor->id,
            'anatomical_region' => 'Spine',
            'clinical_summary' => 'Lumbar disc protrusion L5-S1.',
            'status' => MedicalCase::STATUS_PAID,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_PAID,
        ]);

        $report = MedicalReport::create([
            'doctor_id' => $this->tenant->id,
            'dossier_id' => $dossier->id,
            'doctor_user_id' => $doctor->id,
            'language' => 'fr',
        ]);

        // Auto-save partial draft
        $this->actingAs($doctor)
            ->patchJson("/doctor/reports/{$report->id}/draft", [
                'language' => 'ar',
                'plain_summary' => 'انزلاق غضروفي بسيط بدون ضغط عصبي شديد.',
                'scan_verification' => '',
                'treatment_options' => '',
                'next_steps' => '',
                'local_doctor_questions' => '',
            ])
            ->assertStatus(200)
            ->assertJson([
                'status' => 'saved',
                'is_complete' => false,
            ]);

        // Signing incomplete report is rejected
        $this->actingAs($doctor)
            ->post("/doctor/reports/{$report->id}/sign")
            ->assertSessionHasErrors('report');
        $this->assertFalse($report->fresh()->is_locked);

        // Complete all 5 fields
        $this->actingAs($doctor)
            ->patchJson("/doctor/reports/{$report->id}/draft", [
                'language' => 'ar',
                'plain_summary' => 'ملخص طبي واضح.',
                'scan_verification' => 'مطابقة الأشعة مع الأعراض.',
                'treatment_options' => 'علاج تحفظي وتأهيل وظيفي.',
                'next_steps' => 'متابعة لمدة 6 أسابيع.',
                'local_doctor_questions' => 'ما هو برنامج التمارين الأنسب؟',
            ])
            ->assertStatus(200)
            ->assertJson([
                'status' => 'saved',
                'is_complete' => true,
            ]);

        // Sign & Lock
        $this->actingAs($doctor)
            ->post("/doctor/reports/{$report->id}/sign")
            ->assertRedirect("/doctor/dossiers/{$dossier->id}/workspace");

        $report->refresh();
        $dossier->refresh();
        $this->assertTrue($report->is_locked);
        $this->assertNotNull($report->signed_at);
        $this->assertEquals(MedicalCase::STATUS_COMPLETED, $dossier->status);

        // Subsequent draft edits MUST be rejected with HTTP 403
        $this->actingAs($doctor)
            ->patchJson("/doctor/reports/{$report->id}/draft", [
                'language' => 'fr',
                'plain_summary' => 'Tamper attempt after signing.',
            ])
            ->assertStatus(403);
    }

    public function test_clinical_snippets_crud_and_doctor_isolation(): void
    {
        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();

        // Create snippet for doctorA
        $createRes = $this->actingAs($doctorA)
            ->postJson('/doctor/snippets', [
                'section' => 'treatment_options',
                'language' => 'fr',
                'title' => 'Hernie discale - Rééducation conservatrice',
                'content' => 'Privilégier une rééducation lombaire active pendant 6 à 12 semaines.',
            ])
            ->assertStatus(201);

        $snippetId = (int) $createRes->json('snippet.id');

        // List filtered by language/section
        $this->actingAs($doctorA)
            ->getJson('/doctor/snippets?language=fr&section=treatment_options')
            ->assertStatus(200)
            ->assertJsonCount(1, 'snippets');

        $this->actingAs($doctorA)
            ->getJson('/doctor/snippets?language=ar')
            ->assertStatus(200)
            ->assertJsonCount(0, 'snippets');

        // Doctor B cannot see or delete Doctor A's snippet
        $this->actingAs($doctorB)
            ->getJson('/doctor/snippets')
            ->assertStatus(200)
            ->assertJsonCount(0, 'snippets');

        $this->actingAs($doctorB)
            ->deleteJson("/doctor/snippets/{$snippetId}")
            ->assertStatus(403);

        // Doctor A deletes snippet cleanly
        $this->actingAs($doctorA)
            ->deleteJson("/doctor/snippets/{$snippetId}")
            ->assertStatus(200)
            ->assertJson(['deleted' => true]);

        $this->assertDatabaseMissing('clinical_snippets', ['id' => $snippetId]);
    }
}
