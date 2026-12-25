<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\MedicalReport;
use App\Models\Plan;
use App\Models\PlatformSubscription;
use App\Models\SiteContent;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DoctorProvisioningAndMultiSpecialtyTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_admin_can_provision_multi_specialty_doctor_inheriting_full_capabilities(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);
        $platformAdmin = User::where('email', 'admin@draissabaslimane.com')->firstOrFail();

        $this->actingAs($platformAdmin)
            ->get('/admin-platform/doctors/create')
            ->assertStatus(200)
            ->assertSee('Add New Doctor Tenant');

        $response = $this->actingAs($platformAdmin)
            ->post('/admin-platform/doctors', [
                'slug' => 'cardioclinic',
                'full_name' => 'Dr. Karim Meziane',
                'full_name_ar' => 'د. كريم مزيان',
                'specialty' => 'Cardiologie & Médecine Interne',
                'specialty_ar' => 'أمراض القلب والطب الباطني',
                'specialties_input' => 'Cardiology, InternalMedicine, Hypertension',
                'intake_topics_input' => "Arrhythmia\nCoronary Artery Disease\nHeart Failure",
                'order_number' => '88/2019-OR',
                'clinic_name' => 'Cabinet Dr. Meziane',
                'clinic_city' => 'Oran',
                'clinic_country' => 'DZ',
                'email' => 'contact@meziane-cardio.dz',
                'brand_color' => '#0F766E',
                'locales_allowed' => ['fr', 'ar'],
                'purge_days' => 14,
                'default_sla_hours' => 48,
                'subscription_status' => Doctor::SUB_ACTIVE,
                'subscription_ends_at' => now()->addMonth()->toDateString(),
                'doctor_account_email' => 'dr.meziane@example.com',
                'doctor_account_password' => 'StrongPass#2026',
                'assistant_account_name' => 'Nadia Intake',
                'assistant_account_email' => 'assistant.meziane@example.com',
                'assistant_account_password' => 'AssistPass#2026',
                'starter_price_dzd' => 6000,
                'starter_price_eur' => 90,
                'starter_price_usd' => 95,
                'chargily_secret_key' => 'sk_meziane_secret',
                'saas_plan_name' => 'pro',
                'saas_billing_cycle' => 'monthly',
                'saas_amount' => 18000,
                'saas_currency' => 'DZD',
                'photo' => UploadedFile::fake()->image('meziane.jpg', 400, 500),
                'signature' => UploadedFile::fake()->create('sig.png', 20, 'image/png'),
            ]);

        $response->assertRedirect(route('platform.admin.index'));

        $doctor = Doctor::where('slug', 'cardioclinic')->firstOrFail();
        $this->assertSame(['Cardiology', 'InternalMedicine', 'Hypertension'], $doctor->specialtiesList());
        $this->assertSame(['Arrhythmia', 'Coronary Artery Disease', 'Heart Failure'], $doctor->intakeTopics());
        $this->assertSame(48, $doctor->default_sla_hours);
        $this->assertSame(14, $doctor->purge_days);
        $this->assertSame(['fr', 'ar'], $doctor->locales_allowed);
        $this->assertSame('sk_meziane_secret', $doctor->chargily_secret_key);
        $this->assertSame("doctors/{$doctor->id}/signature.png", $doctor->signature_path);
        Storage::disk('local')->assertExists($doctor->signature_path);

        // Staff accounts created and scoped strictly to this tenant
        $doctorUser = User::where('email', 'dr.meziane@example.com')->firstOrFail();
        $assistantUser = User::where('email', 'assistant.meziane@example.com')->firstOrFail();
        $this->assertSame($doctor->id, $doctorUser->doctor_id);
        $this->assertSame('doctor', $doctorUser->role);
        $this->assertSame($doctor->id, $assistantUser->doctor_id);
        $this->assertSame('assistant', $assistantUser->role);

        // 3 starter plans created with custom base pricing & SLA hours
        $plans = Plan::forDoctor($doctor)->orderBy('price_dzd')->get();
        $this->assertCount(3, $plans);
        $this->assertSame(6000, $plans->first()->price_dzd);
        $this->assertSame(48, $plans->first()->sla_hours);

        // All 7 starter CMS sections created with ZERO Baslimane leak
        $this->assertSame(count(SiteContent::SECTION_KEYS), SiteContent::forDoctor($doctor)->count());
        $hero = SiteContent::getSection('hero', 'fr', $doctor);
        $steps = SiteContent::getSection('clinical_steps', 'fr', $doctor);
        $this->assertStringContainsString('Dr. Karim Meziane', $hero['title']);
        $this->assertStringNotContainsString('Baslimane', $hero['title']);
        $this->assertStringNotContainsString('Baslimane', json_encode($steps));

        // Initial fixed SaaS subscription logged
        $this->assertSame(1, PlatformSubscription::where('doctor_id', $doctor->id)->count());

        // Subdomain renders dynamic multi-specialty JSON-LD, custom intake topics, SLA badge & brand color (as guest)
        auth()->logout();
        $this->get('http://cardioclinic.draissabaslimane.com/')
            ->assertStatus(200)
            ->assertSee('--brand: #0F766E;', false)
            ->assertSee('Dr. Karim Meziane')
            ->assertSee('6,000 DZD')
            ->assertSee('48h')
            ->assertSee('Coronary Artery Disease')
            ->assertSee('"medicalSpecialty":["Cardiology","InternalMedicine","Hypertension"]', false)
            ->assertDontSee('Dr. Aïssa Baslimane')
            ->assertDontSee('Orthopedic');

        // Disallowed locale (/en) falls back cleanly to doctor's allowed locale (fr)
        $this->get('http://cardioclinic.draissabaslimane.com/en')
            ->assertStatus(200)
            ->assertSee('lang="fr"', false);

        // Full workflow inheritance: workspace + PDF signing + QR verify works for the new doctor
        $patient = User::factory()->create(['name' => 'Amel Rahmani']);
        $case = MedicalCase::create([
            'doctor_id' => $doctor->id,
            'user_id' => $patient->id,
            'assigned_doctor_id' => $doctorUser->id,
            'anatomical_region' => 'Arrhythmia',
            'clinical_summary' => 'Palpitations for 2 months with Holter ECG attached.',
            'status' => MedicalCase::STATUS_PAID,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_PAID,
        ]);

        $report = MedicalReport::create([
            'doctor_id' => $doctor->id,
            'dossier_id' => $case->id,
            'doctor_user_id' => $doctorUser->id,
            'language' => 'fr',
            'plain_summary' => 'Extrasystoles bénignes.',
            'scan_verification' => 'Holter 24h compatible.',
            'treatment_options' => 'Hygiène de vie et suivi.',
            'next_steps' => 'Contrôle à 3 mois.',
            'local_doctor_questions' => 'Bilan thyroïdien ?',
        ]);

        $this->actingAs($doctorUser)
            ->post("http://cardioclinic.draissabaslimane.com/doctor/reports/{$report->id}/sign")
            ->assertRedirect();

        $report->refresh();
        $this->assertTrue($report->is_locked);
        Storage::disk('local')->assertExists($report->pdf_path);
        $this->assertStringStartsWith("doctors/{$doctor->id}/cases/{$case->id}/", $report->pdf_path);

        $this->get("http://cardioclinic.draissabaslimane.com/verify/{$report->verification_token}")
            ->assertStatus(200)
            ->assertSee('Dr. Karim Meziane')
            ->assertSee('88/2019-OR')
            ->assertSee('Oran, DZ')
            ->assertSee('A. R.')
            ->assertDontSee('Amel Rahmani')
            ->assertDontSee('Baslimane');
    }

    public function test_edit_doctor_updates_specialties_and_preserves_existing_encrypted_secrets_when_blank(): void
    {
        $this->seed(DatabaseSeeder::class);
        $platformAdmin = User::where('email', 'admin@draissabaslimane.com')->firstOrFail();

        $doc = Doctor::factory()->create([
            'slug' => 'multidoc',
            'full_name' => 'Dr. Test Multi',
            'chargily_secret_key' => 'keep_this_secret_value',
            'stripe_webhook_secret' => 'whsec_keep_me',
        ]);

        $this->actingAs($platformAdmin)
            ->get("/admin-platform/doctors/{$doc->id}/edit")
            ->assertStatus(200)
            ->assertSee('Edit Doctor');

        $this->actingAs($platformAdmin)
            ->put("/admin-platform/doctors/{$doc->id}", [
                'full_name' => 'Dr. Test Multi Updated',
                'specialty' => 'Neurologie & Rééducation',
                'specialties_input' => 'Neurology, Rehabilitation',
                'order_number' => '55/2020-DZ',
                'clinic_name' => 'Cabinet Multi',
                'clinic_city' => 'Constantine',
                'clinic_country' => 'DZ',
                'brand_color' => '#1D4ED8',
                'locales_allowed' => ['fr', 'ar', 'en'],
                'purge_days' => 10,
                'default_sla_hours' => 36,
                // Blank secret fields must NOT wipe existing encrypted secrets
                'chargily_secret_key' => '',
                'stripe_webhook_secret' => '',
            ])
            ->assertRedirect(route('platform.admin.index'));

        $doc->refresh();
        $this->assertSame('Dr. Test Multi Updated', $doc->full_name);
        $this->assertSame(['Neurology', 'Rehabilitation'], $doc->specialtiesList());
        $this->assertSame(36, $doc->default_sla_hours);
        $this->assertSame(10, $doc->purge_days);
        $this->assertSame('keep_this_secret_value', $doc->chargily_secret_key);
        $this->assertSame('whsec_keep_me', $doc->stripe_webhook_secret);
    }

    public function test_non_platform_admins_cannot_create_or_edit_doctors(): void
    {
        $this->seed(DatabaseSeeder::class);
        $baslimane = Doctor::where('slug', 'baslimane')->firstOrFail();
        $doctor = User::factory()->doctor()->create(['doctor_id' => $baslimane->id]);

        $this->actingAs($doctor)->get('/admin-platform/doctors/create')->assertStatus(403);
        $this->actingAs($doctor)->post('/admin-platform/doctors', [])->assertStatus(403);
        $this->actingAs($doctor)->get("/admin-platform/doctors/{$baslimane->id}/edit")->assertStatus(403);
        $this->actingAs($doctor)->put("/admin-platform/doctors/{$baslimane->id}", [])->assertStatus(403);
    }
}
