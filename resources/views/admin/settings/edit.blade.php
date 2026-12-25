@extends('layouts.app')

@section('content')
<section class="py-12 lg:py-16 bg-slate-50 dark:bg-navy-950 min-h-[75vh]">
    <div class="max-w-5xl mx-auto px-6 space-y-8">
        @include('partials.admin-nav')

        <div>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white">{{ __('admin_settings_title') }}</h1>
            <p class="mt-1 text-lg text-slate-600 dark:text-slate-300">{{ __('admin_settings_subtitle') }}</p>
        </div>

        @if (session('status'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-5 text-base font-medium text-emerald-800 dark:text-emerald-200 flex items-center gap-3">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                    <path d="m9 11 3 3L22 4" />
                </svg>
                <span>{{ session('status') }}</span>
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

        @php
            $selectedLocales = old('locales_allowed', is_array($doctor->locales_allowed) ? $doctor->locales_allowed : ['fr', 'en', 'ar']);
            $currentBrand = old('brand_color', $doctor->brand_color ?: '#003366');
            $secretGroups = [
                'chargily' => [
                    'title' => 'Chargily Pay (DZD)',
                    'fields' => [
                        'chargily_public_key' => __('admin_settings_chargily_public'),
                        'chargily_secret_key' => __('admin_settings_chargily_secret'),
                    ],
                ],
                'stripe' => [
                    'title' => 'Stripe (EUR / USD)',
                    'fields' => [
                        'stripe_key' => __('admin_settings_stripe_key'),
                        'stripe_secret' => __('admin_settings_stripe_secret'),
                        'stripe_webhook_secret' => __('admin_settings_stripe_webhook'),
                    ],
                ],
                'paypal' => [
                    'title' => 'PayPal (USD / EUR)',
                    'fields' => [
                        'paypal_client_id' => __('admin_settings_paypal_client_id'),
                        'paypal_secret' => __('admin_settings_paypal_secret'),
                        'paypal_webhook_id' => __('admin_settings_paypal_webhook_id'),
                    ],
                ],
            ];
        @endphp

        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-8">
            @csrf
            @method('PUT')

            <!-- 1. Identity & Clinic Display -->
            <section class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 space-y-6 shadow-xs">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-4 flex items-center gap-3">
                    <svg class="h-5 w-5 text-clinical-blue dark:text-sky-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 21h18" />
                        <path d="M5 21V7l8-4v18" />
                        <path d="M19 21V11l-6-4" />
                        <path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01" />
                    </svg>
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('admin_settings_section_identity') }}</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="full_name" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_full_name') }} *</label>
                        <input id="full_name" name="full_name" type="text" required value="{{ old('full_name', $doctor->full_name) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                    </div>
                    <div>
                        <label for="full_name_ar" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_full_name_ar') }}</label>
                        <input id="full_name_ar" name="full_name_ar" type="text" dir="rtl" value="{{ old('full_name_ar', $doctor->full_name_ar) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="clinic_name" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_clinic_name') }} *</label>
                        <input id="clinic_name" name="clinic_name" type="text" required value="{{ old('clinic_name', $doctor->clinic_name) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                    </div>
                    <div>
                        <label for="clinic_city" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_clinic_city') }} *</label>
                        <input id="clinic_city" name="clinic_city" type="text" required value="{{ old('clinic_city', $doctor->clinic_city) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                    </div>
                    <div>
                        <label for="clinic_country" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_clinic_country') }} *</label>
                        <input id="clinic_country" name="clinic_country" type="text" required maxlength="10" value="{{ old('clinic_country', $doctor->clinic_country) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base font-mono px-4 py-2.5 uppercase" />
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_email') }}</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $doctor->email) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                    </div>
                    <div>
                        <label for="phone" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_phone') }}</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone', $doctor->phone) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base font-mono px-4 py-2.5" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="whatsapp_url" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_whatsapp_url') }}</label>
                        <input id="whatsapp_url" name="whatsapp_url" type="url" placeholder="https://wa.me/213555000000" value="{{ old('whatsapp_url', $doctor->whatsapp_url) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base font-mono px-4 py-2.5" />
                    </div>
                </div>
            </section>

            <!-- 2. Branding, Languages & Clinical Operations -->
            <section class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 space-y-6 shadow-xs" x-data="{ brand: '{{ $currentBrand }}' }">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-4 flex items-center gap-3">
                    <svg class="h-5 w-5 text-clinical-blue dark:text-sky-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="13.5" cy="6.5" r=".5" fill="currentColor" />
                        <circle cx="17.5" cy="10.5" r=".5" fill="currentColor" />
                        <circle cx="8.5" cy="7.5" r=".5" fill="currentColor" />
                        <circle cx="6.5" cy="12.5" r=".5" fill="currentColor" />
                        <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2Z" />
                    </svg>
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('admin_settings_section_branding') }}</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="brand_color" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_brand_color') }}</label>
                        <div class="flex items-center gap-3">
                            <input type="color" x-model="brand" aria-label="{{ __('admin_settings_brand_color') }}" class="h-11 w-14 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 p-1 cursor-pointer" />
                            <input id="brand_color" name="brand_color" type="text" x-model="brand" pattern="^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$" class="flex-1 rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base font-mono px-4 py-2.5" />
                        </div>
                    </div>

                    <div>
                        <span class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">{{ __('admin_settings_locales_allowed') }} *</span>
                        <div class="flex flex-wrap items-center gap-4 pt-1">
                            @foreach (['fr' => 'Français (FR)', 'en' => 'English (EN)', 'ar' => 'العربية (AR)'] as $code => $label)
                                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                                    <input type="checkbox" name="locales_allowed[]" value="{{ $code }}" @checked(in_array($code, (array) $selectedLocales, true)) class="rounded border-slate-300 dark:border-slate-600 text-clinical-blue focus:ring-clinical-blue" />
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="default_sla_hours" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_default_sla_hours') }} *</label>
                        <input id="default_sla_hours" name="default_sla_hours" type="number" required min="12" max="720" value="{{ old('default_sla_hours', $doctor->default_sla_hours) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base font-mono px-4 py-2.5" />
                    </div>

                    <div>
                        <label for="purge_days" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_purge_days') }} *</label>
                        <input id="purge_days" name="purge_days" type="number" required min="1" max="365" value="{{ old('purge_days', $doctor->purge_days) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base font-mono px-4 py-2.5" />
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __('admin_settings_purge_days_help') }}</p>
                    </div>
                </div>
            </section>

            <!-- 3. Media (Public Portrait & Private Signature PNG) -->
            <section class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 space-y-6 shadow-xs">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-4 flex items-center gap-3">
                    <svg class="h-5 w-5 text-clinical-blue dark:text-sky-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="2" />
                        <circle cx="9" cy="9" r="2" />
                        <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21" />
                    </svg>
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('admin_settings_section_media') }}</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-3">
                        <label for="photo" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">{{ __('admin_settings_photo_label') }}</label>
                        @if ($doctor->photoUrl())
                            <img src="{{ $doctor->photoUrl() }}" alt="{{ $doctor->full_name }}" class="h-28 w-24 rounded-2xl object-cover object-top border border-slate-200 dark:border-slate-700" />
                        @endif
                        <input id="photo" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-slate-700 dark:text-slate-300 file:me-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-clinical-blue file:text-white hover:file:bg-clinical-primary cursor-pointer" />
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('admin_settings_photo_help') }}</p>
                    </div>

                    <div class="space-y-3">
                        <label for="signature" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">{{ __('admin_settings_signature_label') }}</label>
                        <div class="flex items-center gap-2 text-sm {{ $hasSignature ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-500 dark:text-slate-400' }}">
                            @if ($hasSignature)
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z" />
                                    <path d="m9 12 2 2 4-4" />
                                </svg>
                                <span class="font-medium">{{ __('admin_settings_signature_configured') }}</span>
                            @else
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z" />
                                </svg>
                                <span>{{ __('admin_settings_signature_missing') }}</span>
                            @endif
                        </div>
                        <input id="signature" name="signature" type="file" accept="image/png" class="block w-full text-sm text-slate-700 dark:text-slate-300 file:me-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-clinical-blue file:text-white hover:file:bg-clinical-primary cursor-pointer" />
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('admin_settings_signature_help') }}</p>
                    </div>
                </div>
            </section>

            <!-- 4. Direct Payment Gateways (Encrypted at Rest, Zero Commission) -->
            <section class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 space-y-6 shadow-xs">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-4 flex items-center gap-3">
                    <svg class="h-5 w-5 text-clinical-blue dark:text-sky-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                    <div>
                        <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('admin_settings_section_payments') }}</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('admin_settings_payments_help') }}</p>
                    </div>
                </div>

                <!-- Chargily Non-Secret Options -->
                <div class="space-y-4">
                    <h3 class="text-base font-bold text-slate-800 dark:text-slate-200">{{ $secretGroups['chargily']['title'] }}</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="chargily_mode" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_gateway_mode') }}</label>
                            <select id="chargily_mode" name="chargily_mode" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5">
                                <option value="">—</option>
                                <option value="test" @selected(old('chargily_mode', $doctor->chargily_mode) === 'test')>test</option>
                                <option value="live" @selected(old('chargily_mode', $doctor->chargily_mode) === 'live')>live</option>
                            </select>
                        </div>
                        <div>
                            <label for="chargily_base_url" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_gateway_base_url') }}</label>
                            <input id="chargily_base_url" name="chargily_base_url" type="url" value="{{ old('chargily_base_url', $doctor->chargily_base_url) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-sm font-mono px-4 py-2.5" />
                        </div>
                        @foreach ($secretGroups['chargily']['fields'] as $field => $label)
                            <div>
                                <label for="{{ $field }}" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ $label }}</label>
                                <input id="{{ $field }}" name="{{ $field }}" type="password" value="" autocomplete="new-password" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-sm font-mono px-4 py-2.5" />
                                @if ($configuredSecrets[$field] ?? false)
                                    <p class="mt-1 inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700 dark:text-emerald-300">
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M20 6 9 17l-5-5" />
                                        </svg>
                                        <span>{{ __('admin_settings_secret_configured') }}</span>
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Stripe Secrets -->
                <div class="space-y-4 border-t border-slate-100 dark:border-slate-800 pt-5">
                    <h3 class="text-base font-bold text-slate-800 dark:text-slate-200">{{ $secretGroups['stripe']['title'] }}</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ($secretGroups['stripe']['fields'] as $field => $label)
                            <div class="{{ $loop->last ? 'md:col-span-2' : '' }}">
                                <label for="{{ $field }}" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ $label }}</label>
                                <input id="{{ $field }}" name="{{ $field }}" type="password" value="" autocomplete="new-password" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-sm font-mono px-4 py-2.5" />
                                @if ($configuredSecrets[$field] ?? false)
                                    <p class="mt-1 inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700 dark:text-emerald-300">
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M20 6 9 17l-5-5" />
                                        </svg>
                                        <span>{{ __('admin_settings_secret_configured') }}</span>
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- PayPal Options & Secrets -->
                <div class="space-y-4 border-t border-slate-100 dark:border-slate-800 pt-5">
                    <h3 class="text-base font-bold text-slate-800 dark:text-slate-200">{{ $secretGroups['paypal']['title'] }}</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="paypal_mode" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_gateway_mode') }}</label>
                            <select id="paypal_mode" name="paypal_mode" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5">
                                <option value="">—</option>
                                <option value="sandbox" @selected(old('paypal_mode', $doctor->paypal_mode) === 'sandbox')>sandbox</option>
                                <option value="live" @selected(old('paypal_mode', $doctor->paypal_mode) === 'live')>live</option>
                            </select>
                        </div>
                        <div>
                            <label for="paypal_base_url" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('admin_settings_gateway_base_url') }}</label>
                            <input id="paypal_base_url" name="paypal_base_url" type="url" value="{{ old('paypal_base_url', $doctor->paypal_base_url) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-sm font-mono px-4 py-2.5" />
                        </div>
                        @foreach ($secretGroups['paypal']['fields'] as $field => $label)
                            <div class="{{ $loop->last ? 'md:col-span-2' : '' }}">
                                <label for="{{ $field }}" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ $label }}</label>
                                <input id="{{ $field }}" name="{{ $field }}" type="password" value="" autocomplete="new-password" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-sm font-mono px-4 py-2.5" />
                                @if ($configuredSecrets[$field] ?? false)
                                    <p class="mt-1 inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700 dark:text-emerald-300">
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M20 6 9 17l-5-5" />
                                        </svg>
                                        <span>{{ __('admin_settings_secret_configured') }}</span>
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center justify-center gap-2 px-7 py-3 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-base shadow-sm cursor-pointer">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z" />
                        <path d="M17 21v-8H7v8M7 3v5h8" />
                    </svg>
                    <span>{{ __('admin_settings_save_btn') }}</span>
                </button>
            </div>
        </form>
    </div>
</section>
@endsection
