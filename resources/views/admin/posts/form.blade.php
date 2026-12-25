@extends('layouts.app')

@section('content')
<section class="py-12 lg:py-16 bg-slate-50 dark:bg-navy-950 min-h-[75vh]">
    <div class="max-w-5xl mx-auto px-6 space-y-8">
        @include('partials.admin-nav')

        <div>
            <a href="{{ route('admin.posts.index') }}" class="text-base font-semibold text-clinical-primary dark:text-sky-400 hover:underline">
                &larr; {{ __('admin_posts_title') }}
            </a>
            <h1 class="mt-2 text-3xl font-extrabold text-slate-900 dark:text-white">
                {{ $post->exists ? __('admin_post_edit_title') : __('admin_post_new_btn') }}
            </h1>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 p-5 text-base text-red-700 dark:text-red-300">
                <ul class="list-disc ps-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}"
            enctype="multipart/form-data"
            x-data="{ tab: 'ar' }"
            class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-8 space-y-6 shadow-xs"
        >
            @csrf
            @if ($post->exists)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="category" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">{{ __('admin_post_category') }}</label>
                    <select id="category" name="category" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-3">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected(old('category', $post->category) === $cat)>{{ __('category_' . $cat) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="cover_image" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">{{ __('admin_post_cover') }}</label>
                    <input id="cover_image" name="cover_image" type="file" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-sm text-slate-700 dark:text-slate-300 file:me-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-clinical-blue file:text-white hover:file:bg-clinical-primary cursor-pointer" />
                    @if ($post->coverUrl())
                        <img src="{{ $post->coverUrl() }}" alt="" class="mt-3 h-20 rounded-xl object-cover border border-slate-200 dark:border-slate-700" />
                    @endif
                </div>
            </div>

            <!-- Trilingual Language Tabs -->
            <div class="border-b border-slate-200 dark:border-slate-800 pb-3 flex items-center gap-2">
                @foreach (['ar' => 'العربية (AR)', 'fr' => 'Français (FR)', 'en' => 'English (EN)'] as $lang => $label)
                    <button type="button" @click="tab = '{{ $lang }}'" :class="tab === '{{ $lang }}' ? 'bg-clinical-blue text-white' : 'bg-slate-100 dark:bg-navy-950 text-slate-700 dark:text-slate-300'" class="px-4 py-2 rounded-xl text-sm font-bold transition-colors cursor-pointer">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            @foreach (['ar', 'fr', 'en'] as $lang)
                <div x-show="tab === '{{ $lang }}'" dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="title_{{ $lang }}" class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('admin_post_title_label') }} ({{ strtoupper($lang) }})</label>
                            <input id="title_{{ $lang }}" type="text" name="title_{{ $lang }}" required value="{{ old("title_{$lang}", $post->{"title_{$lang}"}) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        </div>
                        <div>
                            <label for="slug_{{ $lang }}" class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('admin_post_slug_label') }} ({{ strtoupper($lang) }})</label>
                            <input id="slug_{{ $lang }}" type="text" name="slug_{{ $lang }}" value="{{ old("slug_{$lang}", $post->{"slug_{$lang}"}) }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                        </div>
                    </div>

                    <div>
                        <label for="excerpt_{{ $lang }}" class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('admin_post_excerpt_label') }} ({{ strtoupper($lang) }})</label>
                        <textarea id="excerpt_{{ $lang }}" name="excerpt_{{ $lang }}" rows="2" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5">{{ old("excerpt_{$lang}", $post->{"excerpt_{$lang}"}) }}</textarea>
                    </div>

                    <div>
                        <label for="body_{{ $lang }}" class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('admin_post_body_label') }} ({{ strtoupper($lang) }})</label>
                        <textarea id="body_{{ $lang }}" name="body_{{ $lang }}" rows="10" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-3 font-sans">{{ old("body_{$lang}", $post->{"body_{$lang}"}) }}</textarea>
                    </div>
                </div>
            @endforeach

            <div class="pt-2">
                <label class="inline-flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $post->is_published)) class="rounded border-slate-300 dark:border-slate-700 text-clinical-blue focus:ring-clinical-sky w-5 h-5" />
                    <span class="text-base font-semibold text-slate-800 dark:text-slate-200">{{ __('admin_post_publish_checkbox') }}</span>
                </label>
            </div>

            <button type="submit" class="w-full py-4 px-6 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors shadow-sm cursor-pointer">
                {{ __('admin_post_save_btn') }}
            </button>
        </form>
    </div>
</section>
@endsection
