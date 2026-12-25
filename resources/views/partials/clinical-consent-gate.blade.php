@php
    $idPrefix = $prefix ?? 'consent';
@endphp

<!-- Non-Emergency Alert Banner -->
<div role="alert" class="rounded-2xl border border-slate-300 dark:border-slate-700 bg-slate-100/80 dark:bg-navy-950 p-4 sm:p-5 flex items-start gap-3.5 text-slate-800 dark:text-slate-200">
    <svg class="w-6 h-6 shrink-0 mt-0.5 text-slate-700 dark:text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
    </svg>
    <p class="text-sm sm:text-base font-medium leading-relaxed">
        {{ __('emergency_banner_alert') }}
    </p>
</div>

<!-- Required Legal Consent & Triage Checkboxes (Unchecked by Default) -->
<div class="space-y-3 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-navy-950/70 p-4 sm:p-5">
    <label for="{{ $idPrefix }}_privacy_consent" class="flex items-start gap-3 cursor-pointer">
        <input
            id="{{ $idPrefix }}_privacy_consent"
            name="privacy_consent"
            type="checkbox"
            value="1"
            x-model="privacy"
            required
            class="mt-1 h-5 w-5 rounded border-slate-400 dark:border-slate-600 text-clinical-blue focus:ring-clinical-sky shrink-0"
        />
        <span class="text-sm sm:text-base text-slate-700 dark:text-slate-300 leading-relaxed">
            {{ __('privacy_consent_label') }}
        </span>
    </label>

    <label for="{{ $idPrefix }}_triage_disclaimer" class="flex items-start gap-3 cursor-pointer">
        <input
            id="{{ $idPrefix }}_triage_disclaimer"
            name="triage_disclaimer"
            type="checkbox"
            value="1"
            x-model="disclaimer"
            required
            class="mt-1 h-5 w-5 rounded border-slate-400 dark:border-slate-600 text-clinical-blue focus:ring-clinical-sky shrink-0"
        />
        <span class="text-sm sm:text-base text-slate-700 dark:text-slate-300 leading-relaxed">
            {{ __('triage_disclaimer_label') }}
        </span>
    </label>

    <x-input-error :messages="$errors->get('privacy_consent')" class="mt-1" />
    <x-input-error :messages="$errors->get('triage_disclaimer')" class="mt-1" />
</div>
