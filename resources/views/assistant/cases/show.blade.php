@extends('layouts.app')

@section('content')
<section class="py-12 lg:py-16 bg-slate-50 dark:bg-navy-950 min-h-[75vh]">
    <div class="max-w-4xl mx-auto px-6 space-y-8">
        <div>
            <a href="{{ route('assistant.cases.index') }}" class="text-base font-semibold text-clinical-primary dark:text-sky-400 hover:underline">
                &larr; {{ __('assistant_workspace_title') }}
            </a>
            <h1 class="mt-3 text-3xl font-extrabold text-slate-900 dark:text-white">
                #{{ $medicalCase->id }} — {{ $medicalCase->anatomical_region }}
            </h1>
            <p class="mt-1 text-lg text-slate-600 dark:text-slate-300">
                {{ __('doctor_patient') }}: <strong>{{ $medicalCase->user?->name }}</strong> ({{ $medicalCase->user?->email }})
                · <span class="font-semibold">{{ __('status_' . $medicalCase->status) }}</span>
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-5 text-base font-medium text-emerald-800 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 p-5 text-base text-red-700 dark:text-red-300">
                <ul class="list-disc ps-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Clinical Summary & Imaging Readability Inspection -->
        <div class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-8 space-y-4">
            <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('case_summary') }}</h2>
            <p class="text-lg text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line">{{ $medicalCase->clinical_summary }}</p>

            @if ($medicalCase->dicom_archive_path)
                <div class="pt-3">
                    <a href="{{ route('cases.download', ['case' => $medicalCase, 'type' => 'dicom']) }}" class="inline-flex items-center px-5 py-3 rounded-xl bg-slate-100 dark:bg-navy-800 hover:bg-slate-200 dark:hover:bg-navy-700 font-bold text-base text-slate-900 dark:text-white">
                        {{ __('case_download_imaging') }}
                    </a>
                </div>
            @endif
        </div>

        <!-- Scoped Intake Screening Form (No Final Report Signing or Payment Unlock) -->
        @if (in_array($medicalCase->status, [\App\Models\MedicalCase::STATUS_DRAFT, \App\Models\MedicalCase::STATUS_DOCUMENTS_REQUESTED, \App\Models\MedicalCase::STATUS_PENDING_TRIAGE], true))
            <form method="POST" action="{{ route('assistant.cases.intake', $medicalCase) }}" class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-8 space-y-5 shadow-xs">
                @csrf
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('assistant_workspace_title') }}</h2>
                <p class="text-base text-slate-600 dark:text-slate-300">{{ __('assistant_scope_notice') }}</p>

                <div>
                    <label for="assistant_notes" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">
                        {{ __('assistant_notes_label') }}
                    </label>
                    <textarea id="assistant_notes" name="assistant_notes" rows="4" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-3">{{ old('assistant_notes', $medicalCase->assistant_notes) }}</textarea>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <button type="submit" name="action" value="verify" class="flex-1 min-w-[220px] py-3.5 px-6 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-base transition-colors cursor-pointer">
                        {{ __('assistant_verify_btn') }}
                    </button>
                    <button type="submit" name="action" value="request_docs" class="flex-1 min-w-[220px] py-3.5 px-6 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-base transition-colors cursor-pointer">
                        {{ __('assistant_request_docs_btn') }}
                    </button>
                </div>
            </form>
        @endif
    </div>
</section>
@endsection
