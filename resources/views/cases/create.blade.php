@extends('layouts.app')

@section('content')
<section class="py-12 lg:py-16 bg-slate-50 dark:bg-navy-950 min-h-[75vh]">
    <div class="max-w-3xl mx-auto px-6">
        <div class="mb-8">
            <a href="{{ route('dashboard') }}" class="text-base font-semibold text-clinical-primary dark:text-sky-400 hover:underline">
                &larr; {{ __('portal_title') }}
            </a>
            <h1 class="mt-3 text-3xl font-extrabold text-slate-900 dark:text-white">{{ __('portal_new_case_btn') }}</h1>
            @if ($activeSubscription?->plan)
                <p class="mt-1 text-lg text-slate-600 dark:text-slate-300">
                    {{ $activeSubscription->plan->localizedName($locale) }}
                </p>
            @else
                <p class="mt-1 text-lg text-slate-600 dark:text-slate-300">
                    {{ __('portal_draft_subtitle') }}
                </p>
            @endif
        </div>

        <form method="POST" action="{{ route('cases.store') }}" enctype="multipart/form-data" x-data="{ privacy: false, disclaimer: false }" class="rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-8 space-y-6 shadow-sm">
            @csrf

            <div>
                <label for="anatomical_region" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">
                    {{ __('case_region') }}
                </label>
                <select
                    id="anatomical_region"
                    name="anatomical_region"
                    required
                    class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3"
                >
                    @foreach (\App\Models\MedicalCase::ANATOMICAL_REGIONS as $region)
                        <option value="{{ $region }}" @selected(old('anatomical_region') === $region)>
                            {{ __('region_' . \Illuminate\Support\Str::slug($region, '_')) }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('anatomical_region')" class="mt-2" />
            </div>

            <div>
                <label for="clinical_summary" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">
                    {{ __('case_summary') }}
                </label>
                <textarea
                    id="clinical_summary"
                    name="clinical_summary"
                    rows="5"
                    required
                    class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3"
                >{{ old('clinical_summary') }}</textarea>
                <x-input-error :messages="$errors->get('clinical_summary')" class="mt-2" />
            </div>

            <div>
                <label for="medical_file" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-2">
                    {{ __('case_file_label') }}
                </label>
                <input
                    id="medical_file"
                    name="medical_file"
                    type="file"
                    accept=".zip,.pdf,.jpg,.jpeg,.png"
                    class="block w-full text-base text-slate-700 dark:text-slate-300 file:me-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-base file:font-semibold file:bg-clinical-blue file:text-white hover:file:bg-clinical-primary cursor-pointer"
                />
                <x-input-error :messages="$errors->get('medical_file')" class="mt-2" />
            </div>

            @include('partials.clinical-consent-gate', ['prefix' => 'create_case'])

            <button
                type="submit"
                :disabled="!(privacy && disclaimer)"
                :class="!(privacy && disclaimer) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-clinical-primary cursor-pointer'"
                class="w-full py-4 px-6 rounded-xl bg-clinical-blue text-white font-bold text-lg transition-colors shadow-sm"
            >
                {{ __('case_submit_btn') }}
            </button>
        </form>
    </div>
</section>
@endsection
