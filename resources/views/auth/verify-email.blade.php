<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">{{ __('auth_verify_title') }}</h1>
        <p class="mt-2 text-lg text-slate-600 dark:text-slate-300">{{ __('auth_verify_subtitle') }}</p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-base font-medium text-emerald-700 dark:text-emerald-300">
            {{ __('auth_verification_sent') }}
        </div>
    @endif

    <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}" class="w-full sm:w-auto">
            @csrf
            <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-base transition-colors cursor-pointer">
                {{ __('auth_resend_verification') }}
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-base font-semibold text-slate-600 dark:text-slate-300 hover:underline cursor-pointer">
                {{ __('nav_logout') }}
            </button>
        </form>
    </div>
</x-guest-layout>
