@php
    $isRtl = ($locale ?? app()->getLocale()) === 'ar';
    $verifyDoctor = $doctor ?? currentDoctor();
    $verifyBrandName = $verifyDoctor ? $verifyDoctor->localizedName($locale ?? app()->getLocale()) : __('brand_name');
    $verifyMonogram = $verifyDoctor ? $verifyDoctor->monogram($locale ?? app()->getLocale()) : ($isRtl ? 'ع' : 'AB');
@endphp
<!doctype html>
<html lang="{{ $locale ?? app()->getLocale() }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
    <title>{{ $isValid ? __('verify_valid_title') : __('verify_invalid_title') }} — {{ $verifyBrandName }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}" />

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 dark:bg-navy-950 text-slate-900 dark:text-slate-100 antialiased flex flex-col items-center justify-center p-6">

    <main class="w-full max-w-xl rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 shadow-sm p-8 space-y-6">
        <!-- Brand Header -->
        <div class="flex items-center justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-navy-950 flex items-center justify-center font-bold text-sm">
                    {{ $verifyMonogram }}
                </div>
                <div>
                    <p class="font-bold text-base text-slate-900 dark:text-white">{{ $verifyBrandName }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('verify_page_subtitle') }}</p>
                </div>
            </div>
        </div>

        @if ($isValid && $report)
            <!-- Valid Official Report Badge -->
            <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50/70 dark:bg-emerald-950/30 p-5 flex items-start gap-3.5">
                <svg class="w-6 h-6 shrink-0 mt-0.5 text-emerald-700 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                </svg>
                <div class="space-y-1">
                    <h1 class="text-lg font-extrabold text-emerald-900 dark:text-emerald-200">
                        {{ __('verify_valid_title') }}
                    </h1>
                    <p class="text-sm text-emerald-800/90 dark:text-emerald-300/90">
                        {{ __('verify_valid_bilingual_note') }}
                    </p>
                </div>
            </div>

            <!-- Strictly Non-Identifying Metadata Only (No Full Name, No Clinical Text, No PDF Link) -->
            <dl class="divide-y divide-slate-100 dark:divide-slate-800 text-sm sm:text-base">
                <div class="py-3.5 flex items-center justify-between gap-4">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('verify_document_id') }}</dt>
                    <dd class="font-mono font-bold text-slate-900 dark:text-white" dir="ltr">{{ $token }}</dd>
                </div>
                <div class="py-3.5 flex items-center justify-between gap-4">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('verify_specialist') }}</dt>
                    <dd class="font-semibold text-slate-900 dark:text-white text-end">
                        {{ $specialistName ?? ($doctor ? $doctor->localizedName($locale ?? app()->getLocale()) : '') }}
                    </dd>
                </div>
                <div class="py-3.5 flex items-center justify-between gap-4">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('verify_specialty') }}</dt>
                    <dd class="text-slate-800 dark:text-slate-200 text-end">
                        {{ $specialistSpecialty ?? ($doctor ? $doctor->localizedSpecialty($locale ?? app()->getLocale()) : '') }}
                    </dd>
                </div>
                <div class="py-3.5 flex items-center justify-between gap-4">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('verify_order_number') }}</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-white" dir="ltr">{{ $orderNumber }}</dd>
                </div>
                <div class="py-3.5 flex items-center justify-between gap-4">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('verify_clinic_location') }}</dt>
                    <dd class="text-slate-800 dark:text-slate-200 text-end">
                        {{ $clinicLocation ?? ($doctor ? $doctor->clinicLocation() : '') }}
                    </dd>
                </div>
                <div class="py-3.5 flex items-center justify-between gap-4">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('verify_issue_date') }}</dt>
                    <dd class="font-mono text-slate-900 dark:text-white" dir="ltr">{{ ($report->signed_at ?? $report->updated_at)->format('Y-m-d H:i') }}</dd>
                </div>
                <div class="py-3.5 flex items-center justify-between gap-4">
                    <dt class="text-slate-500 dark:text-slate-400">{{ __('verify_patient_initials') }}</dt>
                    <dd class="font-bold text-slate-900 dark:text-white" dir="ltr">{{ $patientInitials }}</dd>
                </div>
            </dl>
        @else
            <!-- Invalid / Not Found State -->
            <div role="alert" class="rounded-2xl border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-navy-950 p-6 flex items-start gap-3.5">
                <svg class="w-6 h-6 shrink-0 mt-0.5 text-slate-700 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
                <div class="space-y-1.5">
                    <h1 class="text-lg font-extrabold text-slate-900 dark:text-white">
                        {{ __('verify_invalid_title') }}
                    </h1>
                    <p class="text-sm text-slate-600 dark:text-slate-300">
                        {{ __('verify_invalid_desc') }}
                    </p>
                    <p class="font-mono text-xs text-slate-500 pt-1" dir="ltr">{{ $token }}</p>
                </div>
            </div>
        @endif

        <p class="pt-4 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400 text-center">
            {{ __('verify_privacy_note') }}
        </p>
    </main>

</body>
</html>
