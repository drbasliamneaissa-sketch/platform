<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white">{{ __('auth_register_title') }}</h1>
        <p class="mt-2 text-lg text-slate-600 dark:text-slate-300">{{ __('auth_register_subtitle') }}</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <div>
            <label for="name" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('form_name') }}</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3 focus:border-clinical-sky focus:ring-clinical-sky" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <label for="email" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('form_email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username" dir="ltr" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3 focus:border-clinical-sky focus:ring-clinical-sky text-start" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label for="phone" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('form_phone') }}</label>
            <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" dir="ltr" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3 focus:border-clinical-sky focus:ring-clinical-sky text-start" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('auth_password') }}</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3 focus:border-clinical-sky focus:ring-clinical-sky" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <label for="password_confirmation" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('auth_confirm_password') }}</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3 focus:border-clinical-sky focus:ring-clinical-sky" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors shadow-sm cursor-pointer">
            {{ __('auth_register') }}
        </button>

        <p class="pt-2 text-center text-base text-slate-600 dark:text-slate-400">
            <a href="{{ route('login') }}" class="font-semibold text-clinical-primary dark:text-sky-400 hover:underline">
                {{ __('auth_already_registered') }}
            </a>
        </p>
    </form>
</x-guest-layout>
