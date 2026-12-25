@extends('layouts.app')

@section('content')
@php
    $guideLocale = $locale === 'ar' ? 'ar' : 'fr';
    $guideRouteLocale = $locale === 'en' ? 'en' : $guideLocale;
    $homePrefix = match ($locale) {
        'en' => '/en',
        'ar' => '/ar',
        default => '',
    };
    $reviewedDate = ($guide->last_reviewed_at ?? $guide->updated_at)->format('Y-m-d');
@endphp

<article class="py-14 lg:py-20 bg-white dark:bg-navy-950 min-h-[75vh]">
    <div class="max-w-4xl mx-auto px-6 space-y-10">
        <!-- Header -->
        <header class="space-y-5">
            <a href="{{ route('guides.index.' . $guideRouteLocale) }}" class="inline-flex items-center gap-2 text-base font-semibold text-clinical-primary dark:text-sky-400 hover:underline">
                <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>{{ __('guides_back_list') }}</span>
            </a>

            <div class="flex flex-wrap items-center gap-3 text-sm font-semibold text-slate-600 dark:text-slate-400">
                <span class="px-3 py-1 rounded-full bg-slate-100 dark:bg-navy-900 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200">
                    {{ __('guide_category_' . $guide->category) }}
                </span>
                <time datetime="{{ $reviewedDate }}">
                    {{ __('guide_last_reviewed') }}: {{ $reviewedDate }}
                </time>
            </div>

            <h1 class="text-3xl sm:text-5xl font-extrabold text-slate-900 dark:text-white leading-tight tracking-tight">
                {{ $guide->localizedTitle($guideLocale) }}
            </h1>

            <!-- Highlighted Direct Answer Box (AI & Search Snippet Extraction) -->
            <section aria-label="{{ __('guide_direct_answer_label') }}" class="rounded-2xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-navy-900 p-6 sm:p-7 space-y-2.5">
                <div class="flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                    <svg class="w-5 h-5 shrink-0 text-slate-700 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                    </svg>
                    <span>{{ __('guide_direct_answer_label') }}</span>
                </div>
                <p class="text-lg md:text-xl font-medium text-slate-900 dark:text-white leading-relaxed">
                    {{ $guide->localizedDirectAnswer($guideLocale) }}
                </p>
            </section>
        </header>

        <!-- Full Explanation -->
        <div class="text-lg md:text-xl text-slate-800 dark:text-slate-200 leading-relaxed space-y-6 [&_h2]:text-2xl [&_h2]:sm:text-3xl [&_h2]:font-bold [&_h2]:text-slate-900 [&_h2]:dark:text-white [&_h2]:pt-4 [&_h3]:text-xl [&_h3]:font-bold [&_ul]:list-disc [&_ul]:ps-6 [&_ol]:list-decimal [&_ol]:ps-6 [&_p]:leading-relaxed [&_a]:text-clinical-primary [&_a]:underline">
            {!! $guide->renderedBody($guideLocale) !!}
        </div>

        <!-- Red Flags & Non-Emergency Reminder -->
        <div role="alert" class="rounded-2xl border border-slate-300 dark:border-slate-700 bg-slate-100/80 dark:bg-navy-900 p-5 sm:p-6 flex items-start gap-3.5 text-slate-800 dark:text-slate-200">
            <svg class="w-6 h-6 shrink-0 mt-0.5 text-slate-700 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
            </svg>
            <p class="text-base sm:text-lg font-medium leading-relaxed">
                {{ __('emergency_banner_alert') }}
            </p>
        </div>

        @php
            $guideDoctor = $guide->doctor ?? currentDoctor();
            $guideDoctorName = $guideDoctor ? $guideDoctor->localizedName($locale) : __('brand_name');
            $guideDoctorSpecialty = $guideDoctor ? $guideDoctor->localizedSpecialty($locale) : __('brand_subtitle');
            $guideDoctorPhoto = $guideDoctor?->photoUrl();
            $guideLocation = $guideDoctor?->clinicLocation() ?: __('guide_clinic_location');
        @endphp
        <!-- Physician Author Bio Card (E-E-A-T Attribution) -->
        <aside class="rounded-3xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-navy-900 p-6 sm:p-8 flex flex-col sm:flex-row items-start sm:items-center gap-6">
            @if ($guideDoctorPhoto)
                <img
                    src="{{ $guideDoctorPhoto }}"
                    alt="{{ $guideDoctorName }}"
                    width="96"
                    height="120"
                    loading="lazy"
                    class="w-20 h-24 rounded-xl object-cover object-top border border-slate-200 dark:border-slate-700 shrink-0"
                />
            @else
                <div class="w-20 h-24 rounded-xl bg-clinical-blue text-white flex items-center justify-center font-extrabold text-2xl shrink-0">
                    {{ $guideDoctor?->monogram($locale) ?? 'MD' }}
                </div>
            @endif
            <div class="space-y-1.5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ __('guide_author_role') }}
                </p>
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">
                    {{ $guideDoctorName }}
                </h2>
                <p class="text-base text-slate-700 dark:text-slate-300">
                    {{ $guideDoctorSpecialty }} — {{ $guideLocation }}
                </p>
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    {{ __('guide_last_reviewed') }}: {{ $reviewedDate }}
                </p>
            </div>
        </aside>

        <!-- Account-First Triage CTA -->
        <section class="rounded-3xl bg-slate-50 dark:bg-navy-900 border border-slate-300 dark:border-slate-700 p-8 sm:p-10 space-y-5 shadow-xs">
            <div class="flex items-start gap-3.5">
                <svg class="w-6 h-6 shrink-0 mt-1 text-slate-700 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                </svg>
                <p class="text-lg md:text-xl font-semibold text-slate-900 dark:text-white leading-relaxed">
                    {{ __('guide_ai_cta_copy') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-4 pt-1">
                @auth
                    <a href="{{ Auth::user()->portalRoute() }}" class="inline-flex items-center justify-center px-7 py-4 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors shadow-sm">
                        {{ __('nav_portal') }}
                    </a>
                @else
                    <a href="{{ $homePrefix }}/#open-file" class="inline-flex items-center justify-center px-7 py-4 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors shadow-sm">
                        {{ __('hero_cta_primary') }}
                    </a>
                @endauth
            </div>
        </section>

        @if ($relatedGuides->isNotEmpty())
            <section class="pt-6 border-t border-slate-200 dark:border-slate-800 space-y-6">
                <h2 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('articles_related_title') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach ($relatedGuides as $related)
                        <a href="{{ route('guides.show.' . $guideRouteLocale, ['slug' => $related->localizedSlug($guideLocale)]) }}" class="rounded-2xl bg-slate-50 dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-5 hover:border-clinical-sky transition-colors block space-y-2">
                            <span class="text-xs font-bold uppercase text-slate-600 dark:text-slate-400">{{ __('guide_category_' . $related->category) }}</span>
                            <h3 class="text-lg font-bold text-slate-900 dark:text-white leading-snug">{{ $related->localizedTitle($guideLocale) }}</h3>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</article>
@endsection
