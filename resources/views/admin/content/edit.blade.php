@extends('layouts.app')

@section('content')
<section class="py-12 lg:py-16 bg-slate-50 dark:bg-navy-950 min-h-[75vh]">
    <div class="max-w-6xl mx-auto px-6 space-y-8">
        @include('partials.admin-nav')

        <div>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white">{{ __('admin_content_title') }}</h1>
            <p class="mt-1 text-lg text-slate-600 dark:text-slate-300">{{ __('admin_content_subtitle') }}</p>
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

        <form method="POST" action="{{ route('admin.content.update') }}" class="space-y-8">
            @csrf
            @method('PUT')

            <!-- 1. HERO SECTION -->
            <div x-data="{ tab: 'ar' }" class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 space-y-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('admin_section_hero') }}</h2>
                    <div class="inline-flex rounded-xl bg-slate-100 dark:bg-navy-950 p-1 text-sm font-bold">
                        @foreach (['ar' => 'العربية', 'fr' => 'Français', 'en' => 'English'] as $lang => $label)
                            <button type="button" @click="tab = '{{ $lang }}'" :class="tab === '{{ $lang }}' ? 'bg-clinical-blue text-white' : 'text-slate-600 dark:text-slate-300'" class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                @foreach (['ar', 'fr', 'en'] as $lang)
                    @php $hero = $sections['hero'][$lang] ?? []; @endphp
                    <div x-show="tab === '{{ $lang }}'" dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}" class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Badge ({{ strtoupper($lang) }})</label>
                            <input type="text" name="hero[{{ $lang }}][badge]" value="{{ old("hero.{$lang}.badge", $hero['badge'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Headline (H1 — {{ strtoupper($lang) }})</label>
                            <input type="text" name="hero[{{ $lang }}][title]" value="{{ old("hero.{$lang}.title", $hero['title'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Subtitle ({{ strtoupper($lang) }})</label>
                            <textarea name="hero[{{ $lang }}][subtitle]" rows="3" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5">{{ old("hero.{$lang}.subtitle", $hero['subtitle'] ?? '') }}</textarea>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Primary CTA ({{ strtoupper($lang) }})</label>
                                <input type="text" name="hero[{{ $lang }}][cta_primary]" value="{{ old("hero.{$lang}.cta_primary", $hero['cta_primary'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Secondary CTA ({{ strtoupper($lang) }})</label>
                                <input type="text" name="hero[{{ $lang }}][cta_secondary]" value="{{ old("hero.{$lang}.cta_secondary", $hero['cta_secondary'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            @foreach (range(0, 2) as $pIdx)
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Pillar {{ $pIdx + 1 }} ({{ strtoupper($lang) }})</label>
                                    <input type="text" name="hero[{{ $lang }}][pillars][{{ $pIdx }}]" value="{{ old("hero.{$lang}.pillars.{$pIdx}", $hero['pillars'][$pIdx] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- 2. DOCTOR PROFILE & CREDENTIALS -->
            <div x-data="{ tab: 'ar' }" class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 space-y-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('admin_section_doctor_profile') }}</h2>
                    <div class="inline-flex rounded-xl bg-slate-100 dark:bg-navy-950 p-1 text-sm font-bold">
                        @foreach (['ar' => 'العربية', 'fr' => 'Français', 'en' => 'English'] as $lang => $label)
                            <button type="button" @click="tab = '{{ $lang }}'" :class="tab === '{{ $lang }}' ? 'bg-clinical-blue text-white' : 'text-slate-600 dark:text-slate-300'" class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                @foreach (['ar', 'fr', 'en'] as $lang)
                    @php $doc = $sections['doctor_profile'][$lang] ?? []; @endphp
                    <div x-show="tab === '{{ $lang }}'" dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Display Name ({{ strtoupper($lang) }})</label>
                            <input type="text" name="doctor_profile[{{ $lang }}][name]" value="{{ old("doctor_profile.{$lang}.name", $doc['name'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Specialty Subtitle ({{ strtoupper($lang) }})</label>
                            <input type="text" name="doctor_profile[{{ $lang }}][subtitle]" value="{{ old("doctor_profile.{$lang}.subtitle", $doc['subtitle'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">MD Title ({{ strtoupper($lang) }})</label>
                            <input type="text" name="doctor_profile[{{ $lang }}][cred_md_title]" value="{{ old("doctor_profile.{$lang}.cred_md_title", $doc['cred_md_title'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">MD Institution ({{ strtoupper($lang) }})</label>
                            <input type="text" name="doctor_profile[{{ $lang }}][cred_md_detail]" value="{{ old("doctor_profile.{$lang}.cred_md_detail", $doc['cred_md_detail'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">DEMS Title ({{ strtoupper($lang) }})</label>
                            <input type="text" name="doctor_profile[{{ $lang }}][cred_dems_title]" value="{{ old("doctor_profile.{$lang}.cred_dems_title", $doc['cred_dems_title'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">DEMS Institution ({{ strtoupper($lang) }})</label>
                            <input type="text" name="doctor_profile[{{ $lang }}][cred_dems_detail]" value="{{ old("doctor_profile.{$lang}.cred_dems_detail", $doc['cred_dems_detail'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- 3. SPECIALTIES (01-04) -->
            <div x-data="{ tab: 'ar' }" class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 space-y-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('admin_section_specialties') }}</h2>
                    <div class="inline-flex rounded-xl bg-slate-100 dark:bg-navy-950 p-1 text-sm font-bold">
                        @foreach (['ar' => 'العربية', 'fr' => 'Français', 'en' => 'English'] as $lang => $label)
                            <button type="button" @click="tab = '{{ $lang }}'" :class="tab === '{{ $lang }}' ? 'bg-clinical-blue text-white' : 'text-slate-600 dark:text-slate-300'" class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                @foreach (['ar', 'fr', 'en'] as $lang)
                    @php $spec = $sections['specialties'][$lang] ?? []; @endphp
                    <div x-show="tab === '{{ $lang }}'" dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Eyebrow ({{ strtoupper($lang) }})</label>
                                <input type="text" name="specialties[{{ $lang }}][eyebrow]" value="{{ old("specialties.{$lang}.eyebrow", $spec['eyebrow'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Heading ({{ strtoupper($lang) }})</label>
                                <input type="text" name="specialties[{{ $lang }}][heading]" value="{{ old("specialties.{$lang}.heading", $spec['heading'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Subheading ({{ strtoupper($lang) }})</label>
                            <input type="text" name="specialties[{{ $lang }}][subheading]" value="{{ old("specialties.{$lang}.subheading", $spec['subheading'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach (range(0, 3) as $idx)
                                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-navy-950 border border-slate-200 dark:border-slate-800 space-y-2">
                                    <span class="text-xs font-bold text-clinical-primary dark:text-sky-400">0{{ $idx + 1 }}</span>
                                    <input type="text" name="specialties[{{ $lang }}][items][{{ $idx }}][title]" value="{{ old("specialties.{$lang}.items.{$idx}.title", $spec['items'][$idx]['title'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-base px-3 py-2" />
                                    <textarea name="specialties[{{ $lang }}][items][{{ $idx }}][description]" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-sm px-3 py-2">{{ old("specialties.{$lang}.items.{$idx}.description", $spec['items'][$idx]['description'] ?? '') }}</textarea>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- 4. CLINICAL 3-STEP WORKFLOW -->
            <div x-data="{ tab: 'ar' }" class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 space-y-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('admin_section_steps') }}</h2>
                    <div class="inline-flex rounded-xl bg-slate-100 dark:bg-navy-950 p-1 text-sm font-bold">
                        @foreach (['ar' => 'العربية', 'fr' => 'Français', 'en' => 'English'] as $lang => $label)
                            <button type="button" @click="tab = '{{ $lang }}'" :class="tab === '{{ $lang }}' ? 'bg-clinical-blue text-white' : 'text-slate-600 dark:text-slate-300'" class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                @foreach (['ar', 'fr', 'en'] as $lang)
                    @php $steps = $sections['clinical_steps'][$lang] ?? []; @endphp
                    <div x-show="tab === '{{ $lang }}'" dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <input type="text" name="clinical_steps[{{ $lang }}][eyebrow]" value="{{ old("clinical_steps.{$lang}.eyebrow", $steps['eyebrow'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                            <input type="text" name="clinical_steps[{{ $lang }}][heading]" value="{{ old("clinical_steps.{$lang}.heading", $steps['heading'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        </div>
                        <input type="text" name="clinical_steps[{{ $lang }}][subheading]" value="{{ old("clinical_steps.{$lang}.subheading", $steps['subheading'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            @foreach (range(0, 2) as $idx)
                                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-navy-950 border border-slate-200 dark:border-slate-800 space-y-2">
                                    <input type="text" name="clinical_steps[{{ $lang }}][items][{{ $idx }}][badge]" value="{{ old("clinical_steps.{$lang}.items.{$idx}.badge", $steps['items'][$idx]['badge'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-xs font-bold px-3 py-1.5" />
                                    <input type="text" name="clinical_steps[{{ $lang }}][items][{{ $idx }}][title]" value="{{ old("clinical_steps.{$lang}.items.{$idx}.title", $steps['items'][$idx]['title'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-base px-3 py-2" />
                                    <textarea name="clinical_steps[{{ $lang }}][items][{{ $idx }}][description]" rows="3" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-sm px-3 py-2">{{ old("clinical_steps.{$lang}.items.{$idx}.description", $steps['items'][$idx]['description'] ?? '') }}</textarea>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- 5. FAQ ITEMS (DYNAMIC ADD / EDIT / DELETE PER LOCALE) -->
            <div x-data="{ tab: 'ar' }" class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 space-y-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('admin_section_faqs') }}</h2>
                    <div class="inline-flex rounded-xl bg-slate-100 dark:bg-navy-950 p-1 text-sm font-bold">
                        @foreach (['ar' => 'العربية', 'fr' => 'Français', 'en' => 'English'] as $lang => $label)
                            <button type="button" @click="tab = '{{ $lang }}'" :class="tab === '{{ $lang }}' ? 'bg-clinical-blue text-white' : 'text-slate-600 dark:text-slate-300'" class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                @foreach (['ar', 'fr', 'en'] as $lang)
                    @php
                        $faqSec = $sections['faqs'][$lang] ?? [];
                        $faqItems = old("faqs.{$lang}.items", $faqSec['items'] ?? []);
                    @endphp
                    <div
                        x-show="tab === '{{ $lang }}'"
                        x-data="{ items: @js(array_values($faqItems)) }"
                        dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}"
                        class="space-y-4"
                    >
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <input type="text" name="faqs[{{ $lang }}][eyebrow]" value="{{ old("faqs.{$lang}.eyebrow", $faqSec['eyebrow'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                            <input type="text" name="faqs[{{ $lang }}][heading]" value="{{ old("faqs.{$lang}.heading", $faqSec['heading'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        </div>

                        <template x-for="(item, index) in items" :key="index">
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-navy-950 border border-slate-200 dark:border-slate-800 space-y-2">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-bold text-slate-500" x-text="'Q' + (index + 1)"></span>
                                    <button type="button" @click="items.splice(index, 1)" class="text-xs font-bold text-red-600 dark:text-red-400 hover:underline cursor-pointer">{{ __('admin_remove_faq') }}</button>
                                </div>
                                <input type="text" :name="`faqs[{{ $lang }}][items][${index}][question]`" x-model="item.question" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-base px-3 py-2" />
                                <textarea :name="`faqs[{{ $lang }}][items][${index}][answer]`" x-model="item.answer" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-sm px-3 py-2"></textarea>
                            </div>
                        </template>

                        <button type="button" @click="items.push({ question: '', answer: '' })" class="inline-flex items-center px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-bold text-slate-800 dark:text-white hover:bg-slate-100 dark:hover:bg-navy-800 cursor-pointer">
                            + {{ __('admin_add_faq') }}
                        </button>
                    </div>
                @endforeach
            </div>

            <!-- 6. EMERGENCY DISCLAIMER BANNER -->
            <div x-data="{ tab: 'ar' }" class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 space-y-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-4">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('admin_section_emergency') }}</h2>
                    <div class="inline-flex rounded-xl bg-slate-100 dark:bg-navy-950 p-1 text-sm font-bold">
                        @foreach (['ar' => 'العربية', 'fr' => 'Français', 'en' => 'English'] as $lang => $label)
                            <button type="button" @click="tab = '{{ $lang }}'" :class="tab === '{{ $lang }}' ? 'bg-clinical-blue text-white' : 'text-slate-600 dark:text-slate-300'" class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                @foreach (['ar', 'fr', 'en'] as $lang)
                    @php $emg = $sections['emergency_notice'][$lang] ?? []; @endphp
                    <div x-show="tab === '{{ $lang }}'" dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}" class="space-y-4">
                        <input type="text" name="emergency_notice[{{ $lang }}][title]" value="{{ old("emergency_notice.{$lang}.title", $emg['title'] ?? '') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        <textarea name="emergency_notice[{{ $lang }}][body]" rows="3" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5">{{ old("emergency_notice.{$lang}.body", $emg['body'] ?? '') }}</textarea>
                    </div>
                @endforeach
            </div>

            <!-- 7. INTERNAL CONSULTATION TIERS (SYNCED WITH PLANS TABLE) -->
            <div class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 space-y-5 shadow-xs">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-4">{{ __('admin_section_tiers') }}</h2>
                <div class="space-y-6">
                    @foreach ($plans as $plan)
                        <div class="p-5 rounded-2xl bg-slate-50 dark:bg-navy-950 border border-slate-200 dark:border-slate-800 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-sm font-bold text-clinical-primary dark:text-sky-400">{{ $plan->slug }}</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4" dir="ltr">
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Price (DZD)</label>
                                    <input type="number" name="plans[{{ $plan->slug }}][price_dzd]" value="{{ old("plans.{$plan->slug}.price_dzd", $plan->price_dzd) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-base px-3 py-2" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Price (EUR cents)</label>
                                    <input type="number" name="plans[{{ $plan->slug }}][price_eur]" value="{{ old("plans.{$plan->slug}.price_eur", $plan->price_eur) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-base px-3 py-2" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Price (USD cents)</label>
                                    <input type="number" name="plans[{{ $plan->slug }}][price_usd]" value="{{ old("plans.{$plan->slug}.price_usd", $plan->price_usd) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-base px-3 py-2" />
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                @foreach (['ar', 'fr', 'en'] as $lang)
                                    <div dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}" class="space-y-2">
                                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-400">Title & Desc ({{ strtoupper($lang) }})</label>
                                        <input type="text" name="plans[{{ $plan->slug }}][name_{{ $lang }}]" value="{{ old("plans.{$plan->slug}.name_{$lang}", $plan->localizedName($lang)) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-sm px-3 py-2" />
                                        <textarea name="plans[{{ $plan->slug }}][description_{{ $lang }}]" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-xs px-3 py-2">{{ old("plans.{$plan->slug}.description_{$lang}", $plan->localizedDescription($lang)) }}</textarea>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="w-full py-4 px-6 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors shadow-sm cursor-pointer">
                {{ __('admin_save_all_btn') }}
            </button>
        </form>
    </div>
</section>
@endsection
