<x-app-layout>
    <section class="py-16 sm:py-24 px-6 bg-slate-50 dark:bg-navy-950 min-h-[calc(100vh-14rem)] flex items-center justify-center">
        <div class="w-full max-w-lg bg-white dark:bg-navy-900 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-sm p-8 sm:p-10 text-lg leading-relaxed">
            {{ $slot }}
        </div>
    </section>
</x-app-layout>
