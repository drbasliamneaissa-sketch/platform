<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">{{ __('auth_forgot_title') }}</h1>
        <p class="mt-2 text-lg text-slate-600 dark:text-slate-300">{{ __('auth_forgot_subtitle') }}</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('form_email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus dir="ltr" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3 focus:border-clinical-sky focus:ring-clinical-sky text-start" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors shadow-sm cursor-pointer">
            {{ __('auth_send_reset') }}
        </button>
    </form>
</x-guest-layout>
