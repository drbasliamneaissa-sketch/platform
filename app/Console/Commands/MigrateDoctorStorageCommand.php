<?php

namespace App\Console\Commands;

use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\MedicalCaseFile;
use App\Models\MedicalReport;
use App\Models\Post;
use App\Services\DoctorStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrateDoctorStorageCommand extends Command
{
    protected $signature = 'doctors:migrate-storage';

    protected $description = 'One-shot idempotent migration moving legacy files into doctors/{doctor_id}/ private and public directories.';

    public function handle(): int
    {
        $localDisk = Storage::disk('local');
        $publicDisk = Storage::disk('public');
        $movedCount = 0;

        // 1. MedicalCase primary paths (dicom_archive_path, doctor_report_path)
        $cases = MedicalCase::withoutGlobalScope('doctor')->get();
        foreach ($cases as $case) {
            foreach (['dicom_archive_path', 'doctor_report_path'] as $column) {
                $oldPath = (string) ($case->{$column} ?? '');
                if ($oldPath === '' || DoctorStorage::isPathOwnedByDoctor($oldPath, (int) $case->doctor_id)) {
                    continue;
                }

                $newPath = DoctorStorage::caseDirectory((int) $case->doctor_id, $case).'/'.basename($oldPath);
                if ($localDisk->exists($oldPath)) {
                    if (! $localDisk->exists($newPath)) {
                        $localDisk->move($oldPath, $newPath);
                    }
                    $case->update([$column => $newPath]);
                    $movedCount++;
                } elseif ($localDisk->exists($newPath)) {
                    $case->update([$column => $newPath]);
                }
            }
        }

        // 2. MedicalCaseFile entries
        $caseFiles = MedicalCaseFile::withoutGlobalScope('doctor')->get();
        foreach ($caseFiles as $file) {
            $oldPath = (string) $file->file_path;
            if ($oldPath === '' || DoctorStorage::isPathOwnedByDoctor($oldPath, (int) $file->doctor_id)) {
                continue;
            }

            $newPath = DoctorStorage::caseDirectory((int) $file->doctor_id, (int) $file->medical_case_id).'/'.basename($oldPath);
            if ($localDisk->exists($oldPath)) {
                if (! $localDisk->exists($newPath)) {
                    $localDisk->move($oldPath, $newPath);
                }
                $file->update(['file_path' => $newPath]);
                $movedCount++;
            } elseif ($localDisk->exists($newPath)) {
                $file->update(['file_path' => $newPath]);
            }
        }

        // 3. MedicalReport PDFs
        $reports = MedicalReport::withoutGlobalScope('doctor')->whereNotNull('pdf_path')->get();
        foreach ($reports as $report) {
            $oldPath = (string) $report->pdf_path;
            if ($oldPath === '' || DoctorStorage::isPathOwnedByDoctor($oldPath, (int) $report->doctor_id)) {
                continue;
            }

            $newPath = DoctorStorage::caseDirectory((int) $report->doctor_id, (int) $report->dossier_id).'/'.basename($oldPath);
            if ($localDisk->exists($oldPath)) {
                if (! $localDisk->exists($newPath)) {
                    $localDisk->move($oldPath, $newPath);
                }
                $report->update(['pdf_path' => $newPath]);
                $movedCount++;
            } elseif ($localDisk->exists($newPath)) {
                $report->update(['pdf_path' => $newPath]);
            }
        }

        // 4. Legacy Baslimane signature PNG
        $baslimane = Doctor::where('slug', (string) config('tenancy.default_slug', 'baslimane'))->first();
        if ($baslimane) {
            $legacySig = 'branding/doctor_signature.png';
            $targetSig = DoctorStorage::signaturePath($baslimane);
            if ($localDisk->exists($legacySig) && ! $localDisk->exists($targetSig)) {
                $localDisk->move($legacySig, $targetSig);
                $baslimane->update(['signature_path' => $targetSig]);
                $movedCount++;
            } elseif ($localDisk->exists($targetSig) && $baslimane->signature_path !== $targetSig) {
                $baslimane->update(['signature_path' => $targetSig]);
            }
        }

        // 5. Public Post cover images
        $posts = Post::withoutGlobalScope('doctor')->whereNotNull('cover_image')->get();
        foreach ($posts as $post) {
            $oldPath = (string) $post->cover_image;
            if ($oldPath === '' || DoctorStorage::isPathOwnedByDoctor($oldPath, (int) $post->doctor_id)) {
                continue;
            }

            $newPath = DoctorStorage::postsDirectory((int) $post->doctor_id).'/'.basename($oldPath);
            if ($publicDisk->exists($oldPath)) {
                if (! $publicDisk->exists($newPath)) {
                    $publicDisk->move($oldPath, $newPath);
                }
                $post->update(['cover_image' => $newPath]);
                $movedCount++;
            } elseif ($publicDisk->exists($newPath)) {
                $post->update(['cover_image' => $newPath]);
            }
        }

        $this->info("Migrated {$movedCount} file(s) into tenant storage.");

        return self::SUCCESS;
    }
}
