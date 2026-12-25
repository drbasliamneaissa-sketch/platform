<?php

namespace App\Http\Controllers;

use App\Models\MedicalCase;
use App\Notifications\CaseEligibilityUpdated;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AssistantCaseController extends Controller
{
    public function index(): View
    {
        $intakeQueue = MedicalCase::query()
            ->with(['user', 'intakeVerifier'])
            ->whereIn('status', [
                MedicalCase::STATUS_DRAFT,
                MedicalCase::STATUS_DOCUMENTS_REQUESTED,
                MedicalCase::STATUS_PENDING_TRIAGE,
            ])
            ->latest()
            ->get();

        $screenedCases = MedicalCase::query()
            ->with(['user', 'intakeVerifier'])
            ->whereNotNull('intake_verified_at')
            ->latest()
            ->limit(25)
            ->get();

        return view('assistant.cases.index', [
            'intakeQueue' => $intakeQueue,
            'screenedCases' => $screenedCases,
            'locale' => app()->getLocale(),
        ]);
    }

    public function show(MedicalCase $case): View
    {
        Gate::authorize('view', $case);
        $case->load(['user', 'intakeVerifier']);

        return view('assistant.cases.show', [
            'medicalCase' => $case,
            'locale' => app()->getLocale(),
        ]);
    }

    /**
     * Screen file completeness: either verify intake for physician triage or request missing imaging.
     */
    public function updateIntake(Request $request, MedicalCase $case): RedirectResponse
    {
        Gate::authorize('assistantVerifyIntake', $case);

        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in(['verify', 'request_docs'])],
            'assistant_notes' => ['nullable', 'required_if:action,request_docs', 'string', 'max:3000'],
        ]);

        if ($validated['action'] === 'verify') {
            $case->update([
                'status' => MedicalCase::STATUS_PENDING_TRIAGE,
                'assistant_notes' => isset($validated['assistant_notes']) ? trim((string) $validated['assistant_notes']) : $case->assistant_notes,
                'intake_verified_at' => now(),
                'intake_verified_by' => $request->user()->id,
            ]);

            return redirect()
                ->route('assistant.cases.show', $case)
                ->with('status', __('assistant_verified_notice'));
        }

        $case->update([
            'status' => MedicalCase::STATUS_DOCUMENTS_REQUESTED,
            'assistant_notes' => trim((string) $validated['assistant_notes']),
            'intake_verified_at' => null,
            'intake_verified_by' => $request->user()->id,
        ]);

        $case->user?->notify(new CaseEligibilityUpdated($case, MedicalCase::STATUS_DOCUMENTS_REQUESTED));

        return redirect()
            ->route('assistant.cases.show', $case)
            ->with('status', __('assistant_docs_requested_notice'));
    }
}
