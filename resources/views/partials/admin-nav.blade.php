@if (Auth::check() && Auth::user()->isMedicalStaff())
    <nav aria-label="Doctor & Admin Navigation" class="rounded-2xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-2 shadow-xs">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('doctor.cases.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm sm:text-base font-bold transition-colors {{ request()->routeIs('doctor.cases.*') ? 'bg-clinical-blue text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-navy-800' }}"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                    <rect x="9" y="3" width="6" height="4" rx="1" />
                    <path d="M9 12h6M9 16h4" />
                </svg>
                <span>{{ __('admin_tab_cases') }}</span>
            </a>
            <a
                href="{{ route('admin.content.edit') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm sm:text-base font-bold transition-colors {{ request()->routeIs('admin.content.*') ? 'bg-clinical-blue text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-navy-800' }}"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 20h9" />
                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z" />
                </svg>
                <span>{{ __('admin_tab_content') }}</span>
            </a>
            <a
                href="{{ route('admin.posts.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm sm:text-base font-bold transition-colors {{ request()->routeIs('admin.posts.*') ? 'bg-clinical-blue text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-navy-800' }}"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20" />
                </svg>
                <span>{{ __('admin_tab_posts') }}</span>
            </a>
            <a
                href="{{ route('admin.staff.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm sm:text-base font-bold transition-colors {{ request()->routeIs('admin.staff.*') ? 'bg-clinical-blue text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-navy-800' }}"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
                <span>{{ __('admin_tab_staff') }}</span>
            </a>
            <a
                href="{{ route('admin.settings.edit') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm sm:text-base font-bold transition-colors {{ request()->routeIs('admin.settings.*') ? 'bg-clinical-blue text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-navy-800' }}"
            >
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="3" />
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z" />
                </svg>
                <span>{{ __('admin_tab_settings') }}</span>
            </a>
        </div>
    </nav>
@endif
