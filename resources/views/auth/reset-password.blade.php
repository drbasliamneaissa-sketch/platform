<x-guest-layout>
    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('form_email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" dir="ltr" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3 text-start" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('auth_password') }}</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <label for="password_confirmation" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('auth_confirm_password') }}</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors cursor-pointer">
            {{ __('auth_forgot_title') }}
        </button>
    </form>
</x-guest-layout>
