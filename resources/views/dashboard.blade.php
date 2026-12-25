@extends('layouts.app')

@section('content')
<section class="py-12 lg:py-16 bg-slate-50 dark:bg-navy-950 min-h-[75vh]">
    <div class="max-w-7xl mx-auto px-6 space-y-8">
        <!-- Header Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white">{{ __('portal_title') }}</h1>
                <p class="mt-1 text-lg text-slate-600 dark:text-slate-300">{{ __('portal_subtitle') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <span class="inline-flex items-center px-3.5 py-2 rounded-xl bg-sky-50 dark:bg-sky-950/60 border border-sky-200 dark:border-sky-800 text-clinical-primary dark:text-sky-300 font-semibold text-sm">
                    {{ __('portal_vault_badge') }}
                </span>
                @if ($user->isMedicalStaff())
                    <a href="{{ route('doctor.cases.index') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-navy-950 font-semibold text-sm">
                        {{ __('nav_doctor_space') }}
                    </a>
                @endif
                @if ($user->isClinicalStaff())
                    <a href="{{ route('assistant.cases.index') }}" class="inline-flex items-center px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-white font-semibold text-sm">
                        {{ __('nav_assistant_space') }}
                    </a>
                @endif
            </div>
        </div>

        @if (session('status'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-5 text-base font-medium text-emerald-900 dark:text-emerald-200">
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

        <!-- Unread Patient Triage Notifications -->
        @if ($notifications->isNotEmpty())
            <div class="rounded-2xl bg-white dark:bg-navy-900 border border-sky-200 dark:border-sky-800 p-6 shadow-xs space-y-3">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ __('notif_view_portal') }}</h2>
                    <form method="POST" action="{{ route('notifications.read') }}">
                        @csrf
                        <button type="submit" class="text-sm font-semibold text-clinical-primary dark:text-sky-400 hover:underline cursor-pointer">
                            {{ __('notifications_mark_read') }}
                        </button>
                    </form>
                </div>
                <ul class="space-y-2 text-base text-slate-700 dark:text-slate-300">
                    @foreach ($notifications as $notification)
                        @php $data = $notification->data; @endphp
                        <li class="p-3 rounded-xl bg-slate-50 dark:bg-navy-950 border border-slate-200 dark:border-slate-800">
                            <span class="font-semibold">#{{ $data['medical_case_id'] ?? '' }} — {{ $data['anatomical_region'] ?? '' }}:</span>
                            <span>{{ __('status_' . ($data['outcome'] ?? 'pending_triage')) }}</span>
                            @if (! empty($data['triage_note']))
                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $data['triage_note'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($primaryCase)
            @php
                $readiness = $primaryCase->readinessBreakdown();
                $jointKey = $primaryCase->jointPreparationGuideKey();
            @endphp

            <!-- Primary Active File Readiness & Joint Preparation Guide -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 space-y-6 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                #{{ $primaryCase->id }} · {{ $primaryCase->anatomical_region }}
                            </span>
                            <h2 class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ __('portal_readiness_title') }}</h2>
                        </div>
                        <span class="text-2xl font-extrabold text-clinical-primary dark:text-sky-400" dir="ltr">{{ $readiness['score'] }}%</span>
                    </div>

                    <!-- Progress Bar -->
                    <div class="w-full h-3 rounded-full bg-slate-100 dark:bg-navy-950 overflow-hidden">
                        <div class="h-full rounded-full bg-clinical-teal transition-all duration-300" style="width: {{ $readiness['score'] }}%"></div>
                    </div>

                    <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-base">
                        @foreach ([
                            'region' => $readiness['region_done'],
                            'summary' => $readiness['summary_done'],
                            'imaging' => $readiness['imaging_done'],
                            'eligibility' => $readiness['eligibility_done'],
                        ] as $stepKey => $done)
                            <li class="flex items-center gap-2.5 p-3 rounded-xl {{ $done ? 'bg-emerald-50/70 dark:bg-emerald-950/30 text-emerald-900 dark:text-emerald-200' : 'bg-slate-50 dark:bg-navy-950 text-slate-600 dark:text-slate-400' }}">
                                <svg class="w-5 h-5 shrink-0 {{ $done ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $done ? 'M5 13l4 4L19 7' : 'M12 6v6l4 2' }}" />
                                </svg>
                                <span>{{ __("portal_readiness_step_{$stepKey}") }}</span>
                            </li>
                        @endforeach
                    </ul>

                    @if ($primaryCase->isEditableDraft())
                        <form method="POST" action="{{ route('cases.draft.update', $primaryCase) }}" enctype="multipart/form-data" class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-4">
                            @csrf
                            @method('PATCH')

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="primary_region" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('case_region') }}</label>
                                    <select id="primary_region" name="anatomical_region" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5">
                                        @foreach (\App\Models\MedicalCase::ANATOMICAL_REGIONS as $region)
                                            <option value="{{ $region }}" @selected(old('anatomical_region', $primaryCase->anatomical_region) === $region)>
                                                {{ __('region_' . \Illuminate\Support\Str::slug($region, '_')) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="primary_file" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('case_file_label') }}</label>
                                    <input id="primary_file" name="medical_file" type="file" accept=".zip,.pdf,.jpg,.jpeg,.png" class="block w-full text-sm text-slate-700 dark:text-slate-300 file:me-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-clinical-blue file:text-white hover:file:bg-clinical-primary cursor-pointer" />
                                </div>
                            </div>

                            <div>
                                <label for="primary_summary" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('case_summary') }}</label>
                                <textarea id="primary_summary" name="clinical_summary" rows="3" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5">{{ old('clinical_summary', $primaryCase->clinical_summary) }}</textarea>
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                <button type="submit" class="px-5 py-3 rounded-xl border border-slate-300 dark:border-slate-700 hover:border-clinical-sky text-slate-800 dark:text-white font-bold text-base transition-colors cursor-pointer">
                                    {{ __('portal_update_draft_btn') }}
                                </button>
                                @if ($primaryCase->dicom_archive_path)
                                    <a href="{{ route('cases.download', ['case' => $primaryCase, 'type' => 'dicom']) }}" class="text-sm font-semibold text-clinical-primary dark:text-sky-400 hover:underline">
                                        {{ __('case_download_imaging') }}
                                    </a>
                                @endif
                            </div>
                        </form>

                        @if (in_array($primaryCase->status, [\App\Models\MedicalCase::STATUS_DRAFT, \App\Models\MedicalCase::STATUS_DOCUMENTS_REQUESTED], true))
                            <form
                                method="POST"
                                action="{{ route('cases.triage.submit', $primaryCase) }}"
                                x-data="{ privacy: false, disclaimer: false }"
                                class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-4"
                            >
                                @csrf
                                @include('partials.clinical-consent-gate', ['prefix' => 'primary'])

                                <button
                                    type="submit"
                                    :disabled="!(privacy && disclaimer)"
                                    :class="!(privacy && disclaimer) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-clinical-primary cursor-pointer'"
                                    class="w-full py-3.5 px-6 rounded-xl bg-clinical-blue text-white font-bold text-base transition-colors shadow-sm"
                                >
                                    {{ __('portal_submit_triage_btn') }}
                                </button>
                            </form>
                        @endif
                    @endif

                    @if ($primaryCase->files_purged_at)
                        <div class="rounded-2xl border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-navy-950 p-4 flex items-center gap-3 text-sm sm:text-base text-slate-700 dark:text-slate-300">
                            <svg class="w-5 h-5 shrink-0 text-slate-600 dark:text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                            </svg>
                            <span>{{ __('files_purged_badge') }} ({{ $primaryCase->files_purged_at->format('Y-m-d') }})</span>
                        </div>
                    @endif

                    @if ($primaryCase->status === \App\Models\MedicalCase::STATUS_DOCUMENTS_REQUESTED)
                        <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-5 space-y-2">
                            <h3 class="text-lg font-bold text-amber-900 dark:text-amber-200">{{ __('portal_docs_requested_title') }}</h3>
                            <p class="text-base text-amber-900/90 dark:text-amber-200/90">{{ __('portal_docs_requested_desc') }}</p>
                            @if ($primaryCase->assistant_notes)
                                <p class="pt-2 border-t border-amber-200/80 dark:border-amber-800 text-base font-medium text-amber-950 dark:text-amber-100">
                                    {{ $primaryCase->assistant_notes }}
                                </p>
                            @endif
                        </div>
                    @elseif ($primaryCase->status === \App\Models\MedicalCase::STATUS_PENDING_TRIAGE)
                        <div class="rounded-2xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800 p-5">
                            <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ __('portal_triage_pending_title') }}</h3>
                            <p class="mt-1 text-base text-slate-700 dark:text-slate-300">{{ __('portal_triage_pending_desc') }}</p>
                        </div>
                    @elseif ($primaryCase->status === \App\Models\MedicalCase::STATUS_DECLINED_ER)
                        <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-5 space-y-2">
                            <h3 class="text-lg font-bold text-amber-900 dark:text-amber-200">{{ __('portal_declined_er_title') }}</h3>
                            <p class="text-base text-amber-900/90 dark:text-amber-200/90">{{ __('portal_declined_er_desc') }}</p>
                            @if ($primaryCase->triage_note)
                                <p class="pt-2 border-t border-amber-200/80 dark:border-amber-800 text-base font-medium text-amber-950 dark:text-amber-100">
                                    {{ $primaryCase->triage_note }}
                                </p>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Dynamic Joint Preparation Guide -->
                <aside class="lg:col-span-5 rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 space-y-5 shadow-xs">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-clinical-teal">{{ $primaryCase->anatomical_region }}</span>
                        <h2 class="mt-1 text-xl font-bold text-slate-900 dark:text-white">{{ __('prep_title') }}</h2>
                    </div>

                    <ul class="space-y-3 text-base text-slate-700 dark:text-slate-300 leading-relaxed">
                        <li class="flex items-start gap-2.5">
                            <svg class="w-5 h-5 text-clinical-teal shrink-0 mt-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>{{ __("prep_{$jointKey}_1") }}</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <svg class="w-5 h-5 text-clinical-teal shrink-0 mt-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            <span>{{ __("prep_{$jointKey}_2") }}</span>
                        </li>
                    </ul>

                    <div class="rounded-2xl bg-slate-50 dark:bg-navy-950 border border-slate-200 dark:border-slate-800 p-4 text-sm sm:text-base text-slate-600 dark:text-slate-300">
                        {{ __('prep_dicom_tip') }}
                    </div>
                </aside>
            </div>
        @endif

        <!-- CONDITIONAL CONSULTATION FEE UNLOCK (ONLY WHEN triage_approved) -->
        @if ($eligibleCase && $plans->isNotEmpty())
            <div id="eligible-consultation" class="rounded-3xl bg-white dark:bg-navy-900 border-2 border-clinical-sky p-8 shadow-sm space-y-6">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 text-xs font-bold">
                        #{{ $eligibleCase->id }} · {{ $eligibleCase->anatomical_region }}
                    </span>
                    <h2 class="mt-3 text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">{{ __('portal_eligible_title') }}</h2>
                    <p class="mt-2 text-lg text-slate-600 dark:text-slate-300">{{ __('portal_eligible_desc') }}</p>
                    @if ($eligibleCase->triage_note)
                        <p class="mt-2 text-base font-medium text-clinical-primary dark:text-sky-300">{{ $eligibleCase->triage_note }}</p>
                    @endif
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    @foreach ($plans as $plan)
                        <div class="rounded-2xl bg-slate-50 dark:bg-navy-950 border border-slate-200 dark:border-slate-800 p-6 flex flex-col justify-between">
                            <div>
                                <h3 class="text-xl font-bold text-slate-900 dark:text-white">{{ $plan->localizedName($locale) }}</h3>
                                <div class="mt-3 space-y-0.5" dir="ltr">
                                    <p class="text-2xl font-extrabold text-slate-900 dark:text-white">{{ number_format($plan->price_dzd) }} DZD</p>
                                    <p class="text-sm font-semibold text-clinical-teal">{{ $plan->formattedEur() }} / {{ $plan->formattedUsd() }} USD</p>
                                </div>
                                <p class="mt-3 text-base text-slate-600 dark:text-slate-300">{{ $plan->localizedDescription($locale) }}</p>
                            </div>

                            <div class="mt-6 space-y-2.5">
                                <form method="POST" action="{{ route('cases.checkout', $eligibleCase) }}">
                                    @csrf
                                    <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                    <input type="hidden" name="provider" value="chargily">
                                    <input type="hidden" name="currency" value="DZD">
                                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm cursor-pointer">
                                        {{ __('pricing_pay_chargily') }}
                                    </button>
                                </form>

                                <div class="grid grid-cols-2 gap-2">
                                    <form method="POST" action="{{ route('cases.checkout', $eligibleCase) }}">
                                        @csrf
                                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                        <input type="hidden" name="provider" value="stripe">
                                        <input type="hidden" name="currency" value="EUR">
                                        <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-xs sm:text-sm cursor-pointer">
                                            {{ __('pricing_pay_stripe_eur') }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('cases.checkout', $eligibleCase) }}">
                                        @csrf
                                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                        <input type="hidden" name="provider" value="paypal">
                                        <input type="hidden" name="currency" value="USD">
                                        <button type="submit" class="w-full py-2.5 px-3 rounded-xl border border-slate-300 dark:border-slate-700 hover:border-clinical-sky text-slate-900 dark:text-white font-bold text-xs sm:text-sm cursor-pointer">
                                            {{ __('pricing_pay_paypal_usd') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @elseif ($primaryCase && $primaryCase->payment_status !== \App\Models\MedicalCase::PAYMENT_PAID)
            <div class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-7 flex items-start gap-4 text-slate-700 dark:text-slate-300 shadow-xs">
                <svg class="w-6 h-6 text-slate-500 dark:text-slate-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ __('payment_gate_locked_title') }}</h2>
                    <p class="mt-1 text-base text-slate-600 dark:text-slate-300">{{ __('payment_gate_locked_desc') }}</p>
                </div>
            </div>
        @endif

        <!-- Additional Private Document Vault Upload -->
        <div class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 shadow-xs">
            <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('draft_upload_title') }}</h2>
            <p class="mt-1 text-base text-slate-600 dark:text-slate-300">{{ __('draft_upload_desc') }}</p>

            <form method="POST" action="{{ route('cases.draft.store') }}" enctype="multipart/form-data" x-data="{ privacy: false, disclaimer: false }" class="mt-6 space-y-5">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                    <div class="md:col-span-4">
                        <label for="draft_region" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('case_region') }}
                        </label>
                        <select id="draft_region" name="anatomical_region" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5">
                            @foreach (\App\Models\MedicalCase::ANATOMICAL_REGIONS as $region)
                                <option value="{{ $region }}">{{ __('region_' . \Illuminate\Support\Str::slug($region, '_')) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-4">
                        <label for="draft_summary" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('case_summary') }}
                        </label>
                        <input
                            id="draft_summary"
                            name="clinical_summary"
                            type="text"
                            placeholder="{{ __('draft_default_summary') }}"
                            class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5"
                        />
                    </div>

                    <div class="md:col-span-4">
                        <label for="draft_file" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('case_file_label') }}
                        </label>
                        <input
                            id="draft_file"
                            name="medical_file"
                            type="file"
                            accept=".zip,.pdf,.jpg,.jpeg,.png"
                            required
                            class="block w-full text-sm text-slate-700 dark:text-slate-300 file:me-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-clinical-blue file:text-white hover:file:bg-clinical-primary cursor-pointer"
                        />
                    </div>
                </div>

                @include('partials.clinical-consent-gate', ['prefix' => 'vault'])

                <button
                    type="submit"
                    :disabled="!(privacy && disclaimer)"
                    :class="!(privacy && disclaimer) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-clinical-primary cursor-pointer'"
                    class="w-full sm:w-auto py-3 px-6 rounded-xl bg-clinical-blue text-white font-bold text-base transition-colors"
                >
                    {{ __('draft_upload_btn') }}
                </button>
            </form>
        </div>

        <!-- Medical Cases & Drafts Table -->
        <div class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
            <div class="px-6 py-5 border-b border-slate-200 dark:border-slate-800">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('portal_cases_heading') }}</h2>
            </div>

            @if ($cases->isEmpty())
                <div class="p-10 text-center text-lg text-slate-500 dark:text-slate-400">
                    {{ __('portal_cases_empty') }}
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-start border-collapse text-base">
                        <thead class="bg-slate-50 dark:bg-navy-950 text-slate-600 dark:text-slate-400 text-sm uppercase">
                            <tr>
                                <th class="px-6 py-4 text-start">#</th>
                                <th class="px-6 py-4 text-start">{{ __('case_region') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('case_status') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('case_date') }}</th>
                                <th class="px-6 py-4 text-end">{{ __('case_files') }}</th>
                                <th class="px-6 py-4 text-end">{{ __('case_actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($cases as $case)
                                <tr>
                                    <td class="px-6 py-4 font-mono text-sm">#{{ $case->id }}</td>
                                    <td class="px-6 py-4 font-semibold text-slate-900 dark:text-white">{{ $case->anatomical_region }}</td>
                                    <td class="px-6 py-4">
                                        @php
                                            $badgeClass = match ($case->status) {
                                                'completed', 'eligible_for_payment' => 'bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300',
                                                'paid', 'in_review', 'pending_triage' => 'bg-sky-100 dark:bg-sky-950 text-sky-800 dark:text-sky-300',
                                                'declined_er', 'documents_requested' => 'bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300',
                                                default => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300',
                                            };
                                        @endphp
                                        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold {{ $badgeClass }}">
                                            {{ __('status_' . $case->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 dark:text-slate-400">{{ $case->created_at->format('Y-m-d') }}</td>
                                    <td class="px-6 py-4 text-end space-x-3 rtl:space-x-reverse">
                                        @if ($case->dicom_archive_path)
                                            <a href="{{ route('cases.download', ['case' => $case, 'type' => 'dicom']) }}" class="text-sm font-semibold text-clinical-primary dark:text-sky-400 hover:underline">
                                                {{ __('case_download_imaging') }}
                                            </a>
                                        @endif
                                        @if ($case->doctor_report_path)
                                            <a href="{{ route('cases.download', ['case' => $case, 'type' => 'report']) }}" class="text-sm font-semibold text-emerald-600 dark:text-emerald-400 hover:underline">
                                                {{ __('case_download_report') }}
                                            </a>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-end">
                                        @if (in_array($case->status, ['draft', 'documents_requested'], true))
                                            <div class="inline-flex items-center gap-2">
                                                @if ($case->isReadyForTriage())
                                                    <form method="POST" action="{{ route('cases.triage.submit', $case) }}">
                                                        @csrf
                                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-clinical-blue hover:bg-clinical-primary text-white text-xs font-bold cursor-pointer">
                                                            {{ __('portal_submit_triage_btn') }}
                                                        </button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('cases.draft.destroy', $case) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 dark:border-red-900 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 text-xs font-semibold cursor-pointer">
                                                        {{ __('draft_delete_btn') }}
                                                    </button>
                                                </form>
                                            </div>
                                        @elseif ($case->status === 'eligible_for_payment')
                                            <a href="#eligible-consultation" class="inline-block px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                                                {{ __('portal_eligible_title') }}
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
