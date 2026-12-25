@extends('layouts.app')

@section('content')
<section class="py-16 lg:py-24 bg-slate-50 dark:bg-navy-950 min-h-[75vh]">
    <div class="max-w-7xl mx-auto px-6 space-y-12">
        <div class="max-w-3xl space-y-4">
            <span class="text-sm font-bold uppercase tracking-wider text-clinical-primary dark:text-sky-400">
                {{ __('articles_eyebrow') }}
            </span>
            <h1 class="text-3xl sm:text-5xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                {{ __('articles_title') }}
            </h1>
            <p class="text-lg md:text-xl text-slate-600 dark:text-slate-300 leading-relaxed">
                {{ __('articles_subtitle') }}
            </p>
        </div>

        <!-- Category Filters -->
        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('articles.index.' . $locale) }}"
                class="px-4 py-2 rounded-xl text-sm sm:text-base font-semibold transition-colors {{ $selectedCategory === '' ? 'bg-clinical-blue text-white shadow-xs' : 'bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-navy-800' }}"
            >
                {{ __('articles_all_categories') }}
            </a>
            @foreach ($categories as $category)
                <a
                    href="{{ route('articles.index.' . $locale, ['category' => $category]) }}"
                    class="px-4 py-2 rounded-xl text-sm sm:text-base font-semibold transition-colors {{ $selectedCategory === $category ? 'bg-clinical-blue text-white shadow-xs' : 'bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-navy-800' }}"
                >
                    {{ __('category_' . $category) }}
                </a>
            @endforeach
        </div>

        @if ($posts->isEmpty())
            <div class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-12 text-center text-lg md:text-xl text-slate-500 dark:text-slate-400">
                {{ __('articles_empty') }}
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach ($posts as $post)
                    @php
                        $articleUrl = route('articles.show.' . $locale, ['slug' => $post->localizedSlug($locale)]);
                    @endphp
                    <article class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col justify-between shadow-xs hover:shadow-sm transition-shadow">
                        <div>
                            @if ($post->coverUrl())
                                <a href="{{ $articleUrl }}" class="block aspect-[16/9] bg-slate-100 dark:bg-navy-950 overflow-hidden">
                                    <img src="{{ $post->coverUrl() }}" alt="{{ $post->localizedTitle($locale) }}" class="w-full h-full object-cover" loading="lazy" />
                                </a>
                            @endif

                            <div class="p-7 space-y-3">
                                <div class="flex items-center justify-between gap-2 text-xs font-bold uppercase tracking-wider text-clinical-teal">
                                    <span>{{ __('category_' . $post->category) }}</span>
                                    <span class="text-slate-400">{{ ($post->published_at ?? $post->created_at)->format('Y-m-d') }}</span>
                                </div>
                                <h2 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white leading-snug">
                                    <a href="{{ $articleUrl }}" class="hover:text-clinical-primary dark:hover:text-sky-400 transition-colors">
                                        {{ $post->localizedTitle($locale) }}
                                    </a>
                                </h2>
                                <p class="text-base sm:text-lg text-slate-600 dark:text-slate-300 leading-relaxed">
                                    {{ $post->localizedExcerpt($locale) }}
                                </p>
                            </div>
                        </div>

                        <div class="px-7 pb-7 pt-2">
                            <a href="{{ $articleUrl }}" class="inline-flex items-center text-base font-bold text-clinical-primary dark:text-sky-400 hover:underline">
                                {{ __('articles_read_more') }} &rarr;
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
