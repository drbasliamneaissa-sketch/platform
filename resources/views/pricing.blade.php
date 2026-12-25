@extends('layouts.app')

@section('content')
<section class="py-16 lg:py-24 bg-slate-50 dark:bg-navy-950 min-h-[70vh]">
    <div class="max-w-7xl mx-auto px-6">
        <div class="max-w-3xl mx-auto text-center">
            <h1 class="text-3xl sm:text-5xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                {{ __('pricing_title') }}
            </h1>
            <p class="mt-4 text-lg md:text-xl text-slate-600 dark:text-slate-300 leading-relaxed">
                {{ __('pricing_subtitle') }}
            </p>
        </div>

        @if (session('status'))
            <div class="mt-8 max-w-3xl mx-auto rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-5 text-base font-medium text-amber-900 dark:text-amber-200 text-center">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-8 max-w-3xl mx-auto rounded-2xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 p-5 text-base text-red-700 dark:text-red-300">
                <ul class="list-disc ps-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($eligibleCase)
            <div class="mt-14 grid grid-cols-1 lg:grid-cols-3 gap-8 items-stretch">
                @foreach ($plans as $plan)
                    @php
                        $isRecommended = $plan->slug === 'video-consultation';
                    @endphp
                    <article class="rounded-3xl p-8 flex flex-col justify-between bg-white dark:bg-navy-900 border {{ $isRecommended ? 'border-2 border-clinical-sky shadow-lg' : 'border-slate-200 dark:border-slate-800 shadow-sm' }}">
                        <div>
                            <h2 class="text-2xl font-bold text-slate-900 dark:text-white">
                                {{ $plan->localizedName($locale) }}
                            </h2>

                            <div class="mt-4 space-y-1" dir="ltr">
                                <p class="text-3xl font-extrabold text-slate-900 dark:text-white">
                                    {{ number_format($plan->price_dzd) }} DZD
                                </p>
                                <p class="text-lg font-semibold text-clinical-teal">
                                    {{ $plan->formattedEur() }} / {{ $plan->formattedUsd() }} USD
                                </p>
                            </div>

                            <p class="mt-4 text-lg text-slate-600 dark:text-slate-300 leading-relaxed">
                                {{ $plan->localizedDescription($locale) }}
                            </p>

                            <ul class="mt-6 space-y-3 text-base sm:text-lg text-slate-700 dark:text-slate-300">
                                @foreach ($plan->localizedFeatures($locale) as $feature)
                                    <li class="flex items-start gap-2.5">
                                        <svg class="w-5 h-5 text-clinical-teal shrink-0 mt-1" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="mt-8 pt-6 border-t border-slate-200 dark:border-slate-800 space-y-3">
                            <form method="POST" action="{{ route('cases.checkout', $eligibleCase) }}">
                                @csrf
                                <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                <input type="hidden" name="provider" value="chargily">
                                <input type="hidden" name="currency" value="DZD">
                                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-base transition-colors cursor-pointer">
                                    {{ __('pricing_pay_chargily') }}
                                </button>
                            </form>

                            <div class="grid grid-cols-2 gap-2.5">
                                <form method="POST" action="{{ route('cases.checkout', $eligibleCase) }}">
                                    @csrf
                                    <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                    <input type="hidden" name="provider" value="stripe">
                                    <input type="hidden" name="currency" value="EUR">
                                    <button type="submit" class="w-full py-3 px-3 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-sm sm:text-base transition-colors cursor-pointer">
                                        {{ __('pricing_pay_stripe_eur') }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('cases.checkout', $eligibleCase) }}">
                                    @csrf
                                    <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                    <input type="hidden" name="provider" value="paypal">
                                    <input type="hidden" name="currency" value="USD">
                                    <button type="submit" class="w-full py-3 px-3 rounded-xl border border-slate-300 dark:border-slate-700 hover:border-clinical-sky text-slate-900 dark:text-white font-bold text-sm sm:text-base transition-colors cursor-pointer">
                                        {{ __('pricing_pay_paypal_usd') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="mt-12 max-w-2xl mx-auto rounded-3xl bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 p-8 text-center space-y-4">
                <p class="text-lg text-slate-700 dark:text-slate-300">{{ __('portal_triage_before_payment') }}</p>
                <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-base transition-colors">
                    {{ __('nav_portal') }}
                </a>
            </div>
        @endif
    </div>
</section>
@endsection
