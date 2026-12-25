@extends('layouts.app')

@section('content')
<section class="py-12 lg:py-16 bg-slate-50 dark:bg-navy-950 min-h-[75vh]">
    <div class="max-w-4xl mx-auto px-6 space-y-8">
        @include('partials.admin-nav')

        <div>
            <a href="{{ route('doctor.cases.index') }}" class="text-base font-semibold text-clinical-primary dark:text-sky-400 hover:underline">
                &larr; {{ __('doctor_workspace_title') }}
            </a>
            <h1 class="mt-3 text-3xl font-extrabold text-slate-900 dark:text-white">
                #{{ $medicalCase->id }} — {{ $medicalCase->anatomical_region }}
            </h1>
            <p class="mt-1 text-lg text-slate-600 dark:text-slate-300">
                {{ __('doctor_patient') }}: <strong>{{ $medicalCase->user?->name }}</strong> ({{ $medicalCase->user?->email }})
                · <span class="font-semibold">{{ __('status_' . $medicalCase->status) }}</span>
            </p>
            @can('accessWorkspace', $medicalCase)
                <div class="mt-4">
                    <a href="{{ route('doctor.dossiers.workspace', $medicalCase) }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white text-sm font-bold transition-colors shadow-xs">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0V12a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 12V5.25" />
                        </svg>
                        <span>{{ __('workspace_open_btn') }}</span>
                    </a>
                </div>
            @endcan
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

        <!-- Patient Clinical Info & Imaging Download -->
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

            @if ($medicalCase->privacy_consent_at && $medicalCase->triage_disclaimer_at)
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-navy-950 p-4 text-sm text-slate-700 dark:text-slate-300 flex flex-wrap items-center justify-between gap-2">
                    <span class="font-semibold">{{ __('consent_recorded_badge') }} ({{ $medicalCase->consent_version }})</span>
                    <span class="font-mono text-xs text-slate-500">{{ $medicalCase->privacy_consent_at->format('Y-m-d H:i') }} · {{ __('triage_status_' . $medicalCase->triage_status) }}</span>
                </div>
            @endif

            @if ($medicalCase->intake_verified_at || $medicalCase->assistant_notes)
                <div class="mt-4 rounded-2xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 p-4 space-y-1">
                    @if ($medicalCase->intake_verified_at)
                        <p class="text-sm font-bold text-clinical-primary dark:text-sky-300">
                            {{ __('doctor_intake_verified_badge') }} ({{ $medicalCase->intakeVerifier?->name }} · {{ $medicalCase->intake_verified_at->format('Y-m-d H:i') }})
                        </p>
                    @endif
                    @if ($medicalCase->assistant_notes)
                        <p class="text-base text-slate-700 dark:text-slate-300">{{ $medicalCase->assistant_notes }}</p>
                    @endif
                </div>
            @endif
        </div>

        <!-- Eligibility Triage Decision Panel -->
        @if (in_array($medicalCase->status, [\App\Models\MedicalCase::STATUS_DRAFT, \App\Models\MedicalCase::STATUS_PENDING_TRIAGE], true))
            <form method="POST" action="{{ route('doctor.cases.triage', $medicalCase) }}" class="rounded-3xl bg-white dark:bg-navy-900 border-2 border-sky-300 dark:border-sky-800 p-8 space-y-5 shadow-xs">
                @csrf
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('doctor_triage_queue') }}</h2>

                <div>
                    <label for="triage_note" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">
                        {{ __('doctor_triage_note_label') }}
                    </label>
                    <textarea id="triage_note" name="triage_note" rows="3" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-3">{{ old('triage_note', $medicalCase->triage_note) }}</textarea>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <button type="submit" name="decision" value="approve" class="flex-1 min-w-[220px] py-3.5 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-base transition-colors cursor-pointer">
                        {{ __('doctor_triage_accept_btn') }}
                    </button>
                    <button type="submit" name="decision" value="decline_er" class="flex-1 min-w-[220px] py-3.5 px-6 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-base transition-colors cursor-pointer">
                        {{ __('doctor_triage_decline_btn') }}
                    </button>
                </div>
            </form>
        @endif

        <!-- Doctor Evaluation & PDF Report Upload Form -->
        <form method="POST" action="{{ route('doctor.cases.update', $medicalCase) }}" enctype="multipart/form-data" class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-8 space-y-6">
            @csrf
            @method('PATCH')

            <div>
                <label for="status" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">
                    {{ __('case_status') }}
                </label>
                <select id="status" name="status" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3">
                    <option value="paid" @selected($medicalCase->status === 'paid')>{{ __('status_paid') }}</option>
                    <option value="pending" @selected($medicalCase->status === 'pending')>{{ __('status_pending') }}</option>
                    <option value="in_review" @selected($medicalCase->status === 'in_review')>{{ __('status_in_review') }}</option>
                    <option value="completed" @selected($medicalCase->status === 'completed')>{{ __('status_completed') }}</option>
                    <option value="declined_er" @selected($medicalCase->status === 'declined_er')>{{ __('status_declined_er') }}</option>
                </select>
            </div>

            <div>
                <label for="doctor_notes" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">
                    {{ __('doctor_notes_label') }}
                </label>
                <textarea id="doctor_notes" name="doctor_notes" rows="6" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3">{{ old('doctor_notes', $medicalCase->doctor_notes) }}</textarea>
            </div>

            <div>
                <label for="doctor_report" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">
                    {{ __('doctor_report_upload') }}
                </label>
                <input id="doctor_report" name="doctor_report" type="file" accept=".pdf" class="block w-full text-base text-slate-700 dark:text-slate-300 file:me-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-base file:font-semibold file:bg-clinical-blue file:text-white hover:file:bg-clinical-primary cursor-pointer" />
                @if ($medicalCase->doctor_report_path)
                    <p class="mt-2">
                        <a href="{{ route('cases.download', ['case' => $medicalCase, 'type' => 'report']) }}" class="text-sm font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">
                            {{ __('case_download_report') }}
                        </a>
                    </p>
                @endif
            </div>

            <button type="submit" class="w-full py-4 px-6 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors shadow-sm cursor-pointer">
                {{ __('doctor_save_case') }}
            </button>
        </form>
    </div>
</section>
@endsection
