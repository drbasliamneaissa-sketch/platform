<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Services\DoctorStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MedicalCaseController extends Controller
{
    public function create(Request $request): View
    {
        return view('cases.create', [
            'locale' => app()->getLocale(),
            'activeSubscription' => $request->user()->activeSubscription(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'anatomical_region' => ['required', 'string', 'max:120'],
            'clinical_summary' => ['required', 'string', 'min:10', 'max:5000'],
            'medical_file' => ['nullable', 'file', 'mimes:zip,pdf,jpg,jpeg,png', 'max:102400'],
            'privacy_consent' => ['accepted'],
            'triage_disclaimer' => ['accepted'],
        ]);

        $doctorId = currentDoctor()?->id ?? Doctor::where('slug', (string) config('tenancy.default_slug', 'baslimane'))->value('id');
        $hasActiveSubscription = $doctorId !== null && $request->user()->hasActiveSubscription((int) $doctorId);
        $now = now();

        $case = MedicalCase::create([
            'doctor_id' => $doctorId,
            'user_id' => $request->user()->id,
            'anatomical_region' => trim($validated['anatomical_region']),
            'clinical_summary' => trim($validated['clinical_summary']),
            'status' => $hasActiveSubscription ? MedicalCase::STATUS_PAID : MedicalCase::STATUS_DRAFT,
            'triage_status' => $hasActiveSubscription ? MedicalCase::TRIAGE_APPROVED : MedicalCase::TRIAGE_PENDING,
            'payment_status' => $hasActiveSubscription ? MedicalCase::PAYMENT_PAID : MedicalCase::PAYMENT_UNPAID,
            'paid_at' => $hasActiveSubscription ? $now : null,
            'privacy_consent_at' => $now,
            'triage_disclaimer_at' => $now,
            'consent_version' => MedicalCase::CONSENT_VERSION,
            'consent_ip' => $request->ip(),
        ]);

        if ($request->hasFile('medical_file')) {
            $this->storeMedicalFile($case, $request->file('medical_file'));
        }

        return redirect()
            ->route('dashboard')
            ->with('status', $hasActiveSubscription ? __('portal_case_created') : __('draft_saved_notice'));
    }

    /**
     * Store a new private medical draft document in the Patient Medical Vault with recorded legal consent.
     */
    public function storeDraft(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'anatomical_region' => ['required', 'string', 'max:120'],
            'clinical_summary' => ['nullable', 'string', 'max:5000'],
            'medical_file' => ['required', 'file', 'mimes:zip,pdf,jpg,jpeg,png', 'max:102400'],
            'privacy_consent' => ['accepted'],
            'triage_disclaimer' => ['accepted'],
        ]);

        $now = now();
        $doctorId = currentDoctor()?->id ?? Doctor::where('slug', (string) config('tenancy.default_slug', 'baslimane'))->value('id');

        $case = MedicalCase::create([
            'doctor_id' => $doctorId,
            'user_id' => $request->user()->id,
            'anatomical_region' => trim($validated['anatomical_region']),
            'clinical_summary' => filled($validated['clinical_summary'])
                ? trim((string) $validated['clinical_summary'])
                : __('draft_default_summary'),
            'status' => MedicalCase::STATUS_DRAFT,
            'triage_status' => MedicalCase::TRIAGE_PENDING,
            'payment_status' => MedicalCase::PAYMENT_UNPAID,
            'privacy_consent_at' => $now,
            'triage_disclaimer_at' => $now,
            'consent_version' => MedicalCase::CONSENT_VERSION,
            'consent_ip' => $request->ip(),
        ]);

        if ($request->hasFile('medical_file')) {
            $this->storeMedicalFile($case, $request->file('medical_file'));
        }

        return redirect()
            ->route('dashboard')
            ->with('status', __('draft_saved_notice'));
    }

    /**
     * Update clinical summary, anatomical region, or replace imaging file on an editable dossier.
     */
    public function updateDraft(Request $request, MedicalCase $case): RedirectResponse
    {
        Gate::authorize('updateDraft', $case);

        $validated = $request->validate([
            'anatomical_region' => ['required', 'string', 'max:120'],
            'clinical_summary' => ['required', 'string', 'min:10', 'max:5000'],
            'medical_file' => ['nullable', 'file', 'mimes:zip,pdf,jpg,jpeg,png', 'max:102400'],
        ]);

        $case->update([
            'anatomical_region' => trim($validated['anatomical_region']),
            'clinical_summary' => trim($validated['clinical_summary']),
        ]);

        if ($request->hasFile('medical_file')) {
            $this->storeMedicalFile($case, $request->file('medical_file'));
        }

        return redirect()
            ->route('dashboard')
            ->with('status', __('draft_updated_notice'));
    }

    /**
     * Submit a prepared dossier into the clinical eligibility triage queue after verifying legal consent.
     */
    public function submitTriage(Request $request, MedicalCase $case): RedirectResponse
    {
        Gate::authorize('submitTriage', $case);

        $request->validate([
            'privacy_consent' => ['accepted'],
            'triage_disclaimer' => ['accepted'],
        ]);

        if (! $case->isReadyForTriage()) {
            return redirect()
                ->route('dashboard')
                ->withErrors(['triage' => __('triage_incomplete_error')]);
        }

        $now = now();

        $case->update([
            'status' => MedicalCase::STATUS_PENDING_TRIAGE,
            'triage_status' => MedicalCase::TRIAGE_PENDING,
            'privacy_consent_at' => $case->privacy_consent_at ?? $now,
            'triage_disclaimer_at' => $case->triage_disclaimer_at ?? $now,
            'consent_version' => MedicalCase::CONSENT_VERSION,
            'consent_ip' => $request->ip(),
        ]);

        return redirect()
            ->route('dashboard')
            ->with('status', __('triage_submitted_notice'));
    }

    /**
     * Promote a saved draft directly when a patient already holds an active follow-up subscription,
     * otherwise submit it to the triage queue after verifying consent.
     */
    public function submitDraft(Request $request, MedicalCase $case): RedirectResponse
    {
        if ($case->user_id !== $request->user()->id) {
            abort(403);
        }

        Gate::authorize('submitDraft', $case);

        $request->validate([
            'privacy_consent' => ['accepted'],
            'triage_disclaimer' => ['accepted'],
        ]);

        if ($request->user()->hasActiveSubscription((int) $case->doctor_id)) {
            $now = now();
            $case->update([
                'status' => MedicalCase::STATUS_PAID,
                'triage_status' => MedicalCase::TRIAGE_APPROVED,
                'payment_status' => MedicalCase::PAYMENT_PAID,
                'paid_at' => $now,
                'privacy_consent_at' => $case->privacy_consent_at ?? $now,
                'triage_disclaimer_at' => $case->triage_disclaimer_at ?? $now,
                'consent_version' => MedicalCase::CONSENT_VERSION,
                'consent_ip' => $request->ip(),
            ]);

            return redirect()
                ->route('dashboard')
                ->with('status', __('draft_submitted_notice'));
        }

        if (! $case->isReadyForTriage()) {
            return redirect()
                ->route('dashboard')
                ->withErrors(['triage' => __('triage_incomplete_error')]);
        }

        $now = now();

        $case->update([
            'status' => MedicalCase::STATUS_PENDING_TRIAGE,
            'triage_status' => MedicalCase::TRIAGE_PENDING,
            'privacy_consent_at' => $case->privacy_consent_at ?? $now,
            'triage_disclaimer_at' => $case->triage_disclaimer_at ?? $now,
            'consent_version' => MedicalCase::CONSENT_VERSION,
            'consent_ip' => $request->ip(),
        ]);

        return redirect()
            ->route('dashboard')
            ->with('status', __('triage_submitted_notice'));
    }

    public function destroyDraft(MedicalCase $case): RedirectResponse
    {
        Gate::authorize('deleteDraft', $case);

        $localDisk = Storage::disk('local');
        if ($case->dicom_archive_path && $localDisk->exists($case->dicom_archive_path)) {
            $localDisk->delete($case->dicom_archive_path);
        }

        $tenantCaseDir = DoctorStorage::caseDirectory((int) $case->doctor_id, $case);
        if ($localDisk->exists($tenantCaseDir)) {
            $localDisk->deleteDirectory($tenantCaseDir);
        }

        $legacyCaseDir = "cases/{$case->id}";
        if ($localDisk->exists($legacyCaseDir)) {
            $localDisk->deleteDirectory($legacyCaseDir);
        }

        $case->delete();

        return redirect()
            ->route('dashboard')
            ->with('status', __('draft_deleted_notice'));
    }

    public function markNotificationsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return redirect()->route('dashboard');
    }

    public function download(MedicalCase $case, string $type): StreamedResponse
    {
        Gate::authorize('download', $case);

        $path = match ($type) {
            'dicom' => $case->dicom_archive_path,
            'report' => $case->doctor_report_path,
            default => abort(404),
        };

        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        if (! DoctorStorage::isPathOwnedByDoctor($path, (int) $case->doctor_id)) {
            abort(403);
        }

        return Storage::disk('local')->download($path);
    }

    private function storeMedicalFile(MedicalCase $case, UploadedFile $file): void
    {
        $oldPath = $case->dicom_archive_path;
        $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $safeName = 'imaging_'.Str::random(12).'.'.$extension;

        // Stored strictly in storage/app/private/doctors/{doctor_id}/cases/{case_id}/ (never in /public)
        $storedPath = DoctorStorage::putCaseFile($case, $file, $safeName);

        $case->update([
            'dicom_archive_path' => $storedPath,
            'files_purged_at' => null,
        ]);

        if ($oldPath && $oldPath !== $storedPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }
    }
}
