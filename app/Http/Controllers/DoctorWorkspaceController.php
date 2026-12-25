<?php

namespace App\Http\Controllers;

use App\Models\ClinicalSnippet;
use App\Models\MedicalCase;
use App\Models\MedicalCaseFile;
use App\Models\MedicalReport;
use App\Services\DoctorStorage;
use App\Services\VerifiedReportPdfService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DoctorWorkspaceController extends Controller
{
    public function workspace(Request $request, MedicalCase $dossier): View
    {
        Gate::authorize('accessWorkspace', $dossier);

        $dossier->load(['user', 'files', 'plan']);

        $defaultLang = $dossier->user?->locale === 'ar' ? 'ar' : 'fr';

        $report = MedicalReport::firstOrCreate(
            ['dossier_id' => $dossier->id],
            [
                'doctor_id' => $dossier->doctor_id,
                'doctor_user_id' => $request->user()->id,
                'language' => $defaultLang,
            ]
        );

        $attachedFiles = $dossier->files->map(function (MedicalCaseFile $file) use ($dossier): array {
            $ext = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION));
            $kind = $this->classifyFileKind($file->mime_type, $ext);

            return [
                'id' => (string) $file->id,
                'name' => $file->original_name,
                'mime' => $file->mime_type,
                'size' => $file->file_size,
                'kind' => $kind,
                'url' => route('doctor.dossiers.files', ['dossier' => $dossier->id, 'file' => $file->id]),
            ];
        })->values()->all();

        // Include legacy single dicom_archive_path if not already represented in medical_case_files
        $knownPaths = $dossier->files->pluck('file_path')->all();
        if ($dossier->dicom_archive_path && ! in_array($dossier->dicom_archive_path, $knownPaths, true)) {
            $name = basename($dossier->dicom_archive_path);
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $mime = $this->guessMimeFromExtension($ext);

            $attachedFiles[] = [
                'id' => 'primary',
                'name' => $name,
                'mime' => $mime,
                'size' => Storage::disk('local')->exists($dossier->dicom_archive_path)
                    ? Storage::disk('local')->size($dossier->dicom_archive_path)
                    : 0,
                'kind' => $this->classifyFileKind($mime, $ext),
                'url' => route('doctor.dossiers.files', ['dossier' => $dossier->id, 'file' => 'primary']),
            ];
        }

        $snippets = ClinicalSnippet::query()
            ->where('doctor_user_id', $request->user()->id)
            ->orderBy('section')
            ->orderBy('title')
            ->get(['id', 'section', 'language', 'title', 'content']);

        return view('doctor.workspace', [
            'dossier' => $dossier,
            'report' => $report,
            'attachedFiles' => $attachedFiles,
            'snippets' => $snippets,
            'locale' => app()->getLocale(),
        ]);
    }

    public function streamFile(MedicalCase $dossier, string $file): StreamedResponse
    {
        Gate::authorize('accessWorkspace', $dossier);

        if ($file === 'primary') {
            $path = $dossier->dicom_archive_path;
            $name = $path ? basename($path) : 'file';
            $mime = $this->guessMimeFromExtension(strtolower(pathinfo($name, PATHINFO_EXTENSION)));
        } else {
            if (! ctype_digit($file)) {
                abort(404);
            }

            $record = MedicalCaseFile::query()
                ->where('medical_case_id', $dossier->id)
                ->findOrFail((int) $file);

            $path = $record->file_path;
            $name = $record->original_name;
            $mime = $record->mime_type ?: $this->guessMimeFromExtension(strtolower(pathinfo($name, PATHINFO_EXTENSION)));
        }

        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        if (! DoctorStorage::isPathOwnedByDoctor($path, (int) $dossier->doctor_id)) {
            abort(403);
        }

        return Storage::disk('local')->response($path, $name, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.addslashes($name).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function saveDraft(Request $request, MedicalReport $report): JsonResponse
    {
        $dossier = $report->dossier;
        if (! $dossier) {
            abort(404);
        }

        Gate::authorize('accessWorkspace', $dossier);

        if ($report->doctor_user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized report access.'], 403);
        }

        if ($report->is_locked) {
            return response()->json([
                'message' => __('workspace_report_locked'),
            ], 403);
        }

        $validated = $request->validate([
            'language' => ['required', 'string', Rule::in(['ar', 'fr'])],
            'plain_summary' => ['nullable', 'string', 'max:20000'],
            'scan_verification' => ['nullable', 'string', 'max:20000'],
            'treatment_options' => ['nullable', 'string', 'max:20000'],
            'next_steps' => ['nullable', 'string', 'max:20000'],
            'local_doctor_questions' => ['nullable', 'string', 'max:20000'],
        ]);

        $report->update([
            'language' => $validated['language'],
            'plain_summary' => $validated['plain_summary'] ?? '',
            'scan_verification' => $validated['scan_verification'] ?? '',
            'treatment_options' => $validated['treatment_options'] ?? '',
            'next_steps' => $validated['next_steps'] ?? '',
            'local_doctor_questions' => $validated['local_doctor_questions'] ?? '',
        ]);

        $report->refresh();

        return response()->json([
            'status' => 'saved',
            'saved_at' => $report->updated_at->format('H:i'),
            'updated_at' => $report->updated_at->toIso8601String(),
            'is_complete' => $report->isComplete(),
        ]);
    }

    public function signAndLock(Request $request, MedicalReport $report, VerifiedReportPdfService $pdfService): RedirectResponse
    {
        $dossier = $report->dossier;
        if (! $dossier) {
            abort(404);
        }

        Gate::authorize('accessWorkspace', $dossier);

        if ($report->is_locked) {
            return redirect()
                ->route('doctor.dossiers.workspace', $dossier)
                ->with('status', __('workspace_report_locked'));
        }

        if (! $report->isComplete()) {
            return redirect()
                ->route('doctor.dossiers.workspace', $dossier)
                ->withErrors(['report' => __('workspace_incomplete_error')]);
        }

        $report->update([
            'verification_token' => $report->verification_token ?: MedicalReport::generateVerificationToken(),
            'is_locked' => true,
            'signed_at' => now(),
        ]);

        $pdfService->generateAndStore($report);

        $dossier->update([
            'status' => MedicalCase::STATUS_COMPLETED,
        ]);

        return redirect()
            ->route('doctor.dossiers.workspace', $dossier)
            ->with('status', __('workspace_signed_notice'));
    }

    private function classifyFileKind(string $mime, string $ext): string
    {
        $mimeLower = strtolower($mime);
        if (str_starts_with($mimeLower, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return 'image';
        }

        if ($mimeLower === 'application/pdf' || $ext === 'pdf') {
            return 'pdf';
        }

        return 'archive';
    }

    private function guessMimeFromExtension(string $ext): string
    {
        return match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
            'zip' => 'application/zip',
            default => 'application/octet-stream',
        };
    }
}
