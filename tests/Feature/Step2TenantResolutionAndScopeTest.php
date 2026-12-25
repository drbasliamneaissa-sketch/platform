<?php

namespace Tests\Feature;

use App\Models\ClinicalSnippet;
use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\MedicalCaseFile;
use App\Models\MedicalGuide;
use App\Models\MedicalReport;
use App\Models\Plan;
use App\Models\Post;
use App\Models\SiteContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Step2TenantResolutionAndScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_identify_doctor_resolves_subdomain_and_falls_back_to_baslimane(): void
    {
        $baslimane = Doctor::factory()->create(['slug' => 'baslimane', 'full_name' => 'Dr. Aïssa Baslimane']);
        $khelifi = Doctor::factory()->create(['slug' => 'khelifi', 'full_name' => 'Dr. Nadia Khelifi']);

        // Main domain -> tenant #1 (baslimane)
        $this->get('http://draissabaslimane.com/')->assertStatus(200);
        $this->assertSame($baslimane->id, currentDoctor()?->id);

        // Known subdomain -> tenant #2 (khelifi)
        $this->get('http://khelifi.draissabaslimane.com/')->assertStatus(200);
        $this->assertSame($khelifi->id, currentDoctor()?->id);

        // Generic wildcard host -> tenant #2
        $this->get('http://khelifi.exemple.com/')->assertStatus(200);
        $this->assertSame($khelifi->id, currentDoctor()?->id);

        // Unknown subdomain -> fallback to baslimane
        $this->get('http://unknown-doc.draissabaslimane.com/')->assertStatus(200);
        $this->assertSame($baslimane->id, currentDoctor()?->id);

        // Localhost IP -> fallback to baslimane
        $this->get('http://127.0.0.1/')->assertStatus(200);
        $this->assertSame($baslimane->id, currentDoctor()?->id);
    }

    public function test_belongs_to_doctor_scope_isolates_all_tenant_models_and_autofills_doctor_id(): void
    {
        $doctor1 = Doctor::factory()->create(['slug' => 'baslimane']);
        $doctor2 = Doctor::factory()->create(['slug' => 'khelifi']);
        $patient = User::factory()->create();
        $staff1 = User::factory()->doctor()->create(['doctor_id' => $doctor1->id]);
        $staff2 = User::factory()->doctor()->create(['doctor_id' => $doctor2->id]);

        // Seed tenant 1 records using auto-fill
        app()->instance('currentDoctor', $doctor1);
        $case1 = MedicalCase::create(['user_id' => $patient->id, 'anatomical_region' => 'Knee', 'clinical_summary' => 'T1 case', 'status' => MedicalCase::STATUS_DRAFT]);
        $file1 = MedicalCaseFile::create(['medical_case_id' => $case1->id, 'original_name' => 't1.png', 'file_path' => 't1.png', 'mime_type' => 'image/png', 'file_size' => 10]);
        $report1 = MedicalReport::create(['dossier_id' => $case1->id, 'doctor_user_id' => $staff1->id, 'language' => 'fr']);
        $snip1 = ClinicalSnippet::create(['doctor_user_id' => $staff1->id, 'section' => 'plain_summary', 'language' => 'fr', 'title' => 'T1', 'content' => 'C1']);
        $post1 = Post::create(['author_id' => $staff1->id, 'category' => 'knee', 'title_ar' => 'ت1', 'title_fr' => 'T1', 'title_en' => 'T1', 'slug_ar' => 't1-ar', 'slug_fr' => 't1-fr', 'slug_en' => 't1-en', 'body_ar' => 'ب', 'body_fr' => 'b', 'body_en' => 'b', 'is_published' => true]);
        $guide1 = MedicalGuide::create(['category' => 'knee', 'slug_ar' => 'g1-ar', 'slug_fr' => 'g1-fr', 'title_ar' => 'د1', 'title_fr' => 'G1', 'direct_answer_ar' => 'ج', 'direct_answer_fr' => 'R', 'body_ar' => 'م', 'body_fr' => 'C', 'is_published' => true]);
        $sc1 = SiteContent::create(['section_key' => 'hero', 'content_fr' => ['title' => 'Hero T1']]);
        $plan1 = Plan::create(['slug' => 'basic', 'name' => ['fr' => 'T1'], 'description' => ['fr' => 'D1'], 'price_dzd' => 5000, 'price_eur' => 5000, 'price_usd' => 5000, 'billing_cycle' => 'one_time', 'features' => ['fr' => []], 'is_active' => true]);

        $this->assertSame($doctor1->id, $case1->doctor_id);
        $this->assertSame($doctor1->id, $file1->doctor_id);
        $this->assertSame($doctor1->id, $report1->doctor_id);
        $this->assertSame($doctor1->id, $snip1->doctor_id);
        $this->assertSame($doctor1->id, $post1->doctor_id);
        $this->assertSame($doctor1->id, $guide1->doctor_id);
        $this->assertSame($doctor1->id, $sc1->doctor_id);
        $this->assertSame($doctor1->id, $plan1->doctor_id);
        $this->assertSame($doctor1->id, $case1->doctor->id);

        // Switch context to tenant 2 -> ZERO tenant 1 records visible
        app()->instance('currentDoctor', $doctor2);
        $this->assertSame(0, MedicalCase::count());
        $this->assertSame(0, MedicalCaseFile::count());
        $this->assertSame(0, MedicalReport::count());
        $this->assertSame(0, ClinicalSnippet::count());
        $this->assertSame(0, Post::count());
        $this->assertSame(0, MedicalGuide::count());
        $this->assertSame(0, SiteContent::count());
        $this->assertSame(0, Plan::count());

        // Cross-tenant lookup returns null
        $this->assertNull(MedicalCase::find($case1->id));
        $this->assertNull(Plan::find($plan1->id));

        // Explicit forDoctor() accesses tenant 1 cleanly
        $this->assertSame(1, MedicalCase::forDoctor($doctor1)->count());
        $this->assertSame(1, Plan::forDoctor($doctor1)->count());

        // Creating under tenant 2 auto-fills doctor_id = doctor2->id
        $case2 = MedicalCase::create(['user_id' => $patient->id, 'anatomical_region' => 'Hip', 'clinical_summary' => 'T2 case', 'status' => MedicalCase::STATUS_DRAFT]);
        $this->assertSame($doctor2->id, $case2->doctor_id);

        // Users table is intentionally NOT globally scoped by doctor_id
        $this->assertSame(3, User::count());

        // Route model binding blocks cross-tenant access on HTTP requests
        $this->actingAs($staff2)
            ->get("http://khelifi.draissabaslimane.com/doctor/cases/{$case1->id}")
            ->assertStatus(404);
    }
}
