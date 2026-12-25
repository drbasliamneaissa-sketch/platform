<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\MedicalCaseFile;
use App\Models\MedicalGuide;
use App\Models\Post;
use App\Models\User;
use App\Services\DoctorStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultiTenantAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_onboarding_and_draft_creation_on_subdomain_two_assign_tenant_two(): void
    {
        Storage::fake('local');

        $doc1 = Doctor::factory()->create(['slug' => 'baslimane']);
        $doc2 = Doctor::factory()->create(['slug' => 'khelifi']);

        // 1. Public onboarding on tenant #2 subdomain
        $this->post('http://khelifi.draissabaslimane.com/open-file', [
            'name' => 'Salma Mansouri',
            'email' => 'salma.t2@example.com',
            'password' => 'SecurePass#2026',
            'anatomical_region' => 'Hip',
            'clinical_summary' => 'Hip pain when walking long distances for 3 months.',
        ])->assertRedirect('/dashboard');

        $patient = User::where('email', 'salma.t2@example.com')->firstOrFail();
        $this->assertDatabaseHas('medical_cases', [
            'user_id' => $patient->id,
            'doctor_id' => $doc2->id,
            'anatomical_region' => 'Hip',
        ]);
        $this->assertDatabaseMissing('medical_cases', [
            'user_id' => $patient->id,
            'doctor_id' => $doc1->id,
        ]);

        // 2. Authenticated draft upload on tenant #2 subdomain
        $this->actingAs($patient)
            ->post('http://khelifi.draissabaslimane.com/dashboard/drafts', [
                'anatomical_region' => 'Knee',
                'clinical_summary' => 'Draft MRI attached for tenant two.',
                'medical_file' => UploadedFile::fake()->create('mri.pdf', 120, 'application/pdf'),
                'privacy_consent' => '1',
                'triage_disclaimer' => '1',
            ])
            ->assertRedirect('/dashboard');

        $kneeCase = MedicalCase::withoutGlobalScope('doctor')
            ->where('user_id', $patient->id)
            ->where('anatomical_region', 'Knee')
            ->firstOrFail();

        $this->assertSame($doc2->id, $kneeCase->doctor_id);
        $this->assertStringStartsWith("doctors/{$doc2->id}/cases/{$kneeCase->id}/", (string) $kneeCase->dicom_archive_path);
    }

    public function test_cross_tenant_staff_are_blocked_by_role_and_admin_middleware(): void
    {
        $doc1 = Doctor::factory()->create(['slug' => 'baslimane']);
        $doc2 = Doctor::factory()->create(['slug' => 'khelifi']);

        $staff2Doctor = User::factory()->doctor()->create(['doctor_id' => $doc2->id]);
        $staff2Assistant = User::factory()->assistant()->create(['doctor_id' => $doc2->id]);
        $staff2Admin = User::factory()->admin()->create(['doctor_id' => $doc2->id]);

        // Tenant #2 staff hitting Tenant #1 host -> HTTP 403
        $this->actingAs($staff2Doctor)
            ->get('http://draissabaslimane.com/doctor/cases')
            ->assertStatus(403);

        $this->actingAs($staff2Assistant)
            ->get('http://draissabaslimane.com/assistant/cases')
            ->assertStatus(403);

        $this->actingAs($staff2Admin)
            ->get('http://draissabaslimane.com/admin/content')
            ->assertStatus(403);

        $this->actingAs($staff2Admin)
            ->get('http://draissabaslimane.com/admin/posts')
            ->assertStatus(403);

        // Tenant #2 staff hitting their OWN subdomain -> HTTP 200
        $this->actingAs($staff2Doctor)
            ->get('http://khelifi.draissabaslimane.com/doctor/cases')
            ->assertStatus(200);

        $this->actingAs($staff2Assistant)
            ->get('http://khelifi.draissabaslimane.com/assistant/cases')
            ->assertStatus(200);

        $this->actingAs($staff2Admin)
            ->get('http://khelifi.draissabaslimane.com/admin/content')
            ->assertStatus(200);
    }

    public function test_post_update_stores_cover_per_tenant_and_allows_duplicate_slugs_across_tenants(): void
    {
        Storage::fake('public');

        $doc1 = Doctor::factory()->create(['slug' => 'baslimane']);
        $doc2 = Doctor::factory()->create(['slug' => 'khelifi']);
        $admin1 = User::factory()->admin()->create(['doctor_id' => $doc1->id]);
        $admin2 = User::factory()->admin()->create(['doctor_id' => $doc2->id]);

        Post::create([
            'doctor_id' => $doc1->id,
            'author_id' => $admin1->id,
            'category' => 'knee',
            'title_ar' => 'مقال الركبة',
            'title_fr' => 'Guide genou',
            'title_en' => 'Knee guide',
            'slug_ar' => 'مقال-الركبة',
            'slug_fr' => 'guide-genou',
            'slug_en' => 'knee-guide',
            'body_ar' => 'محتوى',
            'body_fr' => 'Contenu',
            'body_en' => 'Content',
            'is_published' => true,
        ]);

        // Tenant #2 can create a post using the exact same slugs
        $this->actingAs($admin2)
            ->post('http://khelifi.draissabaslimane.com/admin/posts', [
                'category' => 'knee',
                'title_ar' => 'مقال الركبة',
                'title_fr' => 'Guide genou',
                'title_en' => 'Knee guide',
                'slug_ar' => 'مقال-الركبة',
                'slug_fr' => 'guide-genou',
                'slug_en' => 'knee-guide',
                'body_ar' => 'محتوى 2',
                'body_fr' => 'Contenu 2',
                'body_en' => 'Content 2',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.posts.index'));

        $post2 = Post::forDoctor($doc2)->firstOrFail();

        // Updating cover image stores strictly under doctors/{doc2_id}/posts/
        $this->actingAs($admin2)
            ->put("http://khelifi.draissabaslimane.com/admin/posts/{$post2->id}", [
                'category' => 'knee',
                'cover_image' => UploadedFile::fake()->image('cover2.jpg', 600, 400),
                'title_ar' => 'مقال الركبة محدث',
                'title_fr' => 'Guide genou updated',
                'title_en' => 'Knee guide updated',
                'slug_ar' => 'مقال-الركبة',
                'slug_fr' => 'guide-genou',
                'slug_en' => 'knee-guide',
                'body_ar' => 'محتوى 2',
                'body_fr' => 'Contenu 2',
                'body_en' => 'Content 2',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.posts.index'));

        $post2->refresh();
        $this->assertStringStartsWith("doctors/{$doc2->id}/posts/", (string) $post2->cover_image);
        Storage::disk('public')->assertExists($post2->cover_image);
    }

    public function test_delete_draft_cleans_entire_tenant_case_directory_and_stream_file_blocks_foreign_prefix(): void
    {
        Storage::fake('local');

        $doc1 = Doctor::factory()->create(['slug' => 'baslimane']);
        $doc2 = Doctor::factory()->create(['slug' => 'khelifi']);
        $patient = User::factory()->create();
        $staff1 = User::factory()->doctor()->create(['doctor_id' => $doc1->id]);

        // 1. Delete draft removes entire case folder + extra uploaded files
        $draft = MedicalCase::create([
            'doctor_id' => $doc1->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Shoulder',
            'clinical_summary' => 'Draft with multiple files.',
            'status' => MedicalCase::STATUS_DRAFT,
        ]);
        $dir = DoctorStorage::caseDirectory($doc1, $draft);
        Storage::disk('local')->put("{$dir}/primary.pdf", 'primary');
        Storage::disk('local')->put("{$dir}/extra.png", 'extra');
        $draft->update(['dicom_archive_path' => "{$dir}/primary.pdf"]);

        $this->actingAs($patient)
            ->delete("http://draissabaslimane.com/dashboard/drafts/{$draft->id}")
            ->assertRedirect('/dashboard');

        Storage::disk('local')->assertMissing("{$dir}/primary.pdf");
        Storage::disk('local')->assertMissing("{$dir}/extra.png");

        // 2. streamFile rejects a file_path belonging to another doctor prefix with 403
        $paidCase = MedicalCase::create([
            'doctor_id' => $doc1->id,
            'user_id' => $patient->id,
            'assigned_doctor_id' => $staff1->id,
            'anatomical_region' => 'Knee',
            'clinical_summary' => 'Approved case.',
            'status' => MedicalCase::STATUS_PAID,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_PAID,
        ]);
        $foreignPath = DoctorStorage::caseDirectory($doc2, 999).'/secret.png';
        Storage::disk('local')->put($foreignPath, 'foreign-secret');
        $tamperedFile = MedicalCaseFile::create([
            'doctor_id' => $doc1->id,
            'medical_case_id' => $paidCase->id,
            'original_name' => 'secret.png',
            'file_path' => $foreignPath,
            'mime_type' => 'image/png',
            'file_size' => 14,
        ]);

        $this->actingAs($staff1)
            ->get("http://draissabaslimane.com/doctor/dossiers/{$paidCase->id}/files/{$tamperedFile->id}")
            ->assertStatus(403);
    }

    public function test_sitemap_uses_current_tenant_host_and_scopes_guides_and_posts(): void
    {
        $doc1 = Doctor::factory()->create(['slug' => 'baslimane']);
        $doc2 = Doctor::factory()->create(['slug' => 'khelifi']);

        MedicalGuide::create([
            'doctor_id' => $doc1->id,
            'category' => 'knee',
            'slug_fr' => 'guide-t1',
            'slug_ar' => 'دليل-1',
            'title_fr' => 'Guide T1',
            'title_ar' => 'دليل 1',
            'direct_answer_fr' => 'A1',
            'direct_answer_ar' => 'ج1',
            'body_fr' => 'B1',
            'body_ar' => 'ن1',
            'is_published' => true,
        ]);

        MedicalGuide::create([
            'doctor_id' => $doc2->id,
            'category' => 'spine',
            'slug_fr' => 'guide-t2',
            'slug_ar' => 'دليل-2',
            'title_fr' => 'Guide T2',
            'title_ar' => 'دليل 2',
            'direct_answer_fr' => 'A2',
            'direct_answer_ar' => 'ج2',
            'body_fr' => 'B2',
            'body_ar' => 'ن2',
            'is_published' => true,
        ]);

        $this->get('http://khelifi.draissabaslimane.com/sitemap.xml')
            ->assertStatus(200)
            ->assertSee('http://khelifi.draissabaslimane.com/fr/guides/guide-t2', false)
            ->assertDontSee('guide-t1', false)
            ->assertDontSee('http://draissabaslimane.com/', false);
    }
}
