@extends('layouts.app')

@section('content')
<section class="py-12 lg:py-16 bg-slate-50 dark:bg-navy-950 min-h-[75vh]">
    <div class="max-w-7xl mx-auto px-6 space-y-10">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white">{{ __('assistant_workspace_title') }}</h1>
                <p class="mt-1 text-lg text-slate-600 dark:text-slate-300">{{ __('assistant_workspace_subtitle') }}</p>
            </div>
            @if (Auth::user()->isMedicalStaff())
                <a href="{{ route('doctor.cases.index') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-navy-950 font-semibold text-sm">
                    {{ __('nav_doctor_space') }}
                </a>
            @endif
        </div>

        <div class="rounded-2xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 p-5 text-base text-sky-900 dark:text-sky-200">
            {{ __('assistant_scope_notice') }}
        </div>

        <!-- Incoming Intake Screening Queue -->
        <div class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
            <div class="px-6 py-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('assistant_intake_queue') }}</h2>
                <span class="px-3 py-1 rounded-full bg-sky-100 dark:bg-sky-950 text-sky-800 dark:text-sky-300 text-xs font-bold">{{ $intakeQueue->count() }}</span>
            </div>

            @if ($intakeQueue->isEmpty())
                <div class="p-8 text-center text-lg text-slate-500 dark:text-slate-400">
                    {{ __('portal_cases_empty') }}
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-start border-collapse text-base">
                        <thead class="bg-slate-50 dark:bg-navy-950 text-slate-600 dark:text-slate-400 text-sm uppercase">
                            <tr>
                                <th class="px-6 py-4 text-start">#</th>
                                <th class="px-6 py-4 text-start">{{ __('doctor_patient') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('case_region') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('case_status') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('case_files') }}</th>
                                <th class="px-6 py-4 text-end"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($intakeQueue as $case)
                                <tr>
                                    <td class="px-6 py-4 font-mono text-sm">#{{ $case->id }}</td>
                                    <td class="px-6 py-4 font-semibold text-slate-900 dark:text-white">{{ $case->user?->name }}</td>
                                    <td class="px-6 py-4">{{ $case->anatomical_region }}</td>
                                    <td class="px-6 py-4">
                                        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold {{ $case->status === 'documents_requested' ? 'bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300' : 'bg-sky-100 dark:bg-sky-950 text-sky-800 dark:text-sky-300' }}">
                                            {{ __('status_' . $case->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        @if ($case->dicom_archive_path)
                                            <span class="inline-flex items-center gap-1 text-slate-700 dark:text-slate-200 font-medium">
                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                <span>DICOM / PDF</span>
                                            </span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-end">
                                        <a href="{{ route('assistant.cases.show', $case) }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white text-sm font-bold">
                                            {{ __('doctor_review_btn') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        @if ($screenedCases->isNotEmpty())
            <div class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
                <div class="px-6 py-5 border-b border-slate-200 dark:border-slate-800">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('assistant_screened_cases') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-start border-collapse text-base">
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($screenedCases as $case)
                                <tr>
                                    <td class="px-6 py-4 font-mono text-sm">#{{ $case->id }}</td>
                                    <td class="px-6 py-4 font-semibold">{{ $case->user?->name }}</td>
                                    <td class="px-6 py-4">{{ $case->anatomical_region }}</td>
                                    <td class="px-6 py-4">
                                        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300">
                                            {{ __('status_' . $case->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-end">
                                        <a href="{{ route('assistant.cases.show', $case) }}" class="text-sm font-semibold text-clinical-primary dark:text-sky-400 hover:underline">
                                            {{ __('doctor_review_btn') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
