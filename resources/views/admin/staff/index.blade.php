@extends('layouts.app')

@section('content')
<section class="py-12 lg:py-16 bg-slate-50 dark:bg-navy-950 min-h-[75vh]" x-data="{ editingId: null }">
    <div class="max-w-7xl mx-auto px-6 space-y-8">
        @include('partials.admin-nav')

        <div>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white">{{ __('admin_staff_title') }}</h1>
            <p class="mt-1 text-lg text-slate-600 dark:text-slate-300">{{ __('admin_staff_subtitle') }}</p>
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

        <!-- Add Team Member -->
        <section class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-7 space-y-5 shadow-xs">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-4 flex items-center gap-3">
                <svg class="h-5 w-5 text-clinical-blue dark:text-sky-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <path d="M19 8v6M22 11h-6" />
                </svg>
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('admin_staff_add_heading') }}</h2>
            </div>

            <form method="POST" action="{{ route('admin.staff.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @csrf

                <div>
                    <label for="new_name" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_staff_name') }} *</label>
                    <input id="new_name" name="name" type="text" required value="{{ old('name') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                </div>

                <div>
                    <label for="new_email" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_staff_email') }} *</label>
                    <input id="new_email" name="email" type="email" required value="{{ old('email') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                </div>

                <div>
                    <label for="new_phone" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_staff_phone') }}</label>
                    <input id="new_phone" name="phone" type="text" value="{{ old('phone') }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base font-mono px-4 py-2.5" />
                </div>

                <div>
                    <label for="new_role" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_staff_role') }} *</label>
                    <select id="new_role" name="role" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5">
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected(old('role', 'assistant') === $role)>{{ __('admin_staff_role_' . $role) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="new_locale" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_staff_locale') }} *</label>
                    <select id="new_locale" name="locale" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5">
                        @foreach ($locales as $loc)
                            <option value="{{ $loc }}" @selected(old('locale', $doctor->fallbackLocale()) === $loc)>{{ strtoupper($loc) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="hidden md:block"></div>

                <div>
                    <label for="new_password" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_staff_password') }} *</label>
                    <input id="new_password" name="password" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                </div>

                <div>
                    <label for="new_password_confirmation" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_staff_password_confirm') }} *</label>
                    <input id="new_password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5" />
                </div>

                <div class="flex items-end">
                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-base shadow-sm cursor-pointer">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                        <span>{{ __('admin_staff_add_btn') }}</span>
                    </button>
                </div>
            </form>
        </section>

        <!-- Current Team Table -->
        <section class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
            <div class="px-6 py-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('admin_staff_list_heading') }}</h2>
                <span class="px-3 py-1 rounded-full bg-slate-100 dark:bg-navy-950 text-slate-700 dark:text-slate-300 text-xs font-bold">{{ $staff->count() }}</span>
            </div>

            @if ($staff->isEmpty())
                <div class="p-10 text-center text-lg text-slate-500 dark:text-slate-400">
                    {{ __('admin_staff_empty') }}
                </div>
            @else
                <div class="divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach ($staff as $member)
                        @php
                            $isSelf = (int) $member->id === (int) Auth::id();
                            $isProtectedPlatform = $member->isPlatformAdmin();
                        @endphp
                        <div class="p-6 space-y-4">
                            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-lg font-bold text-slate-900 dark:text-white">{{ $member->name }}</p>
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                            {{ __('admin_staff_role_' . $member->role) }}
                                        </span>
                                        <span class="inline-block px-2 py-0.5 rounded-full text-xs font-mono bg-slate-50 dark:bg-navy-950 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                                            {{ strtoupper($member->locale ?: 'fr') }}
                                        </span>
                                        @if ($isSelf)
                                            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold bg-sky-100 dark:bg-sky-950 text-sky-800 dark:text-sky-300">
                                                {{ __('admin_staff_you_badge') }}
                                            </span>
                                        @endif
                                        @if ($isProtectedPlatform)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-900 dark:bg-white text-white dark:text-navy-950">
                                                <svg class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z" />
                                                </svg>
                                                <span>{{ __('admin_staff_platform_badge') }}</span>
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-sm text-slate-600 dark:text-slate-400 font-mono">
                                        {{ $member->email }}@if ($member->phone) &middot; {{ $member->phone }}@endif
                                    </p>
                                </div>

                                @if (! $isProtectedPlatform)
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button
                                            type="button"
                                            @click="editingId = editingId === {{ $member->id }} ? null : {{ $member->id }}"
                                            class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-navy-800 cursor-pointer"
                                        >
                                            {{ __('admin_staff_edit_btn') }}
                                        </button>

                                        @if (! $isSelf)
                                            <form method="POST" action="{{ route('admin.staff.destroy', $member) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="px-3.5 py-2 rounded-xl border border-red-200 dark:border-red-900 text-red-600 dark:text-red-400 text-sm font-semibold hover:bg-red-50 dark:hover:bg-red-950/40 cursor-pointer"
                                                >
                                                    {{ __('admin_staff_delete_btn') }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            @if (! $isProtectedPlatform)
                                <form
                                    x-show="editingId === {{ $member->id }}"
                                    x-cloak
                                    method="POST"
                                    action="{{ route('admin.staff.update', $member) }}"
                                    class="rounded-2xl bg-slate-50 dark:bg-navy-950 border border-slate-200 dark:border-slate-800 p-5 grid grid-cols-1 md:grid-cols-3 gap-4"
                                >
                                    @csrf
                                    @method('PUT')

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_staff_name') }} *</label>
                                        <input name="name" type="text" required value="{{ $member->name }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-sm px-3 py-2" />
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_staff_phone') }}</label>
                                        <input name="phone" type="text" value="{{ $member->phone }}" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-sm font-mono px-3 py-2" />
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_staff_role') }} *</label>
                                        @if ($isSelf)
                                            <input type="hidden" name="role" value="{{ $member->role }}" />
                                            <input type="text" disabled value="{{ __('admin_staff_role_' . $member->role) }}" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-sm px-3 py-2" />
                                            <p class="mt-1 text-xs text-slate-500">{{ __('admin_staff_self_role_locked') }}</p>
                                        @else
                                            <select name="role" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-sm px-3 py-2">
                                                @foreach ($roles as $role)
                                                    <option value="{{ $role }}" @selected($member->role === $role)>{{ __('admin_staff_role_' . $role) }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_staff_locale') }} *</label>
                                        <select name="locale" required class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-sm px-3 py-2">
                                            @foreach ($locales as $loc)
                                                <option value="{{ $loc }}" @selected($member->locale === $loc)>{{ strtoupper($loc) }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_staff_password_optional') }}</label>
                                        <input name="password" type="password" minlength="8" autocomplete="new-password" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-sm px-3 py-2" />
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('admin_staff_password_confirm') }}</label>
                                        <input name="password_confirmation" type="password" minlength="8" autocomplete="new-password" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-sm px-3 py-2" />
                                    </div>

                                    <div class="md:col-span-3 flex items-center justify-end gap-2">
                                        <button type="button" @click="editingId = null" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                                            {{ __('admin_staff_cancel_btn') }}
                                        </button>
                                        <button type="submit" class="px-5 py-2 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white text-sm font-bold cursor-pointer">
                                            {{ __('admin_staff_save_btn') }}
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</section>
@endsection
