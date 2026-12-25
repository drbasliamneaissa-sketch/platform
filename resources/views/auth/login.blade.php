<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">{{ __('auth_login_title') }}</h1>
        <p class="mt-2 text-lg text-slate-600 dark:text-slate-300">{{ __('auth_login_subtitle') }}</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('form_email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" dir="ltr" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3 focus:border-clinical-sky focus:ring-clinical-sky text-start" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('auth_password') }}</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3 focus:border-clinical-sky focus:ring-clinical-sky" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between gap-4">
            <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer">
                <input id="remember_me" type="checkbox" name="remember" class="rounded border-slate-300 dark:border-slate-700 text-clinical-blue focus:ring-clinical-sky">
                <span class="text-base text-slate-600 dark:text-slate-300">{{ __('auth_remember') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-base font-medium text-clinical-primary dark:text-sky-400 hover:underline" href="{{ route('password.request') }}">
                    {{ __('auth_forgot_link') }}
                </a>
            @endif
        </div>

        <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors shadow-sm cursor-pointer">
            {{ __('auth_login') }}
        </button>

        <p class="pt-2 text-center text-base text-slate-600 dark:text-slate-400">
            <a href="{{ route('register') }}" class="font-semibold text-clinical-primary dark:text-sky-400 hover:underline">
                {{ __('auth_no_account') }}
            </a>
        </p>
    </form>
</x-guest-layout>
