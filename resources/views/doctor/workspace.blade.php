@php
    $isRtl = $locale === 'ar';
    $sectionsMeta = [
        [
            'key' => 'plain_summary',
            'label' => __('workspace_sec_plain_summary'),
            'placeholder' => __('workspace_ph_plain_summary'),
        ],
        [
            'key' => 'scan_verification',
            'label' => __('workspace_sec_scan_verification'),
            'placeholder' => __('workspace_ph_scan_verification'),
        ],
        [
            'key' => 'treatment_options',
            'label' => __('workspace_sec_treatment_options'),
            'placeholder' => __('workspace_ph_treatment_options'),
        ],
        [
            'key' => 'next_steps',
            'label' => __('workspace_sec_next_steps'),
            'placeholder' => __('workspace_ph_next_steps'),
        ],
        [
            'key' => 'local_doctor_questions',
            'label' => __('workspace_sec_local_doctor_questions'),
            'placeholder' => __('workspace_ph_local_doctor_questions'),
        ],
    ];

    $workspaceConfig = [
        'draftUrl' => route('doctor.reports.draft', $report),
        'snippetsUrl' => route('doctor.snippets.index'),
        'snippetStoreUrl' => route('doctor.snippets.store'),
        'snippetDeleteBase' => url('/doctor/snippets'),
        'csrfToken' => csrf_token(),
        'isLocked' => (bool) $report->is_locked,
        'language' => in_array($report->language, ['ar', 'fr'], true) ? $report->language : 'fr',
        'initialSavedAt' => $report->updated_at ? $report->updated_at->format('H:i') : null,
        'fields' => [
            'plain_summary' => (string) ($report->plain_summary ?? ''),
            'scan_verification' => (string) ($report->scan_verification ?? ''),
            'treatment_options' => (string) ($report->treatment_options ?? ''),
            'next_steps' => (string) ($report->next_steps ?? ''),
            'local_doctor_questions' => (string) ($report->local_doctor_questions ?? ''),
        ],
        'files' => $attachedFiles,
        'snippets' => $snippets->values()->all(),
        'labels' => [
            'saving' => __('workspace_saving'),
            'savedAt' => __('workspace_saved_at'),
            'unsaved' => __('workspace_unsaved'),
            'saveError' => __('workspace_save_error'),
        ],
    ];
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="robots" content="noindex, nofollow" />
    <title>#{{ $dossier->id }} — {{ __('workspace_title') }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}" />

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet" />

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('dr_theme');
                var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900 dark:bg-navy-950 dark:text-slate-100 antialiased">

<div
    x-data="doctorWorkspace(@js($workspaceConfig))"
    @keydown.window="handleKeydown($event)"
    class="flex flex-col lg:h-screen lg:overflow-hidden"
>
    <!-- Compact Global Workspace Header -->
    <header class="shrink-0 h-14 px-4 sm:px-6 bg-white dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('doctor.cases.show', $dossier) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white whitespace-nowrap">
                <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>{{ __('workspace_back_cases') }}</span>
            </a>
            <span class="h-4 w-px bg-slate-200 dark:bg-slate-800 shrink-0" aria-hidden="true"></span>
            <h1 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white truncate">
                #{{ $dossier->id }} — {{ $dossier->anatomical_region }} · {{ $dossier->user?->name }}
            </h1>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <span class="hidden sm:inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 dark:bg-navy-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800">
                {{ __('triage_status_' . $dossier->triage_status) }}
            </span>

            <button
                type="button"
                id="workspace-theme-toggle"
                aria-label="{{ __('theme_toggle_label') }}"
                @click="toggleTheme()"
                class="h-8 w-8 inline-flex items-center justify-center rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
            >
                <svg class="w-4 h-4 hidden dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                </svg>
                <svg class="w-4 h-4 block dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                </svg>
            </button>
        </div>
    </header>

    @if (session('status'))
        <div class="shrink-0 px-6 py-2.5 bg-slate-900 dark:bg-sky-950 text-white text-sm font-medium border-b border-slate-700">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="shrink-0 px-6 py-2.5 bg-red-900 text-white text-sm font-medium border-b border-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- Split-Screen Two-Column Body -->
    <div class="flex-1 flex flex-col lg:flex-row lg:overflow-hidden min-h-0">

        <!-- LEFT PANEL (45%): Read-Only Patient Dossier & Inline Media Viewer -->
        <aside class="w-full lg:w-[45%] lg:h-full overflow-y-auto border-b lg:border-b-0 lg:border-e border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-navy-950 p-4 sm:p-5 space-y-4">

            <!-- Patient Clinical Snapshot Card -->
            <section class="rounded-2xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        {{ __('workspace_patient_snapshot') }}
                    </h2>
                    <span class="font-mono text-xs font-bold text-slate-500 dark:text-slate-400">#{{ $dossier->id }}</span>
                </div>

                <dl class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('doctor_patient') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-white">{{ $dossier->user?->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('workspace_age') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-white">{{ $dossier->patient_age ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('workspace_gender') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-white">{{ $dossier->patient_gender ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('case_region') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-white">{{ $dossier->anatomical_region }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('workspace_ref') }}</dt>
                        <dd class="font-mono font-semibold text-slate-900 dark:text-white">DOS-{{ $dossier->id }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('workspace_submitted') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-white">{{ $dossier->created_at->format('Y-m-d') }}</dd>
                    </div>
                </dl>

                <!-- Chief Complaint & Pain Duration -->
                <div class="rounded-xl bg-slate-50 dark:bg-navy-950 border border-slate-200 dark:border-slate-800 p-4 space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            {{ __('workspace_chief_complaint') }}
                        </h3>
                        @if ($dossier->pain_duration)
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-200 dark:bg-slate-800 text-xs font-semibold text-slate-800 dark:text-slate-200">
                                {{ __('workspace_pain_duration') }}: {{ $dossier->pain_duration }}
                            </span>
                        @endif
                    </div>
                    <p class="text-sm sm:text-base text-slate-800 dark:text-slate-200 leading-relaxed whitespace-pre-line">{{ $dossier->clinical_summary }}</p>
                </div>

                <!-- Patient's Specific Questions Callout -->
                <div class="rounded-xl border-2 border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 p-4 space-y-1.5">
                    <h3 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9 5.25h.008v.008H12v-.008z" />
                        </svg>
                        <span>{{ __('workspace_patient_questions') }}</span>
                    </h3>
                    <p class="text-sm sm:text-base font-medium text-slate-800 dark:text-slate-100 leading-relaxed whitespace-pre-line">
                        {{ $dossier->patient_questions ?: __('workspace_no_questions') }}
                    </p>
                </div>
            </section>

            <!-- Inline Imaging & Document Viewer -->
            <section class="rounded-2xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-4 sm:p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        {{ __('workspace_imaging_viewer') }}
                    </h2>
                    <span class="text-xs font-semibold text-slate-500" x-text="files.length + ' file(s)'"></span>
                </div>

                <template x-if="files.length === 0">
                    <div class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ __('workspace_no_files') }}
                    </div>
                </template>

                <template x-if="files.length > 0">
                    <div class="space-y-3">
                        <!-- Thumbnail Strip -->
                        <div class="flex items-center gap-2 overflow-x-auto pb-1">
                            <template x-for="item in files" :key="item.id">
                                <button
                                    type="button"
                                    @click="selectFile(item)"
                                    :class="activeFile && activeFile.id === item.id ? 'border-slate-900 dark:border-white ring-1 ring-slate-900 dark:ring-white' : 'border-slate-200 dark:border-slate-700 opacity-80 hover:opacity-100'"
                                    class="shrink-0 w-24 rounded-xl border bg-slate-50 dark:bg-navy-950 p-1.5 text-start transition cursor-pointer"
                                >
                                    <div class="h-14 w-full rounded-lg overflow-hidden bg-slate-200 dark:bg-slate-800 flex items-center justify-center">
                                        <template x-if="item.kind === 'image'">
                                            <img :src="item.url" :alt="item.name" class="w-full h-full object-cover" />
                                        </template>
                                        <template x-if="item.kind === 'pdf'">
                                            <svg class="w-6 h-6 text-slate-600 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                            </svg>
                                        </template>
                                        <template x-if="item.kind === 'archive'">
                                            <svg class="w-6 h-6 text-slate-600 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                                            </svg>
                                        </template>
                                    </div>
                                    <p class="mt-1 text-[11px] font-medium text-slate-700 dark:text-slate-300 truncate" x-text="item.name"></p>
                                </button>
                            </template>
                        </div>

                        <!-- Active Image Viewer with Toolbar -->
                        <template x-if="activeFile && activeFile.kind === 'image'">
                            <div
                                x-ref="viewerContainer"
                                :class="isFullscreen ? 'fixed inset-0 z-50 bg-slate-950 p-4 flex flex-col' : 'rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden bg-slate-950'"
                            >
                                <!-- Toolbar -->
                                <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-slate-900 border-b border-slate-800 text-slate-200 text-xs">
                                    <span class="font-medium truncate max-w-[160px]" x-text="activeFile.name"></span>
                                    <div class="flex flex-wrap items-center gap-1">
                                        <button type="button" @click="zoomIn()" title="{{ __('workspace_zoom_in') }}" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 cursor-pointer inline-flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607zM10.5 7.5v6m3-3h-6"/></svg>
                                            <span>+</span>
                                        </button>
                                        <button type="button" @click="zoomOut()" title="{{ __('workspace_zoom_out') }}" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 cursor-pointer inline-flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607zM13.5 10.5h-6"/></svg>
                                            <span>-</span>
                                        </button>
                                        <button type="button" @click="rotateCCW()" title="{{ __('workspace_rotate_ccw') }}" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3"/></svg>
                                        </button>
                                        <button type="button" @click="rotateCW()" title="{{ __('workspace_rotate_cw') }}" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 15l6-6m0 0l-6-6m6 6H9a6 6 0 000 12h3"/></svg>
                                        </button>
                                        <button type="button" @click="resetView()" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 cursor-pointer">
                                            {{ __('workspace_reset_view') }}
                                        </button>
                                        <button type="button" @click="toggleFullscreen()" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 cursor-pointer inline-flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15"/></svg>
                                            <span class="hidden sm:inline">{{ __('workspace_fullscreen') }}</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Pan / Scroll Image Viewport -->
                                <div :class="isFullscreen ? 'flex-1 overflow-auto flex items-center justify-center' : 'h-[360px] overflow-auto flex items-center justify-center p-4'">
                                    <img
                                        :src="activeFile.url"
                                        :alt="activeFile.name"
                                        :style="`transform: scale(${zoom}) rotate(${rotation}deg); transition: transform 150ms ease;`"
                                        class="max-w-full max-h-full object-contain origin-center select-none"
                                    />
                                </div>
                            </div>
                        </template>

                        <!-- Active PDF Viewer -->
                        <template x-if="activeFile && activeFile.kind === 'pdf'">
                            <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden bg-slate-100 dark:bg-navy-950">
                                <div class="flex items-center justify-between gap-2 px-3 py-2 bg-slate-900 text-slate-200 text-xs">
                                    <span class="truncate" x-text="activeFile.name"></span>
                                    <a :href="activeFile.url" target="_blank" rel="noopener" class="underline hover:text-white shrink-0">PDF</a>
                                </div>
                                <object :data="activeFile.url" type="application/pdf" class="w-full h-[420px]">
                                    <iframe :src="activeFile.url" class="w-full h-[420px] border-0"></iframe>
                                </object>
                            </div>
                        </template>

                        <!-- Active Archive (.zip DICOM) -->
                        <template x-if="activeFile && activeFile.kind === 'archive'">
                            <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-navy-950 p-6 text-center space-y-3">
                                <svg class="w-8 h-8 mx-auto text-slate-600 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                                </svg>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white" x-text="activeFile.name"></p>
                                <p class="text-sm text-slate-600 dark:text-slate-400">{{ __('workspace_archive_notice') }}</p>
                                <a :href="activeFile.url" class="inline-flex items-center px-4 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-navy-950 text-sm font-bold">
                                    {{ __('case_download_imaging') }}
                                </a>
                            </div>
                        </template>
                    </div>
                </template>
            </section>
        </aside>

        <!-- RIGHT PANEL (55%): Guided Structured Report Builder -->
        <main class="w-full lg:w-[55%] lg:h-full overflow-y-auto bg-white dark:bg-navy-900 flex flex-col">

            <!-- Sticky Top Action Bar -->
            <div class="sticky top-0 z-20 px-4 sm:px-6 py-3 bg-white/95 dark:bg-navy-900/95 backdrop-blur border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <!-- Report Output Language Toggle (AR / FR) -->
                    <div class="inline-flex rounded-xl bg-slate-100 dark:bg-navy-950 p-1 border border-slate-200 dark:border-slate-800 text-xs font-bold">
                        <button
                            type="button"
                            :disabled="isLocked"
                            @click="switchLanguage('fr')"
                            :class="language === 'fr' ? 'bg-slate-900 text-white dark:bg-white dark:text-navy-950' : 'text-slate-600 dark:text-slate-300'"
                            class="px-3 py-1.5 rounded-lg transition cursor-pointer disabled:opacity-60"
                        >FR</button>
                        <button
                            type="button"
                            :disabled="isLocked"
                            @click="switchLanguage('ar')"
                            :class="language === 'ar' ? 'bg-slate-900 text-white dark:bg-white dark:text-navy-950' : 'text-slate-600 dark:text-slate-300'"
                            class="px-3 py-1.5 rounded-lg transition cursor-pointer disabled:opacity-60"
                        >AR</button>
                    </div>

                    <!-- Auto-Save Status Indicator -->
                    <div x-show="!isLocked" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300">
                        <svg x-show="saveState === 'saving'" class="w-4 h-4 animate-spin shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        <svg x-show="saveState === 'saved'" class="w-4 h-4 shrink-0 text-slate-700 dark:text-slate-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        <svg x-show="saveState === 'unsaved' || saveState === 'error'" class="w-4 h-4 shrink-0 text-slate-700 dark:text-slate-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span x-text="saveStatusText"></span>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="previewOpen = true"
                        class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-100 hover:bg-slate-100 dark:hover:bg-navy-800 text-xs sm:text-sm font-bold cursor-pointer"
                    >
                        {{ __('workspace_preview_btn') }}
                    </button>

                    @if (! $report->is_locked)
                        <form method="POST" action="{{ route('doctor.reports.sign', $report) }}" @submit="if (!confirm('{{ __('workspace_sign_confirm') }}')) $event.preventDefault()">
                            @csrf
                            <button
                                type="submit"
                                :disabled="!allSectionsComplete"
                                :class="!allSectionsComplete ? 'opacity-50 cursor-not-allowed' : 'hover:bg-clinical-primary cursor-pointer'"
                                class="px-4 py-2 rounded-xl bg-clinical-blue text-white text-xs sm:text-sm font-bold transition-colors"
                            >
                                {{ __('workspace_sign_btn') }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <!-- Locked State Banner -->
            @if ($report->is_locked)
                <div class="mx-4 sm:mx-6 mt-5 rounded-2xl border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-navy-950 p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3 text-sm font-semibold text-slate-800 dark:text-slate-200">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                        <span>{{ __('workspace_locked_banner') }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($report->verification_token)
                            <a href="{{ route('reports.verify', $report->verification_token) }}" target="_blank" rel="noopener" class="px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-100 hover:bg-slate-200 dark:hover:bg-navy-800 text-xs font-mono font-bold" dir="ltr">
                                {{ $report->verification_token }}
                            </a>
                        @endif
                        @if ($dossier->doctor_report_path)
                            <a href="{{ route('cases.download', ['case' => $dossier, 'type' => 'report']) }}" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-navy-950 text-xs sm:text-sm font-bold">
                                {{ __('workspace_download_signed_pdf') }}
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            <!-- 5 Structured Clinical Report Sections -->
            <div class="p-4 sm:p-6 space-y-6 pb-16">
                @foreach ($sectionsMeta as $idx => $meta)
                    <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-navy-950/60 p-4 sm:p-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="field_{{ $meta['key'] }}" class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">
                                {{ $idx + 1 }}. {{ $meta['label'] }}
                            </label>

                            <div x-show="!isLocked" class="flex items-center gap-2">
                                <!-- Insert Snippet Dropdown -->
                                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-navy-800 cursor-pointer"
                                    >
                                        {{ __('workspace_insert_snippet') }}
                                    </button>
                                    <div
                                        x-show="open"
                                        x-transition
                                        style="display: none;"
                                        class="absolute ltr:right-0 rtl:left-0 mt-1.5 w-72 max-h-64 overflow-y-auto rounded-xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 shadow-lg p-1.5 z-30"
                                    >
                                        <template x-if="filteredSnippets('{{ $meta['key'] }}').length === 0">
                                            <p class="p-3 text-xs text-slate-500 dark:text-slate-400">{{ __('workspace_no_snippets') }}</p>
                                        </template>
                                        <template x-for="snip in filteredSnippets('{{ $meta['key'] }}')" :key="snip.id">
                                            <div class="flex items-start justify-between gap-1 rounded-lg hover:bg-slate-50 dark:hover:bg-navy-800 p-1.5">
                                                <button
                                                    type="button"
                                                    @click="insertSnippet('{{ $meta['key'] }}', snip.content, $refs['ta_{{ $meta['key'] }}']); open = false;"
                                                    class="flex-1 text-start text-xs font-semibold text-slate-800 dark:text-slate-200 cursor-pointer"
                                                    x-text="snip.title"
                                                ></button>
                                                <button
                                                    type="button"
                                                    @click="deleteSnippet(snip.id)"
                                                    title="{{ __('draft_delete_btn') }}"
                                                    class="p-1 text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer"
                                                >
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- Quick-Save as Snippet -->
                                <button
                                    type="button"
                                    @click="openSnippetModal('{{ $meta['key'] }}')"
                                    :disabled="!fields.{{ $meta['key'] }}.trim()"
                                    class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-navy-800 disabled:opacity-40 cursor-pointer"
                                >
                                    {{ __('workspace_save_snippet') }}
                                </button>
                            </div>
                        </div>

                        <textarea
                            id="field_{{ $meta['key'] }}"
                            x-ref="ta_{{ $meta['key'] }}"
                            x-model="fields.{{ $meta['key'] }}"
                            :dir="language === 'ar' ? 'rtl' : 'ltr'"
                            :readonly="isLocked"
                            @input="onFieldInput(); autoResize($el)"
                            rows="4"
                            placeholder="{{ $meta['placeholder'] }}"
                            class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-slate-900 dark:text-white text-base leading-relaxed px-4 py-3 focus:border-clinical-sky focus:ring-clinical-sky read-only:bg-slate-100 read-only:dark:bg-navy-950"
                        ></textarea>

                        <div class="flex items-center justify-end gap-3 text-xs text-slate-500 dark:text-slate-400 font-mono">
                            <span x-text="wordCount(fields.{{ $meta['key'] }}) + ' {{ __('workspace_words') }}'"></span>
                            <span x-text="fields.{{ $meta['key'] }}.length + ' {{ __('workspace_chars') }}'"></span>
                        </div>
                    </section>
                @endforeach
            </div>
        </main>
    </div>

    <!-- Preview Report Modal -->
    <div
        x-show="previewOpen"
        x-transition
        style="display: none;"
        @click.self="previewOpen = false"
        class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div
            :dir="language === 'ar' ? 'rtl' : 'ltr'"
            class="w-full max-w-3xl max-h-[85vh] overflow-y-auto rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 space-y-6 shadow-2xl"
        >
            <div class="flex items-center justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('workspace_preview_btn') }}</h2>
                    <p class="text-sm text-slate-500">#{{ $dossier->id }} — {{ $dossier->user?->name }} ({{ strtoupper($report->language) }} / <span x-text="language.toUpperCase()"></span>)</p>
                </div>
                <button type="button" @click="previewOpen = false" class="p-2 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-navy-800 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            @foreach ($sectionsMeta as $idx => $meta)
                <section class="space-y-1.5">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400">{{ $idx + 1 }}. {{ $meta['label'] }}</h3>
                    <p class="text-base sm:text-lg text-slate-800 dark:text-slate-200 leading-relaxed whitespace-pre-line" x-text="fields.{{ $meta['key'] }} || '—'"></p>
                </section>
            @endforeach
        </div>
    </div>

    <!-- Quick-Save Snippet Modal -->
    <div
        x-show="snippetModalOpen"
        x-transition
        style="display: none;"
        @click.self="snippetModalOpen = false"
        class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div class="w-full max-w-md rounded-2xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-6 space-y-4 shadow-xl">
            <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ __('workspace_save_snippet') }}</h2>
            <div>
                <label for="snippet_title_input" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                    {{ __('workspace_snippet_title_label') }}
                </label>
                <input
                    id="snippet_title_input"
                    type="text"
                    x-model="newSnippetTitle"
                    class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-base px-4 py-2.5"
                />
            </div>
            <div class="flex items-center justify-end gap-2">
                <button type="button" @click="snippetModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold cursor-pointer">
                    {{ __('workspace_snippet_cancel_btn') }}
                </button>
                <button type="button" @click="saveNewSnippet()" :disabled="!newSnippetTitle.trim()" class="px-4 py-2 rounded-xl bg-clinical-blue text-white text-sm font-bold disabled:opacity-40 cursor-pointer">
                    {{ __('workspace_snippet_save_btn') }}
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function doctorWorkspace(config) {
    return {
        draftUrl: config.draftUrl,
        snippetsUrl: config.snippetsUrl,
        snippetStoreUrl: config.snippetStoreUrl,
        snippetDeleteBase: config.snippetDeleteBase,
        csrfToken: config.csrfToken,
        isLocked: config.isLocked,
        language: config.language,
        fields: config.fields,
        files: config.files || [],
        snippets: config.snippets || [],
        labels: config.labels,
        activeFile: (config.files && config.files.length > 0) ? config.files[0] : null,
        zoom: 1,
        rotation: 0,
        isFullscreen: false,
        saveState: 'saved',
        savedAt: config.initialSavedAt || '',
        debounceTimer: null,
        periodicTimer: null,
        previewOpen: false,
        snippetModalOpen: false,
        snippetTargetSection: 'plain_summary',
        newSnippetTitle: '',

        init() {
            this.$nextTick(() => {
                Object.keys(this.fields).forEach((key) => {
                    const el = this.$refs['ta_' + key];
                    if (el) this.autoResize(el);
                });
            });
        },

        get saveStatusText() {
            if (this.saveState === 'saving') return this.labels.saving;
            if (this.saveState === 'unsaved') return this.labels.unsaved;
            if (this.saveState === 'error') return this.labels.saveError;
            return this.savedAt ? `${this.labels.savedAt} ${this.savedAt}` : this.labels.savedAt;
        },

        get allSectionsComplete() {
            return Object.values(this.fields).every((val) => String(val || '').trim().length > 0);
        },

        wordCount(text) {
            const cleaned = String(text || '').trim();
            return cleaned ? cleaned.split(/\s+/).length : 0;
        },

        autoResize(el) {
            el.style.height = 'auto';
            el.style.height = `${Math.max(el.scrollHeight, 110)}px`;
        },

        selectFile(file) {
            this.activeFile = file;
            this.resetView();
        },

        zoomIn() {
            this.zoom = Math.min(4, +(this.zoom + 0.25).toFixed(2));
        },

        zoomOut() {
            this.zoom = Math.max(0.5, +(this.zoom - 0.25).toFixed(2));
        },

        rotateCW() {
            this.rotation = (this.rotation + 90) % 360;
        },

        rotateCCW() {
            this.rotation = (this.rotation - 90 + 360) % 360;
        },

        resetView() {
            this.zoom = 1;
            this.rotation = 0;
            this.isFullscreen = false;
        },

        toggleFullscreen() {
            this.isFullscreen = !this.isFullscreen;
        },

        toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            try { localStorage.setItem('dr_theme', isDark ? 'dark' : 'light'); } catch (e) {}
        },

        switchLanguage(lang) {
            if (this.isLocked || this.language === lang) return;
            this.language = lang;
            this.onFieldInput();
        },

        onFieldInput() {
            if (this.isLocked) return;
            this.saveState = 'unsaved';

            clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => this.saveDraft(), 3000);

            if (!this.periodicTimer) {
                this.periodicTimer = setTimeout(() => {
                    this.periodicTimer = null;
                    if (this.saveState === 'unsaved') {
                        this.saveDraft();
                    }
                }, 20000);
            }
        },

        handleKeydown(event) {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
                event.preventDefault();
                if (!this.isLocked) {
                    this.saveDraft();
                }
            }
        },

        async saveDraft() {
            if (this.isLocked) return;
            clearTimeout(this.debounceTimer);
            this.debounceTimer = null;
            this.saveState = 'saving';

            try {
                const response = await fetch(this.draftUrl, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                    body: JSON.stringify({
                        language: this.language,
                        ...this.fields,
                    }),
                });

                if (!response.ok) {
                    this.saveState = 'error';
                    return;
                }

                const data = await response.json();
                this.savedAt = data.saved_at || '';
                this.saveState = 'saved';
            } catch (e) {
                this.saveState = 'error';
            }
        },

        filteredSnippets(section) {
            return this.snippets.filter(
                (s) => s.language === this.language && (s.section === section || s.section === 'general')
            );
        },

        insertSnippet(section, content, textareaEl) {
            if (this.isLocked) return;
            const current = String(this.fields[section] || '');
            if (textareaEl && typeof textareaEl.selectionStart === 'number') {
                const start = textareaEl.selectionStart;
                const end = textareaEl.selectionEnd;
                const prefix = start > 0 && current[start - 1] !== '\n' ? '\n' : '';
                this.fields[section] = current.slice(0, start) + prefix + content + current.slice(end);
            } else {
                this.fields[section] = current ? `${current}\n${content}` : content;
            }
            this.$nextTick(() => {
                if (textareaEl) this.autoResize(textareaEl);
            });
            this.onFieldInput();
            this.saveDraft();
        },

        openSnippetModal(section) {
            this.snippetTargetSection = section;
            this.newSnippetTitle = '';
            this.snippetModalOpen = true;
        },

        async saveNewSnippet() {
            const content = String(this.fields[this.snippetTargetSection] || '').trim();
            const title = this.newSnippetTitle.trim();
            if (!content || !title) return;

            const response = await fetch(this.snippetStoreUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken,
                },
                body: JSON.stringify({
                    section: this.snippetTargetSection,
                    language: this.language,
                    title,
                    content,
                }),
            });

            if (response.ok) {
                const data = await response.json();
                this.snippets.push(data.snippet);
                this.snippetModalOpen = false;
                this.newSnippetTitle = '';
            }
        },

        async deleteSnippet(id) {
            const response = await fetch(`${this.snippetDeleteBase}/${id}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken,
                },
            });

            if (response.ok) {
                this.snippets = this.snippets.filter((s) => s.id !== id);
            }
        },
    };
}
</script>
</body>
</html>
