@extends('layouts.app')

@section('content')
<section class="py-12 lg:py-16 bg-slate-50 dark:bg-navy-950 min-h-[75vh]">
    <div class="max-w-7xl mx-auto px-6 space-y-8">
        @include('partials.admin-nav')

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white">{{ __('admin_posts_title') }}</h1>
                <p class="mt-1 text-lg text-slate-600 dark:text-slate-300">{{ __('admin_posts_subtitle') }}</p>
            </div>
            <a href="{{ route('admin.posts.create') }}" class="inline-flex items-center justify-center px-5 py-3 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-base shadow-sm">
                + {{ __('admin_post_new_btn') }}
            </a>
        </div>

        @if (session('status'))
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-5 text-base font-medium text-emerald-800 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        <div class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
            @if ($posts->isEmpty())
                <div class="p-10 text-center text-lg text-slate-500 dark:text-slate-400">
                    {{ __('admin_posts_empty') }}
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-start border-collapse text-base">
                        <thead class="bg-slate-50 dark:bg-navy-950 text-slate-600 dark:text-slate-400 text-sm uppercase">
                            <tr>
                                <th class="px-6 py-4 text-start">{{ __('admin_post_title_label') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('admin_post_category') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('case_status') }}</th>
                                <th class="px-6 py-4 text-start">{{ __('case_date') }}</th>
                                <th class="px-6 py-4 text-end">{{ __('case_actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                            @foreach ($posts as $post)
                                <tr>
                                    <td class="px-6 py-4">
                                        <p class="font-bold text-slate-900 dark:text-white">{{ $post->localizedTitle($locale) }}</p>
                                        <p class="text-xs text-slate-500 mt-0.5">{{ $post->localizedSlug($locale) }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-sm font-medium">{{ __('category_' . $post->category) }}</td>
                                    <td class="px-6 py-4">
                                        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold {{ $post->is_published ? 'bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300' }}">
                                            {{ $post->is_published ? __('admin_post_status_published') : __('admin_post_status_draft') }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 text-sm">{{ ($post->published_at ?? $post->created_at)->format('Y-m-d') }}</td>
                                    <td class="px-6 py-4 text-end">
                                        <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                            <form method="POST" action="{{ route('admin.posts.toggle', $post) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-bold hover:bg-slate-100 dark:hover:bg-navy-800 cursor-pointer">
                                                    {{ __('admin_post_toggle_btn') }}
                                                </button>
                                            </form>
                                            <a href="{{ route('admin.posts.edit', $post) }}" class="px-3 py-1.5 rounded-lg bg-clinical-blue text-white text-xs font-bold">
                                                {{ __('admin_post_edit_btn') }}
                                            </a>
                                            <form method="POST" action="{{ route('admin.posts.destroy', $post) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 dark:border-red-900 text-red-600 dark:text-red-400 text-xs font-semibold hover:bg-red-50 dark:hover:bg-red-950/40 cursor-pointer">
                                                    {{ __('admin_post_delete_btn') }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
