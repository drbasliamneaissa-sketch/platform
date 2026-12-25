<x-guest-layout>
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf
        <div>
            <label for="password" class="block text-base font-semibold text-slate-800 dark:text-slate-200 mb-1.5">{{ __('auth_password') }}</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-slate-900 dark:text-white text-lg px-4 py-3" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-clinical-blue hover:bg-clinical-primary text-white font-bold text-lg transition-colors cursor-pointer">
            {{ __('auth_login') }}
        </button>
    </form>
</x-guest-layout>
