<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\MedicalReport;
use App\Models\User;
use Database\Seeders\DoctorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VerifiedReportPdfAndQrTest extends TestCase
{
    use RefreshDatabase;

    private Doctor $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DoctorSeeder::class);
        $this->tenant = Doctor::where('slug', 'baslimane')->firstOrFail();
    }

    public function test_verify_route_is_throttled(): void
    {
        $route = Route::getRoutes()->getByName('reports.verify');

        $this->assertNotNull($route);
        $this->assertContains('throttle:30,1', $route->gatherMiddleware());
    }

    public function test_signing_french_report_generates_private_pdf_and_validates_public_qr_without_phi(): void
    {
        Storage::fake('local');

        $patient = User::factory()->create([
            'name' => 'Amine Benali',
            'locale' => 'fr',
        ]);
        $doctor = User::factory()->doctor()->create();

        $dossier = MedicalCase::create([
            'doctor_id' => $this->tenant->id,
            'user_id' => $patient->id,
            'assigned_doctor_id' => $doctor->id,
            'anatomical_region' => 'Knee',
            'patient_age' => 42,
            'clinical_summary' => 'Douleur interne du genou droit depuis 4 mois.',
            'status' => MedicalCase::STATUS_PAID,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_PAID,
            'triage_reviewed_at' => now(),
            'paid_at' => now(),
        ]);

        $report = MedicalReport::create([
            'doctor_id' => $this->tenant->id,
            'dossier_id' => $dossier->id,
            'doctor_user_id' => $doctor->id,
            'language' => 'fr',
            'plain_summary' => 'Lésion méniscale dégénérative stable sans blocage articulaire.',
            'scan_verification' => 'Correspondance IRM compatible avec la symptomatologie clinique.',
            'treatment_options' => 'Protocole de rééducation conservatrice prioritaire avant toute chirurgie.',
            'next_steps' => 'Bilan de kinésithérapie sur 6 semaines et réévaluation.',
            'local_doctor_questions' => 'Quels exercices de renforcement quadricipital privilégier ?',
        ]);

        $this->actingAs($doctor)
            ->post(route('doctor.reports.sign', $report))
            ->assertRedirect(route('doctor.dossiers.workspace', $dossier));

        $report->refresh();
        $dossier->refresh();

        $this->assertTrue($report->is_locked);
        $this->assertNotNull($report->signed_at);
        $this->assertNotNull($report->verification_token);
        $this->assertNotNull($report->pdf_path);
        $this->assertEquals($report->pdf_path, $dossier->doctor_report_path);
        $this->assertEquals(MedicalCase::STATUS_COMPLETED, $dossier->status);

        Storage::disk('local')->assertExists($report->pdf_path);
        $pdfBytes = Storage::disk('local')->get($report->pdf_path);
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        $this->assertGreaterThan(5000, strlen($pdfBytes));

        // Authorized download works via private controller route
        $this->actingAs($patient)
            ->get(route('cases.download', ['case' => $dossier, 'type' => 'report']))
            ->assertStatus(200);

        // Public QR verification page returns 200 with ONLY non-PHI metadata
        $verifyResponse = $this->get(route('reports.verify', $report->verification_token));

        $verifyResponse->assertStatus(200)
            ->assertSee($report->verification_token)
            ->assertSee($this->tenant->full_name)
            ->assertSee($this->tenant->order_number)
            ->assertSee($this->tenant->clinic_city)
            ->assertSee($report->signed_at->format('Y-m-d'))
            ->assertSee('A. B.')
            ->assertDontSee('Amine Benali')
            ->assertDontSee('Lésion méniscale dégénérative')
            ->assertDontSee('cases/'.$dossier->id.'/download')
            ->assertDontSee('download/report');
    }

    public function test_signing_arabic_rtl_report_generates_valid_pdf_and_verifies_initials(): void
    {
        Storage::fake('local');

        $patient = User::factory()->create([
            'name' => 'أحمد بلقاسم',
            'locale' => 'ar',
        ]);
        $doctor = User::factory()->doctor()->create();

        $dossier = MedicalCase::create([
            'doctor_id' => $this->tenant->id,
            'user_id' => $patient->id,
            'assigned_doctor_id' => $doctor->id,
            'anatomical_region' => 'العمود الفقري',
            'patient_age' => 38,
            'clinical_summary' => 'ألم أسفل الظهر منذ ثلاثة أشهر.',
            'status' => MedicalCase::STATUS_PAID,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_PAID,
            'triage_reviewed_at' => now(),
            'paid_at' => now(),
        ]);

        $report = MedicalReport::create([
            'doctor_id' => $this->tenant->id,
            'dossier_id' => $dossier->id,
            'doctor_user_id' => $doctor->id,
            'language' => 'ar',
            'plain_summary' => 'انزلاق غضروفي بسيط بدون ضغط عصبي شديد.',
            'scan_verification' => 'صور الرنين المغناطيسي متوافقة مع الأعراض السريرية.',
            'treatment_options' => 'علاج تحفظي وتأهيل وظيفي قبل التفكير في الجراحة.',
            'next_steps' => 'الالتزام ببرنامج إعادة التأهيل لمدة 6 أسابيع.',
            'local_doctor_questions' => 'ما هي التمارين الأنسب لتقوية عضلات الظهر؟',
        ]);

        $this->actingAs($doctor)
            ->post(route('doctor.reports.sign', $report))
            ->assertRedirect(route('doctor.dossiers.workspace', $dossier));

        $report->refresh();

        $this->assertTrue($report->is_locked);
        $this->assertNotNull($report->verification_token);
        Storage::disk('local')->assertExists($report->pdf_path);

        $pdfBytes = Storage::disk('local')->get($report->pdf_path);
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        $this->assertGreaterThan(5000, strlen($pdfBytes));

        $this->get(route('reports.verify', $report->verification_token))
            ->assertStatus(200)
            ->assertSee($report->verification_token)
            ->assertSee($report->patientInitials())
            ->assertDontSee('أحمد بلقاسم')
            ->assertDontSee('انزلاق غضروفي بسيط');
    }

    public function test_invalid_and_unlocked_tokens_return_404_warning_banner(): void
    {
        $patient = User::factory()->create(['name' => 'Secret Patient']);
        $doctor = User::factory()->doctor()->create();

        $dossier = MedicalCase::create([
            'doctor_id' => $this->tenant->id,
            'user_id' => $patient->id,
            'assigned_doctor_id' => $doctor->id,
            'anatomical_region' => 'Shoulder',
            'clinical_summary' => 'Draft summary.',
            'status' => MedicalCase::STATUS_PAID,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_PAID,
        ]);

        $unlockedReport = MedicalReport::create([
            'doctor_id' => $this->tenant->id,
            'dossier_id' => $dossier->id,
            'doctor_user_id' => $doctor->id,
            'language' => 'fr',
            'verification_token' => 'AB-DRAFT-0000-1111',
            'is_locked' => false,
        ]);

        $this->get(route('reports.verify', 'AB-INVALID-9999-XXXX'))
            ->assertStatus(404)
            ->assertSee(__('verify_invalid_title'));

        $this->get(route('reports.verify', $unlockedReport->verification_token))
            ->assertStatus(404)
            ->assertSee(__('verify_invalid_title'))
            ->assertDontSee('Secret Patient');
    }
}
