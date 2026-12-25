<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\MedicalCaseFile;
use App\Models\Post;
use App\Models\User;
use App\Services\DoctorStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Step4TenantStorageIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_storage_namespaces_every_path_and_blocks_traversal(): void
    {
        $doc1 = Doctor::factory()->create(['slug' => 'baslimane']);
        $doc2 = Doctor::factory()->create(['slug' => 'khelifi']);

        $this->assertSame('doctors/'.$doc1->id.'/cases/42', DoctorStorage::caseDirectory($doc1, 42));
        $this->assertSame('doctors/'.$doc2->id.'/signature.png', DoctorStorage::signaturePath($doc2));
        $this->assertSame('doctors/'.$doc2->id.'/posts', DoctorStorage::postsDirectory($doc2));
        $this->assertSame('doctors/'.$doc1->id.'/cases/42/verified_report_AB-1.pdf', DoctorStorage::reportPath($doc1, 42, 'AB-1'));

        $this->assertTrue(DoctorStorage::isPathOwnedByDoctor("doctors/{$doc1->id}/cases/42/file.pdf", $doc1));
        $this->assertFalse(DoctorStorage::isPathOwnedByDoctor("doctors/{$doc2->id}/cases/42/file.pdf", $doc1));
        $this->assertFalse(DoctorStorage::isPathOwnedByDoctor("doctors/{$doc1->id}/../{$doc2->id}/secret.png", $doc1));
    }

    public function test_cross_tenant_staff_policy_returns_403_even_when_bypassing_route_scope(): void
    {
        Storage::fake('local');

        $doc1 = Doctor::factory()->create(['slug' => 'baslimane']);
        $doc2 = Doctor::factory()->create(['slug' => 'khelifi']);
        $patient = User::factory()->create();
        $staff1 = User::factory()->doctor()->create(['doctor_id' => $doc1->id]);
        $assistant1 = User::factory()->assistant()->create(['doctor_id' => $doc1->id]);
        $staff2 = User::factory()->doctor()->create(['doctor_id' => $doc2->id]);
        $assistant2 = User::factory()->assistant()->create(['doctor_id' => $doc2->id]);

        $case1 = MedicalCase::create([
            'doctor_id' => $doc1->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Knee',
            'clinical_summary' => 'Tenant 1 private case.',
            'status' => MedicalCase::STATUS_PAID,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_PAID,
        ]);
        $path = DoctorStorage::caseDirectory($doc1, $case1).'/scan.pdf';
        Storage::disk('local')->put($path, '%PDF-fake');
        $case1->update(['dicom_archive_path' => $path]);

        // Same-tenant staff allowed
        $this->assertTrue(Gate::forUser($staff1)->allows('download', $case1));
        $this->assertTrue(Gate::forUser($assistant1)->allows('download', $case1));

        // Cross-tenant staff denied
        $this->assertFalse(Gate::forUser($staff2)->allows('download', $case1));
        $this->assertFalse(Gate::forUser($assistant2)->allows('download', $case1));
        $this->assertFalse(Gate::forUser($staff2)->allows('accessWorkspace', $case1));
        $this->assertFalse(Gate::forUser($staff2)->allows('updateReport', $case1));

        // HTTP download route returns 403 for cross-tenant doctor hitting tenant #1 host
        $this->actingAs($staff2)
            ->get("http://draissabaslimane.com/cases/{$case1->id}/download/dicom")
            ->assertStatus(403);
    }

    public function test_migrate_doctor_storage_command_is_idempotent_and_moves_legacy_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $baslimane = Doctor::factory()->create(['slug' => 'baslimane']);
        $patient = User::factory()->create();
        $staff = User::factory()->doctor()->create(['doctor_id' => $baslimane->id]);

        $case = MedicalCase::create([
            'doctor_id' => $baslimane->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Spine',
            'clinical_summary' => 'Legacy storage case.',
            'dicom_archive_path' => 'cases/1/legacy_mri.png',
            'status' => MedicalCase::STATUS_PAID,
            'triage_status' => MedicalCase::TRIAGE_APPROVED,
            'payment_status' => MedicalCase::PAYMENT_PAID,
        ]);
        $legacyPath = "cases/{$case->id}/legacy_mri.png";
        $case->update(['dicom_archive_path' => $legacyPath]);
        Storage::disk('local')->put($legacyPath, 'mri-bytes');

        $caseFile = MedicalCaseFile::create([
            'doctor_id' => $baslimane->id,
            'medical_case_id' => $case->id,
            'original_name' => 'legacy_mri.png',
            'file_path' => $legacyPath,
            'mime_type' => 'image/png',
            'file_size' => 9,
        ]);

        Storage::disk('local')->put('branding/doctor_signature.png', 'sig-bytes');
        Storage::disk('public')->put('posts/legacy_cover.jpg', 'img-bytes');

        $post = Post::create([
            'doctor_id' => $baslimane->id,
            'author_id' => $staff->id,
            'category' => 'knee',
            'cover_image' => 'posts/legacy_cover.jpg',
            'title_ar' => 'مقال',
            'title_fr' => 'Article',
            'title_en' => 'Article',
            'slug_ar' => 'مقال-1',
            'slug_fr' => 'article-1',
            'slug_en' => 'article-1',
            'body_ar' => 'نص',
            'body_fr' => 'texte',
            'body_en' => 'text',
            'is_published' => true,
        ]);

        // Run twice to confirm idempotency
        $this->artisan('doctors:migrate-storage')->assertExitCode(0);
        $this->artisan('doctors:migrate-storage')->assertExitCode(0);

        $expectedCasePath = DoctorStorage::caseDirectory($baslimane, $case).'/legacy_mri.png';
        $expectedSigPath = DoctorStorage::signaturePath($baslimane);
        $expectedPostPath = DoctorStorage::postsDirectory($baslimane).'/legacy_cover.jpg';

        Storage::disk('local')->assertExists($expectedCasePath);
        Storage::disk('local')->assertMissing($legacyPath);
        Storage::disk('local')->assertExists($expectedSigPath);
        Storage::disk('public')->assertExists($expectedPostPath);

        $this->assertSame($expectedCasePath, $case->fresh()->dicom_archive_path);
        $this->assertSame($expectedCasePath, $caseFile->fresh()->file_path);
        $this->assertSame($expectedSigPath, $baslimane->fresh()->signature_path);
        $this->assertSame($expectedPostPath, $post->fresh()->cover_image);
    }

    public function test_purge_expired_removes_tenant_directory_respecting_doctor_purge_days(): void
    {
        Storage::fake('local');

        $doc = Doctor::factory()->create(['slug' => 'fastpurge', 'purge_days' => 3]);
        $patient = User::factory()->create();

        $case = MedicalCase::create([
            'doctor_id' => $doc->id,
            'user_id' => $patient->id,
            'anatomical_region' => 'Shoulder',
            'clinical_summary' => 'Sensitive summary.',
            'status' => MedicalCase::STATUS_DECLINED_ER,
            'triage_status' => MedicalCase::TRIAGE_REJECTED,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
            'triage_reviewed_at' => now()->subDays(4),
        ]);

        $tenantFile = DoctorStorage::caseDirectory($doc, $case).'/scan.zip';
        Storage::disk('local')->put($tenantFile, 'zip-bytes');
        $case->update(['dicom_archive_path' => $tenantFile]);

        $this->artisan('dossiers:purge-expired')
            ->expectsOutput('Purged 1 expired dossier(s).')
            ->assertExitCode(0);

        Storage::disk('local')->assertMissing($tenantFile);
        $this->assertNotNull($case->fresh()->files_purged_at);
    }
}
