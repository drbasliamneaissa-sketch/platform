<!doctype html>
<html lang="{{ $locale ?? 'fr' }}" dir="{{ ($locale ?? 'fr') === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
    <title>Service Unavailable — 503</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 dark:bg-navy-950 text-slate-900 dark:text-slate-100 antialiased flex items-center justify-center p-6">
    <main class="w-full max-w-lg rounded-3xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-navy-900 p-8 space-y-4 text-center">
        <div class="mx-auto w-12 h-12 rounded-2xl bg-slate-100 dark:bg-navy-950 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-700 dark:text-slate-300">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
        </div>
        <h1 class="text-xl font-extrabold">
            {{ ($locale ?? 'fr') === 'ar' ? 'هذه البوابة غير متاحة مؤقتاً' : 'Cet espace médical est temporairement indisponible' }}
        </h1>
        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
            {{ ($locale ?? 'fr') === 'ar'
                ? 'تم تعليق هذا النطاق الفرعي مؤقتاً. تبقى جميع التقارير الطبية الموقعة مسبقاً قابلة للتحقق عبر رمز QR الخاص بها.'
                : 'Ce sous-domaine est temporairement suspendu ou son abonnement a expiré. Les rapports déjà émis restent vérifiables via leur code QR officiel.' }}
        </p>
        <p class="text-xs font-mono text-slate-400">HTTP 503 · {{ $doctor->slug ?? '' }}</p>
    </main>
</body>
</html>
