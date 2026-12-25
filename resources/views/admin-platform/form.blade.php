@php
    $isEdit = $doctor !== null;
    $title = $isEdit ? "Edit Doctor — {$doctor->full_name}" : 'Add New Doctor Tenant';
    $action = $isEdit
        ? route('platform.admin.doctors.update', $doctor)
        : route('platform.admin.doctors.store');
    $selectedLocales = old('locales_allowed', $doctor?->locales_allowed ?? ['fr', 'ar', 'en']);
    $specialtiesStr = old('specialties_input', $doctor ? implode(', ', $doctor->specialtiesList()) : '');
    $topicsStr = old('intake_topics_input', ($doctor && is_array($doctor->intake_topics)) ? implode("\n", $doctor->intake_topics) : '');
@endphp
<!doctype html>
<html lang="{{ $locale ?? 'fr' }}" dir="{{ ($locale ?? 'fr') === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
    <title>{{ $title }} — Platform Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 dark:bg-navy-950 dark:text-slate-100 antialiased">

    <header class="border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-navy-900">
        <div class="max-w-5xl mx-auto px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('platform.admin.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>Back to Platform Admin</span>
            </a>
            <span class="text-xs font-mono text-slate-500">Zero commission · Fixed SaaS model</span>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-6 py-8 space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold">{{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                Every provisioned doctor automatically inherits the full second-opinion triage workflow, split-screen imaging workspace, signing/QR PDF verification, configurable pricing/SLA, and Law 18-07 privacy controls.
            </p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-300 bg-red-50 dark:bg-red-950/40 dark:border-red-800 p-4 text-sm text-red-800 dark:text-red-300">
                <ul class="list-disc ps-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <!-- 1. Identity & Multi-Specialty -->
            <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-navy-900 p-6 space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">1. Identity, Specialties & License</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    @if (! $isEdit)
                        <div>
                            <label for="slug" class="block font-semibold mb-1">Subdomain Slug *</label>
                            <input id="slug" name="slug" type="text" required value="{{ old('slug') }}" placeholder="khelifi" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm font-mono" />
                            <p class="text-xs text-slate-500 mt-1">Lowercase letters, numbers, dashes (e.g. khelifi.{{ config('tenancy.base_domain') }}).</p>
                        </div>
                    @endif
                    <div>
                        <label for="order_number" class="block font-semibold mb-1">Order Number (N° d'Ordre) *</label>
                        <input id="order_number" name="order_number" type="text" required value="{{ old('order_number', $doctor?->order_number) }}" placeholder="112/2021-DZ" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm font-mono" />
                    </div>
                    <div>
                        <label for="full_name" class="block font-semibold mb-1">Full Name (FR/EN) *</label>
                        <input id="full_name" name="full_name" type="text" required value="{{ old('full_name', $doctor?->full_name) }}" placeholder="Dr. Nadia Khelifi" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                    </div>
                    <div>
                        <label for="full_name_ar" class="block font-semibold mb-1">Full Name (Arabic)</label>
                        <input id="full_name_ar" name="full_name_ar" type="text" dir="rtl" value="{{ old('full_name_ar', $doctor?->full_name_ar) }}" placeholder="د. نادية خليفي" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                    </div>
                    <div>
                        <label for="specialty" class="block font-semibold mb-1">Primary Specialty Label (FR/EN) *</label>
                        <input id="specialty" name="specialty" type="text" required value="{{ old('specialty', $doctor?->specialty) }}" placeholder="Cardiologie & Médecine Interne" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                    </div>
                    <div>
                        <label for="specialty_ar" class="block font-semibold mb-1">Primary Specialty Label (Arabic)</label>
                        <input id="specialty_ar" name="specialty_ar" type="text" dir="rtl" value="{{ old('specialty_ar', $doctor?->specialty_ar) }}" placeholder="أمراض القلب والطب الباطني" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="specialties_input" class="block font-semibold mb-1">Covered Specialties (one or multiple, comma-separated)</label>
                        <input id="specialties_input" name="specialties_input" type="text" value="{{ $specialtiesStr }}" placeholder="Cardiology, InternalMedicine, Hypertension" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                        <p class="text-xs text-slate-500 mt-1">Used for Schema.org <code>medicalSpecialty</code>, badges, and starter CMS sections.</p>
                    </div>
                    <div class="md:col-span-2">
                        <label for="intake_topics_input" class="block font-semibold mb-1">Custom Patient Intake Topics / Regions (optional, one per line)</label>
                        <textarea id="intake_topics_input" name="intake_topics_input" rows="3" placeholder="Arrhythmia&#10;Coronary Artery Disease&#10;Heart Failure" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm">{{ $topicsStr }}</textarea>
                        <p class="text-xs text-slate-500 mt-1">Leave blank to use default orthopedic regions (Knee, Hip, Spine, Shoulder, etc.).</p>
                    </div>
                </div>
            </section>

            <!-- 2. Clinic, Branding, SLA & Privacy -->
            <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-navy-900 p-6 space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">2. Clinic, Branding, SLA & Retention</h2>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div class="md:col-span-2">
                        <label for="clinic_name" class="block font-semibold mb-1">Clinic Name *</label>
                        <input id="clinic_name" name="clinic_name" type="text" required value="{{ old('clinic_name', $doctor?->clinic_name) }}" placeholder="Cabinet Dr. Khelifi" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                    </div>
                    <div>
                        <label for="brand_color" class="block font-semibold mb-1">Brand Color (Hex)</label>
                        <input id="brand_color" name="brand_color" type="text" value="{{ old('brand_color', $doctor?->brand_color ?? '#003366') }}" placeholder="#0D9488" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm font-mono" />
                    </div>
                    <div>
                        <label for="clinic_city" class="block font-semibold mb-1">City *</label>
                        <input id="clinic_city" name="clinic_city" type="text" required value="{{ old('clinic_city', $doctor?->clinic_city) }}" placeholder="Oran" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                    </div>
                    <div>
                        <label for="clinic_country" class="block font-semibold mb-1">Country Code *</label>
                        <input id="clinic_country" name="clinic_country" type="text" required value="{{ old('clinic_country', $doctor?->clinic_country ?? 'DZ') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm font-mono" />
                    </div>
                    <div>
                        <label for="default_sla_hours" class="block font-semibold mb-1">Default SLA (hours) *</label>
                        <input id="default_sla_hours" name="default_sla_hours" type="number" min="12" max="720" required value="{{ old('default_sla_hours', $doctor?->default_sla_hours ?? 72) }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm font-mono" />
                    </div>
                    <div>
                        <label for="purge_days" class="block font-semibold mb-1">Auto-Purge Retention (days) *</label>
                        <input id="purge_days" name="purge_days" type="number" min="1" max="365" required value="{{ old('purge_days', $doctor?->purge_days ?? 7) }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm font-mono" />
                    </div>
                    <div>
                        <label for="email" class="block font-semibold mb-1">Public Contact Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $doctor?->email) }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                    </div>
                    <div>
                        <label for="phone" class="block font-semibold mb-1">Phone</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone', $doctor?->phone) }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="whatsapp_url" class="block font-semibold mb-1">WhatsApp URL</label>
                        <input id="whatsapp_url" name="whatsapp_url" type="url" value="{{ old('whatsapp_url', $doctor?->whatsapp_url) }}" placeholder="https://wa.me/213555000000" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                    </div>
                    <div>
                        <span class="block font-semibold mb-1.5">Allowed Locales *</span>
                        <div class="flex items-center gap-4 pt-1">
                            @foreach (['fr' => 'FR', 'ar' => 'AR', 'en' => 'EN'] as $code => $label)
                                <label class="inline-flex items-center gap-1.5 text-sm">
                                    <input type="checkbox" name="locales_allowed[]" value="{{ $code }}" @checked(in_array($code, (array) $selectedLocales, true)) class="rounded border-slate-300" />
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label for="photo" class="block font-semibold mb-1">Portrait Photo (public)</label>
                        <input id="photo" name="photo" type="file" accept="image/*" class="w-full text-xs" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="signature" class="block font-semibold mb-1">Signature / Stamp PNG (stored privately — never public)</label>
                        <input id="signature" name="signature" type="file" accept="image/png" class="w-full text-xs" />
                        @if ($doctor?->signature_path)
                            <p class="text-xs text-slate-500 mt-1 font-mono">Current private file: {{ $doctor->signature_path }}</p>
                        @endif
                    </div>
                </div>
            </section>

            @if (! $isEdit)
                <!-- 3. Initial Staff Accounts & Starter Plan Pricing -->
                <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-navy-900 p-6 space-y-4">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">3. Login Accounts & Starter Consultation Fees (100% Doctor)</h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div>
                            <label for="doctor_account_email" class="block font-semibold mb-1">Doctor Login Email *</label>
                            <input id="doctor_account_email" name="doctor_account_email" type="email" required value="{{ old('doctor_account_email') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                        </div>
                        <div>
                            <label for="doctor_account_password" class="block font-semibold mb-1">Doctor Temporary Password *</label>
                            <input id="doctor_account_password" name="doctor_account_password" type="password" required minlength="8" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                        </div>
                        <div>
                            <label for="assistant_account_name" class="block font-semibold mb-1">Assistant Name (optional)</label>
                            <input id="assistant_account_name" name="assistant_account_name" type="text" value="{{ old('assistant_account_name') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                        </div>
                        <div>
                            <label for="assistant_account_email" class="block font-semibold mb-1">Assistant Login Email (optional)</label>
                            <input id="assistant_account_email" name="assistant_account_email" type="email" value="{{ old('assistant_account_email') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                        </div>
                        <div class="md:col-span-2">
                            <label for="assistant_account_password" class="block font-semibold mb-1">Assistant Temporary Password (if email set)</label>
                            <input id="assistant_account_password" name="assistant_account_password" type="password" minlength="8" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm pt-2 border-t border-slate-100 dark:border-slate-800">
                        <div>
                            <label for="starter_price_dzd" class="block font-semibold mb-1">Starter Written Fee (DZD)</label>
                            <input id="starter_price_dzd" name="starter_price_dzd" type="number" min="100" value="{{ old('starter_price_dzd', 5000) }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm font-mono" />
                        </div>
                        <div>
                            <label for="starter_price_eur" class="block font-semibold mb-1">Starter Written Fee (EUR)</label>
                            <input id="starter_price_eur" name="starter_price_eur" type="number" min="1" value="{{ old('starter_price_eur', 75) }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm font-mono" />
                        </div>
                        <div>
                            <label for="starter_price_usd" class="block font-semibold mb-1">Starter Written Fee (USD)</label>
                            <input id="starter_price_usd" name="starter_price_usd" type="number" min="1" value="{{ old('starter_price_usd', 79) }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm font-mono" />
                        </div>
                    </div>
                </section>

                <!-- 4. Initial SaaS Subscription -->
                <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-navy-900 p-6 space-y-4">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">4. Initial Fixed SaaS Subscription (Zero Commission)</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                        <div>
                            <label for="subscription_status" class="block font-semibold mb-1">Status *</label>
                            <select id="subscription_status" name="subscription_status" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm">
                                @foreach ($statuses as $st)
                                    <option value="{{ $st }}" @selected(old('subscription_status', 'active') === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="subscription_ends_at" class="block font-semibold mb-1">Ends At (blank = unlimited)</label>
                            <input id="subscription_ends_at" name="subscription_ends_at" type="date" value="{{ old('subscription_ends_at') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                        </div>
                        <div>
                            <label for="saas_plan_name" class="block font-semibold mb-1">SaaS Plan Name (optional)</label>
                            <input id="saas_plan_name" name="saas_plan_name" type="text" value="{{ old('saas_plan_name', 'pro') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                        </div>
                        <div>
                            <label for="saas_billing_cycle" class="block font-semibold mb-1">Cycle</label>
                            <select id="saas_billing_cycle" name="saas_billing_cycle" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm">
                                @foreach ($billingCycles as $cycle)
                                    <option value="{{ $cycle }}" @selected(old('saas_billing_cycle', 'monthly') === $cycle)>{{ $cycle }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="saas_amount" class="block font-semibold mb-1">Fixed Amount</label>
                            <input id="saas_amount" name="saas_amount" type="number" min="0" value="{{ old('saas_amount') }}" placeholder="15000" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm font-mono" />
                        </div>
                        <div>
                            <label for="saas_currency" class="block font-semibold mb-1">Currency</label>
                            <input id="saas_currency" name="saas_currency" type="text" value="{{ old('saas_currency', 'DZD') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm font-mono" />
                        </div>
                    </div>
                </section>
            @endif

            <!-- Payment Credentials (Encrypted at rest, optional, 100% direct to doctor) -->
            <details class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-navy-900 p-6">
                <summary class="text-sm font-bold uppercase tracking-wider text-slate-500 cursor-pointer">
                    Optional: Encrypted Direct Payment Keys (leave blank {{ $isEdit ? 'to keep existing' : 'to configure later' }})
                </summary>
                <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label for="chargily_mode" class="block font-semibold mb-1">Chargily Mode</label>
                        <select id="chargily_mode" name="chargily_mode" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-xs">
                            <option value="">Default</option>
                            <option value="test" @selected(old('chargily_mode', $doctor?->chargily_mode) === 'test')>test</option>
                            <option value="live" @selected(old('chargily_mode', $doctor?->chargily_mode) === 'live')>live</option>
                        </select>
                    </div>
                    <div>
                        <label for="chargily_base_url" class="block font-semibold mb-1">Chargily Base URL</label>
                        <input id="chargily_base_url" name="chargily_base_url" type="url" value="{{ old('chargily_base_url', $doctor?->chargily_base_url) }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-xs font-mono" />
                    </div>
                    <div>
                        <label for="chargily_public_key" class="block font-semibold mb-1">Chargily Public Key {{ $doctor?->chargily_public_key ? '(configured)' : '' }}</label>
                        <input id="chargily_public_key" name="chargily_public_key" type="password" autocomplete="off" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-xs font-mono" />
                    </div>
                    <div>
                        <label for="chargily_secret_key" class="block font-semibold mb-1">Chargily Secret Key {{ $doctor?->chargily_secret_key ? '(configured)' : '' }}</label>
                        <input id="chargily_secret_key" name="chargily_secret_key" type="password" autocomplete="off" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-xs font-mono" />
                    </div>
                    <div>
                        <label for="stripe_key" class="block font-semibold mb-1">Stripe Publishable Key {{ $doctor?->stripe_key ? '(configured)' : '' }}</label>
                        <input id="stripe_key" name="stripe_key" type="password" autocomplete="off" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-xs font-mono" />
                    </div>
                    <div>
                        <label for="stripe_secret" class="block font-semibold mb-1">Stripe Secret Key {{ $doctor?->stripe_secret ? '(configured)' : '' }}</label>
                        <input id="stripe_secret" name="stripe_secret" type="password" autocomplete="off" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-xs font-mono" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="stripe_webhook_secret" class="block font-semibold mb-1">Stripe Webhook Secret {{ $doctor?->stripe_webhook_secret ? '(configured)' : '' }}</label>
                        <input id="stripe_webhook_secret" name="stripe_webhook_secret" type="password" autocomplete="off" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-xs font-mono" />
                    </div>
                    <div>
                        <label for="paypal_mode" class="block font-semibold mb-1">PayPal Mode</label>
                        <select id="paypal_mode" name="paypal_mode" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-xs">
                            <option value="">Default</option>
                            <option value="sandbox" @selected(old('paypal_mode', $doctor?->paypal_mode) === 'sandbox')>sandbox</option>
                            <option value="live" @selected(old('paypal_mode', $doctor?->paypal_mode) === 'live')>live</option>
                        </select>
                    </div>
                    <div>
                        <label for="paypal_base_url" class="block font-semibold mb-1">PayPal Base URL</label>
                        <input id="paypal_base_url" name="paypal_base_url" type="url" value="{{ old('paypal_base_url', $doctor?->paypal_base_url) }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-xs font-mono" />
                    </div>
                    <div>
                        <label for="paypal_client_id" class="block font-semibold mb-1">PayPal Client ID {{ $doctor?->paypal_client_id ? '(configured)' : '' }}</label>
                        <input id="paypal_client_id" name="paypal_client_id" type="password" autocomplete="off" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-xs font-mono" />
                    </div>
                    <div>
                        <label for="paypal_secret" class="block font-semibold mb-1">PayPal Secret {{ $doctor?->paypal_secret ? '(configured)' : '' }}</label>
                        <input id="paypal_secret" name="paypal_secret" type="password" autocomplete="off" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-xs font-mono" />
                    </div>
                    <div class="md:col-span-2">
                        <label for="paypal_webhook_id" class="block font-semibold mb-1">PayPal Webhook ID {{ $doctor?->paypal_webhook_id ? '(configured)' : '' }}</label>
                        <input id="paypal_webhook_id" name="paypal_webhook_id" type="password" autocomplete="off" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-xs font-mono" />
                    </div>
                </div>
            </details>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('platform.admin.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-navy-950 text-sm font-bold cursor-pointer">
                    {{ $isEdit ? 'Save Changes' : 'Create Doctor Tenant' }}
                </button>
            </div>
        </form>
    </main>

</body>
</html>
