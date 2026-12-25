@extends('layouts.app')

@section('content')
@php
    $homePrefix = match ($locale) {
        'en' => '/en',
        'ar' => '/ar',
        default => '',
    };
@endphp
<article class="py-14 lg:py-20 bg-white dark:bg-navy-950 min-h-[75vh]">
    <div class="max-w-4xl mx-auto px-6 space-y-10">
        <header class="space-y-5">
            <a href="{{ route('articles.index.' . $locale) }}" class="inline-flex items-center text-base font-semibold text-clinical-primary dark:text-sky-400 hover:underline">
                &larr; {{ __('articles_back_list') }}
            </a>

            <div class="flex flex-wrap items-center gap-3 text-sm font-bold text-clinical-teal">
                <span class="px-3 py-1 rounded-full bg-sky-50 dark:bg-sky-950 text-clinical-primary dark:text-sky-300">
                    {{ __('category_' . $post->category) }}
                </span>
                <time datetime="{{ ($post->published_at ?? $post->created_at)->toDateString() }}" class="text-slate-500 dark:text-slate-400">
                    {{ ($post->published_at ?? $post->created_at)->format('Y-m-d') }}
                </time>
                @if ($post->author)
                    <span class="text-slate-500 dark:text-slate-400">· {{ $post->author->name }}</span>
                @endif
            </div>

            <h1 class="text-3xl sm:text-5xl font-extrabold text-slate-900 dark:text-white leading-tight tracking-tight">
                {{ $post->localizedTitle($locale) }}
            </h1>

            @if ($post->localizedExcerpt($locale))
                <p class="text-lg md:text-xl text-slate-600 dark:text-slate-300 leading-relaxed">
                    {{ $post->localizedExcerpt($locale) }}
                </p>
            @endif
        </header>

        @if ($post->coverUrl())
            <figure class="rounded-3xl overflow-hidden border border-slate-200 dark:border-slate-800 bg-slate-100 dark:bg-navy-900">
                <img src="{{ $post->coverUrl() }}" alt="{{ $post->localizedTitle($locale) }}" class="w-full max-h-[460px] object-cover" />
            </figure>
        @endif

        <!-- Clean 20px+ Medical Article Body -->
        <div class="text-lg md:text-xl text-slate-800 dark:text-slate-200 leading-relaxed space-y-6 [&_h2]:text-2xl [&_h2]:sm:text-3xl [&_h2]:font-bold [&_h2]:text-slate-900 [&_h2]:dark:text-white [&_h2]:pt-4 [&_h3]:text-xl [&_h3]:font-bold [&_ul]:list-disc [&_ul]:ps-6 [&_ol]:list-decimal [&_ol]:ps-6 [&_p]:leading-relaxed [&_a]:text-clinical-primary [&_a]:underline">
            {!! $post->renderedBody($locale) !!}
        </div>

        <!-- Dignified Clinical Callout to Open Patient File -->
        <aside class="rounded-3xl bg-slate-50 dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-8 sm:p-10 space-y-5 shadow-xs">
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white">
                {{ __('articles_cta_title') }}
            </h2>
            <p class="text-lg md:text-xl text-slate-600 dark:text-slate-300 leading-relaxed">
                {{ __('articles_cta_desc') }}
            </p>
            <div class="flex flex-wrap items-center gap-4 pt-1">
                @auth
                    <a href="{{ Auth::user()->portalRoute() }}" class="inline-flex items-center justify-center px-7 py-4 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors shadow-sm">
                        {{ __('nav_portal') }}
                    </a>
                @else
                    <a href="{{ $homePrefix }}/#open-file" class="inline-flex items-center justify-center px-7 py-4 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors shadow-sm">
                        {{ __('articles_cta_btn') }}
                    </a>
                @endauth
            </div>
        </aside>

        @if ($relatedPosts->isNotEmpty())
            <section class="pt-6 border-t border-slate-200 dark:border-slate-800 space-y-6">
                <h2 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('articles_related_title') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach ($relatedPosts as $related)
                        <a href="{{ route('articles.show.' . $locale, ['slug' => $related->localizedSlug($locale)]) }}" class="rounded-2xl bg-slate-50 dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-5 hover:border-clinical-sky transition-colors block space-y-2">
                            <span class="text-xs font-bold uppercase text-clinical-teal">{{ __('category_' . $related->category) }}</span>
                            <h3 class="text-lg font-bold text-slate-900 dark:text-white leading-snug">{{ $related->localizedTitle($locale) }}</h3>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</article>
@endsection
