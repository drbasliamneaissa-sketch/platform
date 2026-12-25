@extends('layouts.app')

@section('content')
<section class="py-12 lg:py-16 bg-slate-50 dark:bg-navy-950 min-h-[75vh]">
    <div class="max-w-7xl mx-auto px-6 space-y-10">
        @include('partials.admin-nav')

        <div>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white">{{ __('doctor_workspace_title') }}</h1>
            <p class="mt-1 text-lg text-slate-600 dark:text-slate-300">{{ __('doctor_workspace_subtitle') }}</p>
        </div>

        <!-- Pending Triage Queue (Eligibility Screening) -->
        <div class="rounded-3xl bg-white dark:bg-navy-900 border border-sky-200 dark:border-sky-800 overflow-hidden shadow-xs">
            <div class="px-6 py-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('doctor_triage_queue') }}</h2>
                <span class="px-3 py-1 rounded-full bg-sky-100 dark:bg-sky-950 text-sky-800 dark:text-sky-300 text-xs font-bold">{{ $triageCases->count() }}</span>
            </div>

            @if ($triageCases->isEmpty())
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
                                <th class="px-6 py-4 text-start">{{ __('case_date') }}</th>
                                <th class="px-6 py-4 text-end"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($triageCases as $case)
                                <tr>
                                    <td class="px-6 py-4 font-mono text-sm">#{{ $case->id }}</td>
                                    <td class="px-6 py-4 font-semibold text-slate-900 dark:text-white">{{ $case->user?->name }}</td>
                                    <td class="px-6 py-4">{{ $case->anatomical_region }}</td>
                                    <td class="px-6 py-4">
                                        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-sky-100 dark:bg-sky-950 text-sky-800 dark:text-sky-300">
                                            {{ __('status_' . $case->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500">{{ $case->created_at->format('Y-m-d') }}</td>
                                    <td class="px-6 py-4 text-end space-x-2 rtl:space-x-reverse whitespace-nowrap">
                                        @can('accessWorkspace', $case)
                                            <a href="{{ route('doctor.dossiers.workspace', $case) }}" class="inline-flex items-center px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:border-clinical-sky text-slate-800 dark:text-slate-100 text-sm font-bold">
                                                {{ __('workspace_open_btn') }}
                                            </a>
                                        @endcan
                                        <a href="{{ route('doctor.cases.show', $case) }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white text-sm font-bold">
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

        <!-- Eligible / Paid / Active Consultations -->
        <div class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
            <div class="px-6 py-5 border-b border-slate-200 dark:border-slate-800">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('doctor_active_cases') }}</h2>
            </div>

            @if ($activeCases->isEmpty())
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
                                <th class="px-6 py-4 text-start">{{ __('case_date') }}</th>
                                <th class="px-6 py-4 text-end"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($activeCases as $case)
                                <tr>
                                    <td class="px-6 py-4 font-mono text-sm">#{{ $case->id }}</td>
                                    <td class="px-6 py-4 font-semibold text-slate-900 dark:text-white">{{ $case->user?->name }}</td>
                                    <td class="px-6 py-4">{{ $case->anatomical_region }}</td>
                                    <td class="px-6 py-4">
                                        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold {{ in_array($case->status, ['paid', 'in_review'], true) ? 'bg-sky-100 dark:bg-sky-950 text-sky-800 dark:text-sky-300' : 'bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300' }}">
                                            {{ __('status_' . $case->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500">{{ $case->created_at->format('Y-m-d') }}</td>
                                    <td class="px-6 py-4 text-end space-x-2 rtl:space-x-reverse whitespace-nowrap">
                                        @can('accessWorkspace', $case)
                                            <a href="{{ route('doctor.dossiers.workspace', $case) }}" class="inline-flex items-center px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:border-clinical-sky text-slate-800 dark:text-slate-100 text-sm font-bold">
                                                {{ __('workspace_open_btn') }}
                                            </a>
                                        @endcan
                                        <a href="{{ route('doctor.cases.show', $case) }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white text-sm font-bold">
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

        @if ($completedCases->isNotEmpty())
            <div class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
                <div class="px-6 py-5 border-b border-slate-200 dark:border-slate-800">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('doctor_completed_cases') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-start border-collapse text-base">
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($completedCases as $case)
                                <tr>
                                    <td class="px-6 py-4 font-mono text-sm">#{{ $case->id }}</td>
                                    <td class="px-6 py-4 font-semibold">{{ $case->user?->name }}</td>
                                    <td class="px-6 py-4">{{ $case->anatomical_region }}</td>
                                    <td class="px-6 py-4">
                                        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold {{ $case->status === 'declined_er' ? 'bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300' : 'bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300' }}">
                                            {{ __('status_' . $case->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-end">
                                        <a href="{{ route('doctor.cases.show', $case) }}" class="text-sm font-semibold text-clinical-primary dark:text-sky-400 hover:underline">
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
