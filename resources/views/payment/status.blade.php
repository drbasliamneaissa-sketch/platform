@extends('layouts.app')

@section('content')
<section class="py-24 px-4 sm:px-6 lg:px-8">
    <div class="max-w-2xl mx-auto rounded-3xl p-8 sm:p-12 border bg-white dark:bg-navy-900 border-slate-200 dark:border-slate-800 text-center space-y-6 shadow-md">
        @if ($status === 'success')
            <div class="w-16 h-16 mx-auto rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-600 flex items-center justify-center text-3xl font-bold" aria-hidden="true">&#10003;</div>
            <h1 class="text-3xl font-extrabold text-slate-900 dark:text-white">{{ __('pay_success_title') }}</h1>
            <p class="text-xl text-slate-600 dark:text-slate-300 leading-relaxed">{{ __('pay_success_body') }}</p>
        @else
            <div class="w-16 h-16 mx-auto rounded-full bg-amber-100 dark:bg-amber-950 text-amber-600 flex items-center justify-center text-3xl font-bold" aria-hidden="true">!</div>
            <h1 class="text-3xl font-extrabold text-slate-900 dark:text-white">{{ __('pay_cancel_title') }}</h1>
            <p class="text-xl text-slate-600 dark:text-slate-300 leading-relaxed">{{ __('pay_cancel_body') }}</p>
        @endif

        @if (!empty($reference))
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-navy-950 border border-slate-200 dark:border-slate-800">
                <span class="text-base text-slate-500 dark:text-slate-400">{{ __('pay_ref_label') }}</span>
                <strong class="block text-2xl font-mono text-clinical-primary dark:text-sky-400 mt-1" dir="ltr">{{ $reference }}</strong>
            </div>
        @endif

        <div class="pt-4 flex flex-col sm:flex-row items-center justify-center gap-4">
            <a href="{{ config('services.medical_desk.whatsapp_url') }}" target="_blank" rel="noopener noreferrer" class="px-6 py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-lg">
                WhatsApp Medical Desk
            </a>
            <a href="{{ route("home.{$locale}") }}" class="px-6 py-3.5 rounded-xl border-2 border-slate-200 dark:border-slate-700 font-bold text-lg text-slate-900 dark:text-white">
                {{ __('pay_back_home') }}
            </a>
        </div>
    </div>
</section>
@endsection
