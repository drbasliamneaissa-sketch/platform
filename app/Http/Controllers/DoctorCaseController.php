<?php

namespace App\Http\Controllers;

use App\Models\MedicalCase;
use App\Notifications\CaseEligibilityUpdated;
use App\Services\DoctorStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DoctorCaseController extends Controller
{
    public function index(): View
    {
        $triageCases = MedicalCase::query()
            ->with(['user', 'intakeVerifier'])
            ->where('status', MedicalCase::STATUS_PENDING_TRIAGE)
            ->latest()
            ->get();

        $activeCases = MedicalCase::query()
            ->with(['user', 'plan'])
            ->whereIn('status', [
                MedicalCase::STATUS_ELIGIBLE_FOR_PAYMENT,
                MedicalCase::STATUS_PAID,
                MedicalCase::STATUS_PENDING,
                MedicalCase::STATUS_IN_REVIEW,
            ])
            ->latest()
            ->get();

        $completedCases = MedicalCase::query()
            ->with(['user', 'plan'])
            ->whereIn('status', [
                MedicalCase::STATUS_COMPLETED,
                MedicalCase::STATUS_DECLINED_ER,
            ])
            ->latest()
            ->limit(25)
            ->get();

        return view('doctor.cases.index', [
            'triageCases' => $triageCases,
            'activeCases' => $activeCases,
            'completedCases' => $completedCases,
            'locale' => app()->getLocale(),
        ]);
    }

    public function show(MedicalCase $case): View
    {
        $case->load(['user', 'plan', 'intakeVerifier']);

        return view('doctor.cases.show', [
            'medicalCase' => $case,
            'locale' => app()->getLocale(),
        ]);
    }

    /**
     * Triage a pending dossier: either unlock payment eligibility or refer to emergency care.
     */
    public function triage(Request $request, MedicalCase $case): RedirectResponse
    {
        Gate::authorize('triage', $case);

        $validated = $request->validate([
            'decision' => ['required', 'string', Rule::in(['approve', 'decline_er'])],
            'triage_note' => ['nullable', 'required_if:decision,decline_er', 'string', 'max:3000'],
        ]);

        $isApprove = $validated['decision'] === 'approve';
        $newStatus = $isApprove
            ? MedicalCase::STATUS_ELIGIBLE_FOR_PAYMENT
            : MedicalCase::STATUS_DECLINED_ER;
        $now = now();

        $case->update([
            'status' => $newStatus,
            'triage_status' => $isApprove ? MedicalCase::TRIAGE_APPROVED : MedicalCase::TRIAGE_REJECTED,
            'triage_reviewed_at' => $now,
            'triaged_at' => $now,
            'triage_note' => isset($validated['triage_note']) ? trim((string) $validated['triage_note']) : null,
        ]);

        $case->user?->notify(new CaseEligibilityUpdated($case, $newStatus));

        return redirect()
            ->route('doctor.cases.show', $case)
            ->with('status', $validated['decision'] === 'approve' ? __('doctor_triage_approved_notice') : __('doctor_triage_declined_notice'));
    }

    public function update(Request $request, MedicalCase $case): RedirectResponse
    {
        Gate::authorize('updateReport', $case);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in([
                MedicalCase::STATUS_PAID,
                MedicalCase::STATUS_PENDING,
                MedicalCase::STATUS_IN_REVIEW,
                MedicalCase::STATUS_COMPLETED,
                MedicalCase::STATUS_DECLINED_ER,
            ])],
            'doctor_notes' => ['nullable', 'string', 'max:10000'],
            'doctor_report' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ]);

        $reportPath = $case->doctor_report_path;

        if ($request->hasFile('doctor_report')) {
            $file = $request->file('doctor_report');
            $safeName = 'medical_report_'.Str::random(10).'.pdf';

            // Stored strictly in storage/app/private/doctors/{doctor_id}/cases/{case_id}/
            $reportPath = DoctorStorage::putCaseFile($case, $file, $safeName);
        }

        $case->update([
            'status' => $validated['status'],
            'doctor_notes' => $validated['doctor_notes'],
            'doctor_report_path' => $reportPath,
        ]);

        return redirect()
            ->route('doctor.cases.show', $case)
            ->with('status', __('doctor_case_updated'));
    }
}
