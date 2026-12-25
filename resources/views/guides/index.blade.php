@extends('layouts.app')

@section('content')
@php
    $guideLocale = $locale === 'ar' ? 'ar' : 'fr';
    $guideRouteLocale = $locale === 'en' ? 'en' : $guideLocale;
@endphp

<section class="py-16 lg:py-24 bg-slate-50 dark:bg-navy-950 min-h-[75vh]">
    <div class="max-w-7xl mx-auto px-6 space-y-14">
        <div class="max-w-3xl space-y-4">
            <span class="inline-flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-clinical-primary dark:text-sky-400">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                </svg>
                <span>{{ __('guides_eyebrow') }}</span>
            </span>
            <h1 class="text-3xl sm:text-5xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                {{ __('guides_title') }}
            </h1>
            <p class="text-lg md:text-xl text-slate-600 dark:text-slate-300 leading-relaxed">
                {{ __('guides_subtitle') }}
            </p>
        </div>

        @if (empty($groupedGuides))
            <div class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-12 text-center text-lg md:text-xl text-slate-500 dark:text-slate-400">
                {{ __('guides_empty') }}
            </div>
        @else
            <div class="space-y-12">
                @foreach ($groupedGuides as $category => $guides)
                    <section class="space-y-6">
                        <div class="border-b border-slate-200 dark:border-slate-800 pb-3 flex items-center gap-3">
                            <svg class="w-5 h-5 text-slate-600 dark:text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z" />
                            </svg>
                            <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white">
                                {{ __('guide_category_' . $category) }}
                            </h2>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            @foreach ($guides as $guide)
                                @php
                                    $url = route('guides.show.' . $guideRouteLocale, ['slug' => $guide->localizedSlug($guideLocale)]);
                                @endphp
                                <article class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 flex flex-col justify-between gap-4 shadow-xs hover:border-clinical-sky transition-colors">
                                    <div class="space-y-3">
                                        <h3 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white leading-snug">
                                            <a href="{{ $url }}" class="hover:text-clinical-primary dark:hover:text-sky-400 transition-colors">
                                                {{ $guide->localizedTitle($guideLocale) }}
                                            </a>
                                        </h3>
                                        <p class="text-base sm:text-lg text-slate-600 dark:text-slate-300 leading-relaxed">
                                            {{ $guide->localizedDirectAnswer($guideLocale) }}
                                        </p>
                                    </div>
                                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-4 text-sm">
                                        <span class="text-slate-500 dark:text-slate-400">
                                            {{ __('guide_last_reviewed') }}: {{ ($guide->last_reviewed_at ?? $guide->updated_at)->format('Y-m-d') }}
                                        </span>
                                        <a href="{{ $url }}" class="font-bold text-clinical-primary dark:text-sky-400 hover:underline whitespace-nowrap">
                                            {{ __('articles_read_more') }}
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
