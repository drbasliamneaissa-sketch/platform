<!doctype html>
<html lang="{{ $locale ?? 'fr' }}" dir="{{ ($locale ?? 'fr') === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
    <title>Platform Admin — Multi-Tenant SaaS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 dark:bg-navy-950 dark:text-slate-100 antialiased">

    <header class="border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-navy-900">
        <div class="max-w-7xl mx-auto px-6 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-lg bg-slate-900 dark:bg-white text-white dark:text-navy-950 flex items-center justify-center font-bold text-xs">SA</span>
                <div>
                    <h1 class="text-base font-bold leading-tight">Platform Admin</h1>
                    <p class="text-xs text-slate-500">Fixed SaaS subscriptions · Zero commission per dossier</p>
                </div>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <a href="{{ route('platform.admin.doctors.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-white text-white dark:text-navy-950 text-xs font-bold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Add Doctor</span>
                </a>
                <a href="{{ route('doctor.cases.index') }}" class="text-slate-600 dark:text-slate-300 hover:underline">Doctor Workspace</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-slate-600 dark:text-slate-300 hover:text-slate-900 cursor-pointer">Logout</button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-6 py-8 space-y-6">
        @if (session('status'))
            <div class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 px-4 py-3 text-sm font-semibold">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ $errors->first() }}
            </div>
        @endif

        <section class="space-y-4">
            @foreach ($doctors as $doctor)
                <article class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-navy-900 p-6 space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h2 class="text-lg font-bold">{{ $doctor->full_name }}</h2>
                                <span class="font-mono text-xs px-2 py-0.5 rounded bg-slate-100 dark:bg-navy-950 border border-slate-200 dark:border-slate-700">{{ $doctor->slug }}</span>
                                <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full border {{ $doctor->hasActiveSubscription() ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300' : 'border-slate-300 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-navy-950 dark:text-slate-300' }}">
                                    {{ $doctor->subscription_status }} · {{ $doctor->is_active ? 'active' : 'disabled' }}
                                </span>
                            </div>
                            <p class="text-sm text-slate-600 dark:text-slate-400">
                                {{ $doctor->specialty }} · N° d'Ordre: <span class="font-mono">{{ $doctor->order_number }}</span> · {{ $doctor->clinicLocation() }}
                            </p>
                            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                @foreach ($doctor->specialtiesList() as $spec)
                                    <span class="text-[11px] font-medium px-2 py-0.5 rounded bg-slate-100 dark:bg-navy-950 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300">{{ $spec }}</span>
                                @endforeach
                            </div>
                            <p class="text-xs text-slate-500 pt-1">
                                Dossiers (usage indicator): <strong>{{ $doctor->cases_count }}</strong> ·
                                SLA: <strong>{{ $doctor->default_sla_hours }}h</strong> ·
                                Retention: <strong>{{ $doctor->purge_days }}d</strong> ·
                                Subscription ends: <span class="font-mono">{{ $doctor->subscription_ends_at ? $doctor->subscription_ends_at->format('Y-m-d') : 'Unlimited' }}</span>
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('platform.admin.doctors.edit', $doctor) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-bold hover:bg-slate-100 dark:hover:bg-navy-800">
                                Edit Doctor
                            </a>
                            <form method="POST" action="{{ route('platform.admin.doctors.toggle', $doctor) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-bold hover:bg-slate-100 dark:hover:bg-navy-800 cursor-pointer">
                                    {{ $doctor->is_active ? 'Disable Tenant' : 'Enable Tenant' }}
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Manual Status Update -->
                    <form method="POST" action="{{ route('platform.admin.doctors.status', $doctor) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end text-sm">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
                            <select name="subscription_status" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm">
                                @foreach ($statuses as $st)
                                    <option value="{{ $st }}" @selected($doctor->subscription_status === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Expires At</label>
                            <input type="date" name="subscription_ends_at" value="{{ $doctor->subscription_ends_at?->format('Y-m-d') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-950 text-sm" />
                        </div>
                        <div>
                            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 dark:bg-white text-white dark:text-navy-950 text-xs font-bold cursor-pointer">
                                Update Status
                            </button>
                        </div>
                    </form>

                    <!-- Log / Renew Fixed SaaS Subscription -->
                    <details class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-navy-950 p-4">
                        <summary class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 cursor-pointer">
                            Add / Renew Manual SaaS Subscription ({{ $doctor->platformSubscriptions->count() }} recent)
                        </summary>

                        <form method="POST" action="{{ route('platform.admin.doctors.subscriptions.store', $doctor) }}" class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                            @csrf
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1">Plan Name</label>
                                <input type="text" name="plan_name" value="pro" required class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-xs" />
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1">Cycle</label>
                                <select name="billing_cycle" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-xs">
                                    @foreach ($billingCycles as $cycle)
                                        <option value="{{ $cycle }}">{{ $cycle }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1">Fixed Amount</label>
                                <input type="number" name="amount" min="0" value="15000" required class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-xs" />
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1">Currency</label>
                                <input type="text" name="currency" value="DZD" required class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-xs" />
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1">Status</label>
                                <select name="status" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-xs">
                                    @foreach ($subStatuses as $sst)
                                        <option value="{{ $sst }}">{{ $sst }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1">Starts At</label>
                                <input type="date" name="starts_at" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-xs" />
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-500 mb-1">Ends At</label>
                                <input type="date" name="ends_at" value="{{ now()->addMonth()->format('Y-m-d') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-xs" />
                            </div>
                            <div class="flex items-end">
                                <button type="submit" class="w-full px-3 py-2 rounded-lg bg-slate-900 dark:bg-white text-white dark:text-navy-950 font-bold cursor-pointer">
                                    Save Subscription
                                </button>
                            </div>
                            <div class="sm:col-span-2 lg:col-span-4">
                                <input type="text" name="notes" placeholder="Payment reference / invoice note (optional)" class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-navy-900 text-xs" />
                            </div>
                        </form>

                        @if ($doctor->platformSubscriptions->isNotEmpty())
                            <table class="mt-4 w-full text-xs text-start border-t border-slate-200 dark:border-slate-800">
                                <thead class="text-slate-500">
                                    <tr>
                                        <th class="py-2 text-start">Plan</th>
                                        <th class="py-2 text-start">Cycle</th>
                                        <th class="py-2 text-start">Amount</th>
                                        <th class="py-2 text-start">Status</th>
                                        <th class="py-2 text-start">Period</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                    @foreach ($doctor->platformSubscriptions as $sub)
                                        <tr>
                                            <td class="py-2 font-semibold">{{ $sub->plan_name }}</td>
                                            <td class="py-2">{{ $sub->billing_cycle }}</td>
                                            <td class="py-2 font-mono">{{ number_format($sub->amount) }} {{ $sub->currency }}</td>
                                            <td class="py-2">{{ $sub->status }}</td>
                                            <td class="py-2 font-mono">{{ $sub->starts_at?->format('Y-m-d') }} → {{ $sub->ends_at?->format('Y-m-d') ?? '∞' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </details>
                </article>
            @endforeach
        </section>
    </main>

</body>
</html>
