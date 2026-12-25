<?php

namespace App\Console\Commands;

use App\Models\DossierPurgeAudit;
use App\Models\MedicalCase;
use App\Services\DoctorStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PurgeExpiredDossiersCommand extends Command
{
    protected $signature = 'dossiers:purge-expired';

    protected $description = 'Permanently delete uploaded medical files from rejected or unpaid approved dossiers past each doctor retention window while keeping an anonymized audit log.';

    public function handle(): int
    {
        $candidates = MedicalCase::withoutGlobalScope('doctor')
            ->with('doctor')
            ->whereNull('files_purged_at')
            ->whereNotNull('triage_reviewed_at')
            ->where(function ($query): void {
                $query->where('triage_status', MedicalCase::TRIAGE_REJECTED)
                    ->orWhere(function ($sub): void {
                        $sub->where('triage_status', MedicalCase::TRIAGE_APPROVED)
                            ->where('payment_status', MedicalCase::PAYMENT_UNPAID);
                    });
            })
            ->get();

        $purgedCount = 0;

        foreach ($candidates as $case) {
            $retentionDays = max(1, (int) ($case->doctor?->purge_days ?? 7));
            if ($case->triage_reviewed_at->greaterThanOrEqualTo(now()->subDays($retentionDays))) {
                continue;
            }

            DB::transaction(function () use ($case): void {
                $disk = Storage::disk('local');

                if ($case->dicom_archive_path && $disk->exists($case->dicom_archive_path)) {
                    $disk->delete($case->dicom_archive_path);
                }

                if ($case->doctor_report_path && $disk->exists($case->doctor_report_path)) {
                    $disk->delete($case->doctor_report_path);
                }

                $tenantCaseDir = DoctorStorage::caseDirectory((int) $case->doctor_id, $case);
                if ($disk->exists($tenantCaseDir)) {
                    $disk->deleteDirectory($tenantCaseDir);
                }

                // Also clean any legacy pre-multitenant directory if still present
                $legacyCaseDir = "cases/{$case->id}";
                if ($disk->exists($legacyCaseDir)) {
                    $disk->deleteDirectory($legacyCaseDir);
                }

                $purgedAt = now();

                DossierPurgeAudit::create([
                    'medical_case_id' => $case->id,
                    'triage_status' => $case->triage_status,
                    'payment_status' => $case->payment_status,
                    'privacy_consent_at' => $case->privacy_consent_at,
                    'triage_disclaimer_at' => $case->triage_disclaimer_at,
                    'consent_version' => $case->consent_version ?: MedicalCase::CONSENT_VERSION,
                    'purged_at' => $purgedAt,
                ]);

                $case->update([
                    'dicom_archive_path' => null,
                    'doctor_report_path' => null,
                    'consent_ip' => null,
                    'clinical_summary' => '[EXPIRED DOSSIER REDACTED]',
                    'files_purged_at' => $purgedAt,
                ]);
            });

            $purgedCount++;
        }

        $this->info("Purged {$purgedCount} expired dossier(s).");

        return self::SUCCESS;
    }
}
