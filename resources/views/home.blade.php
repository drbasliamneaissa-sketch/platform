@extends('layouts.app')

@section('content')
    @php
        $openFileRoute = "open-file.{$locale}";
    @endphp

    <!-- HERO SECTION -->
    <section class="relative overflow-hidden bg-gradient-to-b from-slate-50 to-white dark:from-navy-950 dark:to-navy-900 border-b border-slate-200/80 dark:border-slate-800">
        <div class="max-w-7xl mx-auto px-6 py-16 lg:py-24">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                <div class="lg:col-span-6 space-y-7">
                    <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-full bg-sky-50 dark:bg-sky-950/60 border border-sky-200 dark:border-sky-800 text-clinical-primary dark:text-sky-300 text-sm sm:text-base font-semibold">
                        <span class="w-2.5 h-2.5 rounded-full bg-clinical-teal animate-pulse" aria-hidden="true"></span>
                        <span>{{ $heroContent['badge'] ?? __('hero_badge') }}</span>
                    </div>

                    <h1 class="text-3xl sm:text-5xl lg:text-[3.25rem] font-extrabold text-slate-900 dark:text-white leading-[1.18] tracking-tight">
                        {{ $heroContent['title'] ?? __('hero_h1') }}
                    </h1>

                    <p class="text-lg md:text-xl text-slate-600 dark:text-slate-300 leading-relaxed max-w-2xl">
                        {{ $heroContent['subtitle'] ?? __('hero_subtitle') }}
                    </p>

                    <!-- Verified Medical Credentials -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <div class="p-4 rounded-2xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 shadow-xs">
                            <p class="text-base font-bold text-slate-900 dark:text-white">{{ $doctorProfile['cred_md_title'] ?? __('cred_md_title') }}</p>
                            <p class="text-base text-slate-600 dark:text-slate-400 mt-1">{{ $doctorProfile['cred_md_detail'] ?? __('cred_md_detail') }}</p>
                        </div>
                        <div class="p-4 rounded-2xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 shadow-xs">
                            <p class="text-base font-bold text-slate-900 dark:text-white">{{ $doctorProfile['cred_dems_title'] ?? __('cred_dems_title') }}</p>
                            <p class="text-base text-slate-600 dark:text-slate-400 mt-1">{{ $doctorProfile['cred_dems_detail'] ?? __('cred_dems_detail') }}</p>
                        </div>
                    </div>

                    <!-- Public Consultation Fee Transparency & Triage-Gated Payment Notice -->
                    @if ($consultationPlans->isNotEmpty())
                        <div class="p-5 rounded-2xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                                    <svg class="w-4 h-4 text-slate-600 dark:text-slate-300 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                    </svg>
                                    <span>{{ __('fee_box_title') }}</span>
                                </span>
                                <span class="text-base font-extrabold text-slate-900 dark:text-white" dir="ltr">
                                    {{ number_format($consultationPlans->first()->price_dzd) }} DZD · {{ $consultationPlans->first()->formattedEur() }} / {{ $consultationPlans->first()->formattedUsd() }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-sm">
                                @foreach ($consultationPlans as $plan)
                                    <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-navy-950 border border-slate-200/80 dark:border-slate-800">
                                        <p class="font-semibold text-slate-800 dark:text-slate-200 leading-snug">{{ $plan->localizedName($locale) }}</p>
                                        <div class="mt-1 flex items-center justify-between gap-2">
                                            <p class="font-bold text-slate-900 dark:text-white" dir="ltr">{{ number_format($plan->price_dzd) }} DZD</p>
                                            @if ($plan->formattedSla())
                                                <span class="text-[11px] font-mono font-semibold px-1.5 py-0.5 rounded bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-300" dir="ltr">{{ $plan->formattedSla() }}</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="flex items-start gap-2.5 pt-2 border-t border-slate-100 dark:border-slate-800 text-sm sm:text-base text-slate-700 dark:text-slate-300">
                                <svg class="w-5 h-5 text-slate-600 dark:text-slate-300 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                                <span>{{ __('fee_box_notice') }}</span>
                            </div>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        @auth
                            <a href="{{ Auth::user()->portalRoute() }}" class="inline-flex items-center justify-center px-7 py-4 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors shadow-sm">
                                {{ __('nav_portal') }}
                            </a>
                        @else
                            <a href="#open-file" class="inline-flex items-center justify-center px-7 py-4 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors shadow-sm">
                                {{ $heroContent['cta_primary'] ?? __('hero_cta_primary') }}
                            </a>
                        @endauth
                        <a href="#process" class="inline-flex items-center justify-center px-6 py-4 rounded-xl border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-navy-800 font-semibold text-lg transition-colors">
                            {{ $heroContent['cta_secondary'] ?? __('hero_cta_secondary') }}
                        </a>
                    </div>
                </div>

                <!-- Doctor Profile Card (Full-Bleed Portrait Layout, RTL & LTR Safe) -->
                <div class="lg:col-span-6">
                    <div class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="grid grid-cols-1 md:grid-cols-12 items-stretch">
                            <!-- Full-Bleed Portrait Column -->
                            <div class="md:col-span-5 h-80 sm:h-96 md:h-full min-h-[340px] md:min-h-[420px]">
                                @php
                                    $heroPhotoUrl = ($doctor ?? currentDoctor())?->photoUrl();
                                    $heroDoctorName = $doctorProfile['name'] ?? __('brand_name');
                                @endphp
                                @if ($heroPhotoUrl)
                                    <img
                                        src="{{ $heroPhotoUrl }}"
                                        alt="{{ $heroDoctorName }}"
                                        width="500"
                                        height="625"
                                        loading="eager"
                                        class="w-full h-full object-cover object-top"
                                    />
                                @else
                                    <div class="w-full h-full flex items-center justify-center bg-clinical-blue text-white text-6xl font-extrabold">
                                        {{ ($doctor ?? currentDoctor())?->monogram($locale) ?? 'MD' }}
                                    </div>
                                @endif
                            </div>

                            <!-- Content Column -->
                            <div class="md:col-span-7 p-6 md:p-10 flex flex-col justify-center text-start">
                                <div class="text-center md:text-start">
                                    <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white leading-tight">
                                        {{ $doctorProfile['name'] ?? __('brand_name') }}
                                    </h2>
                                    <p class="text-base sm:text-lg font-medium text-clinical-primary dark:text-sky-400 mt-1.5">
                                        {{ $doctorProfile['subtitle'] ?? __('brand_subtitle') }}
                                    </p>
                                </div>

                                <div class="my-5 border-t border-slate-100 dark:border-slate-800" aria-hidden="true"></div>

                                <ul class="space-y-3.5 text-base sm:text-lg text-slate-700 dark:text-slate-300 text-start">
                                    @foreach ($heroContent['pillars'] ?? [] as $pillar)
                                        <li class="flex items-start gap-3">
                                            <svg class="w-6 h-6 text-clinical-teal shrink-0 mt-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            <span>{{ $pillar }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CLINICAL SPECIALTIES -->
    <section id="specialties" class="py-20 bg-white dark:bg-navy-900 border-b border-slate-200/80 dark:border-slate-800">
        <div class="max-w-7xl mx-auto px-6">
            <div class="max-w-3xl">
                <span class="text-sm font-bold uppercase tracking-wider text-clinical-primary dark:text-sky-400">{{ $specialtiesContent['eyebrow'] ?? __('spec_eyebrow') }}</span>
                <h2 class="mt-2 text-3xl sm:text-4xl font-bold text-slate-900 dark:text-white">{{ $specialtiesContent['heading'] ?? __('spec_heading') }}</h2>
                <p class="mt-4 text-lg md:text-xl text-slate-600 dark:text-slate-300 leading-relaxed">{{ $specialtiesContent['subheading'] ?? __('spec_subheading') }}</p>
            </div>

            <div class="mt-12 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach ($specialtiesContent['items'] ?? [] as $idx => $spec)
                    <article class="rounded-2xl p-7 bg-slate-50 dark:bg-navy-950 border border-slate-200 dark:border-slate-800">
                        <span class="inline-flex w-10 h-10 rounded-xl bg-sky-100 dark:bg-sky-950 text-clinical-primary dark:text-sky-400 items-center justify-center font-bold text-lg">0{{ $idx + 1 }}</span>
                        <h3 class="mt-5 text-xl font-bold text-slate-900 dark:text-white">{{ $spec['title'] ?? '' }}</h3>
                        <p class="mt-3 text-base sm:text-lg text-slate-600 dark:text-slate-300 leading-relaxed">{{ $spec['description'] ?? '' }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 3-STEP REMOTE WORKFLOW -->
    <section id="process" class="py-20 bg-slate-50 dark:bg-navy-950 border-b border-slate-200/80 dark:border-slate-800">
        <div class="max-w-7xl mx-auto px-6">
            <div class="max-w-3xl mx-auto text-center">
                <span class="text-sm font-bold uppercase tracking-wider text-clinical-primary dark:text-sky-400">{{ $clinicalStepsContent['eyebrow'] ?? __('proc_eyebrow') }}</span>
                <h2 class="mt-2 text-3xl sm:text-4xl font-bold text-slate-900 dark:text-white">{{ $clinicalStepsContent['heading'] ?? __('proc_heading') }}</h2>
                <p class="mt-4 text-lg md:text-xl text-slate-600 dark:text-slate-300">{{ $clinicalStepsContent['subheading'] ?? __('proc_subheading') }}</p>
            </div>

            <div class="mt-14 grid grid-cols-1 md:grid-cols-3 gap-8">
                @foreach ($clinicalStepsContent['items'] ?? [] as $step)
                    <div class="rounded-2xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-8 shadow-xs">
                        <span class="text-sm font-bold px-3.5 py-1.5 rounded-full bg-sky-50 dark:bg-sky-950 text-clinical-primary dark:text-sky-300">{{ $step['badge'] ?? '' }}</span>
                        <h3 class="mt-5 text-2xl font-bold text-slate-900 dark:text-white">{{ $step['title'] ?? '' }}</h3>
                        <p class="mt-3 text-base sm:text-lg text-slate-600 dark:text-slate-300 leading-relaxed">{{ $step['description'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- LATEST PUBLISHED PATIENT GUIDES (WHEN AVAILABLE) -->
    @if ($latestPosts->isNotEmpty())
        <section id="articles" class="py-20 bg-white dark:bg-navy-900 border-b border-slate-200/80 dark:border-slate-800">
            <div class="max-w-7xl mx-auto px-6 space-y-10">
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div>
                        <span class="text-sm font-bold uppercase tracking-wider text-clinical-primary dark:text-sky-400">{{ __('articles_eyebrow') }}</span>
                        <h2 class="mt-2 text-3xl sm:text-4xl font-bold text-slate-900 dark:text-white">{{ __('articles_title') }}</h2>
                    </div>
                    <a href="{{ route('articles.index.' . $locale) }}" class="text-base font-bold text-clinical-primary dark:text-sky-400 hover:underline whitespace-nowrap">
                        {{ __('articles_all_categories') }} &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach ($latestPosts as $post)
                        <article class="rounded-2xl bg-slate-50 dark:bg-navy-950 border border-slate-200 dark:border-slate-800 p-7 flex flex-col justify-between space-y-4">
                            <div class="space-y-3">
                                <span class="text-xs font-bold uppercase tracking-wider text-clinical-teal">{{ __('category_' . $post->category) }}</span>
                                <h3 class="text-xl font-bold text-slate-900 dark:text-white leading-snug">
                                    <a href="{{ route('articles.show.' . $locale, ['slug' => $post->localizedSlug($locale)]) }}" class="hover:text-clinical-primary dark:hover:text-sky-400">
                                        {{ $post->localizedTitle($locale) }}
                                    </a>
                                </h3>
                                <p class="text-base text-slate-600 dark:text-slate-300 leading-relaxed">{{ $post->localizedExcerpt($locale) }}</p>
                            </div>
                            <a href="{{ route('articles.show.' . $locale, ['slug' => $post->localizedSlug($locale)]) }}" class="text-base font-bold text-clinical-primary dark:text-sky-400 hover:underline">
                                {{ __('articles_read_more') }} &rarr;
                            </a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- ACCOUNT-FIRST PATIENT FILE OPENING SECTION -->
    <section id="open-file" class="py-20 bg-white dark:bg-navy-900 border-b border-slate-200/80 dark:border-slate-800">
        <div class="max-w-4xl mx-auto px-6">
            <div class="text-center max-w-2xl mx-auto">
                <span class="text-sm font-bold uppercase tracking-wider text-clinical-primary dark:text-sky-400">{{ __('open_file_eyebrow') }}</span>
                <h2 class="mt-2 text-3xl sm:text-4xl font-bold text-slate-900 dark:text-white">{{ __('open_file_heading') }}</h2>
                <p class="mt-4 text-lg md:text-xl text-slate-600 dark:text-slate-300">{{ __('open_file_subheading') }}</p>
            </div>

            @auth
                <div class="mt-10 rounded-3xl bg-slate-50 dark:bg-navy-950 border border-slate-200 dark:border-slate-800 p-8 sm:p-10 text-center space-y-5 shadow-sm">
                    <p class="text-lg md:text-xl text-slate-700 dark:text-slate-200 font-medium">
                        {{ __('onboarding_file_opened_notice') }}
                    </p>
                    <a href="{{ Auth::user()->portalRoute() }}" class="inline-flex items-center justify-center px-8 py-4 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors shadow-sm">
                        {{ __('nav_portal') }}
                    </a>
                </div>
            @else
                <form method="POST" action="{{ route($openFileRoute) }}" class="mt-12 rounded-3xl bg-slate-50 dark:bg-navy-950 border border-slate-200 dark:border-slate-800 p-8 sm:p-10 space-y-6 shadow-sm">
                    @csrf

                    @if ($errors->any())
                        <div class="rounded-xl bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800 p-4 text-red-700 dark:text-red-300 text-base">
                            <ul class="list-disc ps-5 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="name" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">{{ __('open_file_name') }}</label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                required
                                value="{{ old('name') }}"
                                placeholder="{{ __('open_file_name_ph') }}"
                                class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-lg px-4 py-3 focus:border-clinical-sky focus:ring-clinical-sky"
                            />
                        </div>
                        <div>
                            <label for="email" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">{{ __('open_file_email') }}</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                required
                                value="{{ old('email') }}"
                                placeholder="patient@example.com"
                                dir="ltr"
                                class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-lg px-4 py-3 focus:border-clinical-sky focus:ring-clinical-sky"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="password" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">{{ __('open_file_password') }}</label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="new-password"
                                class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-lg px-4 py-3 focus:border-clinical-sky focus:ring-clinical-sky"
                            />
                        </div>
                        <div>
                            <label for="anatomical_region" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">{{ __('open_file_region') }}</label>
                            <select
                                id="anatomical_region"
                                name="anatomical_region"
                                required
                                class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-lg px-4 py-3 focus:border-clinical-sky focus:ring-clinical-sky"
                            >
                                @foreach ($anatomicalRegions as $region)
                                    @php
                                        $regionKey = 'region_'.\Illuminate\Support\Str::slug($region, '_');
                                        $regionLabel = \Illuminate\Support\Facades\Lang::has($regionKey) ? __($regionKey) : $region;
                                    @endphp
                                    <option value="{{ $region }}" @selected(old('anatomical_region') === $region)>
                                        {{ $regionLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="clinical_summary" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">{{ __('open_file_summary') }}</label>
                        <textarea
                            id="clinical_summary"
                            name="clinical_summary"
                            rows="4"
                            required
                            placeholder="{{ __('open_file_summary_ph') }}"
                            class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-lg px-4 py-3 focus:border-clinical-sky focus:ring-clinical-sky"
                        >{{ old('clinical_summary') }}</textarea>
                    </div>

                    <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400 leading-relaxed">
                        {{ __('open_file_consent_note') }}
                    </p>

                    <button type="submit" class="w-full py-4 px-6 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors shadow-sm cursor-pointer">
                        {{ __('open_file_submit') }}
                    </button>

                    <div class="flex flex-wrap items-center justify-between gap-4 pt-2 text-base">
                        <a href="{{ route('login') }}" class="font-semibold text-clinical-primary dark:text-sky-400 hover:underline">
                            {{ __('open_file_login_prompt') }}
                        </a>
                        @if ($whatsappUrl)
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-clinical-teal hover:underline">
                                {{ __('whatsapp_alt') }}
                            </a>
                        @endif
                    </div>
                </form>
            @endauth
        </div>
    </section>

    <!-- FAQ & MEDICAL DISCLAIMER -->
    <section id="faq" class="py-20 bg-slate-50 dark:bg-navy-950">
        <div class="max-w-4xl mx-auto px-6 space-y-10">
            <div>
                <span class="text-sm font-bold uppercase tracking-wider text-clinical-primary dark:text-sky-400">{{ $faqsContent['eyebrow'] ?? __('faq_eyebrow') }}</span>
                <h2 class="mt-2 text-3xl sm:text-4xl font-bold text-slate-900 dark:text-white">{{ $faqsContent['heading'] ?? __('faq_heading') }}</h2>
            </div>

            <div class="space-y-4">
                @foreach ($faqsContent['items'] ?? [] as $faqItem)
                    <details class="rounded-2xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-6">
                        <summary class="text-lg md:text-xl font-bold text-slate-900 dark:text-white cursor-pointer">{{ $faqItem['question'] ?? '' }}</summary>
                        <p class="mt-4 text-base sm:text-lg text-slate-600 dark:text-slate-300 leading-relaxed">{{ $faqItem['answer'] ?? '' }}</p>
                    </details>
                @endforeach
            </div>

            <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 p-6 sm:p-8">
                <h3 class="text-xl font-bold text-amber-900 dark:text-amber-300">{{ $emergencyContent['title'] ?? __('disclaimer_title') }}</h3>
                <p class="mt-3 text-base sm:text-lg text-amber-900/90 dark:text-amber-200/90 leading-relaxed">{{ $emergencyContent['body'] ?? __('disclaimer_body') }}</p>
            </div>
        </div>
    </section>
@endsection
