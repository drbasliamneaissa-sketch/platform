<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\PlatformSubscription;
use App\Services\DoctorProvisioningService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlatformAdminController extends Controller
{
    public function index(): View
    {
        $doctors = Doctor::query()
            ->with(['platformSubscriptions' => fn ($q) => $q->limit(5)])
            ->orderBy('id')
            ->get()
            ->map(function (Doctor $doctor): Doctor {
                // Usage indicator only (never used for commission or fee sharing)
                $doctor->setAttribute(
                    'cases_count',
                    MedicalCase::forDoctor($doctor)->count()
                );

                return $doctor;
            });

        return view('admin-platform.index', [
            'doctors' => $doctors,
            'statuses' => Doctor::SUBSCRIPTION_STATUSES,
            'subStatuses' => PlatformSubscription::STATUSES,
            'billingCycles' => PlatformSubscription::BILLING_CYCLES,
            'locale' => app()->getLocale(),
        ]);
    }

    public function create(): View
    {
        return view('admin-platform.form', [
            'doctor' => null,
            'statuses' => Doctor::SUBSCRIPTION_STATUSES,
            'billingCycles' => PlatformSubscription::BILLING_CYCLES,
            'locale' => app()->getLocale(),
        ]);
    }

    public function store(Request $request, DoctorProvisioningService $provisioning): RedirectResponse
    {
        $validated = $request->validate([
            'slug' => [
                'required',
                'string',
                'max:64',
                'alpha_dash:ascii',
                Rule::unique('doctors', 'slug'),
                Rule::notIn(config('tenancy.reserved_subdomains', [])),
            ],
            'full_name' => ['required', 'string', 'max:255'],
            'full_name_ar' => ['nullable', 'string', 'max:255'],
            'specialty' => ['required', 'string', 'max:255'],
            'specialty_ar' => ['nullable', 'string', 'max:255'],
            'specialties_input' => ['nullable', 'string', 'max:1000'],
            'intake_topics_input' => ['nullable', 'string', 'max:2000'],
            'order_number' => ['required', 'string', 'max:64'],
            'clinic_name' => ['required', 'string', 'max:255'],
            'clinic_city' => ['required', 'string', 'max:255'],
            'clinic_country' => ['required', 'string', 'max:10'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'whatsapp_url' => ['nullable', 'url', 'max:255'],
            'brand_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            'locales_allowed' => ['required', 'array', 'min:1'],
            'locales_allowed.*' => ['string', Rule::in(['fr', 'ar', 'en'])],
            'purge_days' => ['required', 'integer', 'min:1', 'max:365'],
            'default_sla_hours' => ['required', 'integer', 'min:12', 'max:720'],
            'subscription_status' => ['required', 'string', Rule::in(Doctor::SUBSCRIPTION_STATUSES)],
            'subscription_ends_at' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'signature' => ['nullable', 'file', 'mimes:png', 'max:2048'],
            // Initial doctor account
            'doctor_account_email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'doctor_account_password' => ['required', 'string', 'min:8'],
            // Optional assistant account
            'assistant_account_name' => ['nullable', 'string', 'max:255'],
            'assistant_account_email' => ['nullable', 'required_with:assistant_account_password', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'assistant_account_password' => ['nullable', 'required_with:assistant_account_email', 'string', 'min:8'],
            // Starter consultation plan base pricing (100% doctor revenue)
            'starter_price_dzd' => ['nullable', 'integer', 'min:100'],
            'starter_price_eur' => ['nullable', 'integer', 'min:1'],
            'starter_price_usd' => ['nullable', 'integer', 'min:1'],
            // Optional encrypted payment credentials
            'chargily_mode' => ['nullable', 'string', Rule::in(['test', 'live'])],
            'chargily_base_url' => ['nullable', 'url', 'max:255'],
            'chargily_public_key' => ['nullable', 'string', 'max:1000'],
            'chargily_secret_key' => ['nullable', 'string', 'max:1000'],
            'stripe_key' => ['nullable', 'string', 'max:1000'],
            'stripe_secret' => ['nullable', 'string', 'max:1000'],
            'stripe_webhook_secret' => ['nullable', 'string', 'max:1000'],
            'paypal_mode' => ['nullable', 'string', Rule::in(['sandbox', 'live'])],
            'paypal_base_url' => ['nullable', 'url', 'max:255'],
            'paypal_client_id' => ['nullable', 'string', 'max:1000'],
            'paypal_secret' => ['nullable', 'string', 'max:1000'],
            'paypal_webhook_id' => ['nullable', 'string', 'max:1000'],
            // Optional initial fixed SaaS subscription (zero commission)
            'saas_plan_name' => ['nullable', 'string', 'max:64'],
            'saas_billing_cycle' => ['nullable', 'string', Rule::in(PlatformSubscription::BILLING_CYCLES)],
            'saas_amount' => ['nullable', 'integer', 'min:0'],
            'saas_currency' => ['nullable', 'string', 'max:10'],
        ]);

        $doctor = $provisioning->provision(
            $validated,
            $request->file('photo'),
            $request->file('signature'),
        );

        return redirect()
            ->route('platform.admin.index')
            ->with('status', "Doctor tenant {$doctor->full_name} ({$doctor->slug}) provisioned with workspace, starter plans, CMS, QR signing, and privacy controls.");
    }

    public function edit(Doctor $doctor): View
    {
        return view('admin-platform.form', [
            'doctor' => $doctor,
            'statuses' => Doctor::SUBSCRIPTION_STATUSES,
            'billingCycles' => PlatformSubscription::BILLING_CYCLES,
            'locale' => app()->getLocale(),
        ]);
    }

    public function update(Request $request, Doctor $doctor, DoctorProvisioningService $provisioning): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'full_name_ar' => ['nullable', 'string', 'max:255'],
            'specialty' => ['required', 'string', 'max:255'],
            'specialty_ar' => ['nullable', 'string', 'max:255'],
            'specialties_input' => ['nullable', 'string', 'max:1000'],
            'intake_topics_input' => ['nullable', 'string', 'max:2000'],
            'order_number' => ['required', 'string', 'max:64'],
            'clinic_name' => ['required', 'string', 'max:255'],
            'clinic_city' => ['required', 'string', 'max:255'],
            'clinic_country' => ['required', 'string', 'max:10'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'whatsapp_url' => ['nullable', 'url', 'max:255'],
            'brand_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            'locales_allowed' => ['required', 'array', 'min:1'],
            'locales_allowed.*' => ['string', Rule::in(['fr', 'ar', 'en'])],
            'purge_days' => ['required', 'integer', 'min:1', 'max:365'],
            'default_sla_hours' => ['required', 'integer', 'min:12', 'max:720'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'signature' => ['nullable', 'file', 'mimes:png', 'max:2048'],
            'chargily_mode' => ['nullable', 'string', Rule::in(['test', 'live'])],
            'chargily_base_url' => ['nullable', 'url', 'max:255'],
            'chargily_public_key' => ['nullable', 'string', 'max:1000'],
            'chargily_secret_key' => ['nullable', 'string', 'max:1000'],
            'stripe_key' => ['nullable', 'string', 'max:1000'],
            'stripe_secret' => ['nullable', 'string', 'max:1000'],
            'stripe_webhook_secret' => ['nullable', 'string', 'max:1000'],
            'paypal_mode' => ['nullable', 'string', Rule::in(['sandbox', 'live'])],
            'paypal_base_url' => ['nullable', 'url', 'max:255'],
            'paypal_client_id' => ['nullable', 'string', 'max:1000'],
            'paypal_secret' => ['nullable', 'string', 'max:1000'],
            'paypal_webhook_id' => ['nullable', 'string', 'max:1000'],
        ]);

        $provisioning->update(
            $doctor,
            $validated,
            $request->file('photo'),
            $request->file('signature'),
        );

        return redirect()
            ->route('platform.admin.index')
            ->with('status', "Doctor tenant {$doctor->slug} updated.");
    }

    public function toggleActive(Doctor $doctor): RedirectResponse
    {
        $doctor->update(['is_active' => ! $doctor->is_active]);

        return redirect()
            ->route('platform.admin.index')
            ->with('status', "Tenant {$doctor->slug} active state updated to ".($doctor->is_active ? 'active' : 'inactive').'.');
    }

    public function updateStatus(Request $request, Doctor $doctor): RedirectResponse
    {
        $validated = $request->validate([
            'subscription_status' => ['required', 'string', Rule::in(Doctor::SUBSCRIPTION_STATUSES)],
            'subscription_ends_at' => ['nullable', 'date'],
        ]);

        $doctor->update([
            'subscription_status' => $validated['subscription_status'],
            'subscription_ends_at' => $validated['subscription_ends_at'] ?? null,
        ]);

        return redirect()
            ->route('platform.admin.index')
            ->with('status', "Subscription status updated for {$doctor->slug}.");
    }

    public function storeSubscription(Request $request, Doctor $doctor): RedirectResponse
    {
        $validated = $request->validate([
            'plan_name' => ['required', 'string', 'max:64'],
            'billing_cycle' => ['required', 'string', Rule::in(PlatformSubscription::BILLING_CYCLES)],
            'amount' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'max:10'],
            'status' => ['required', 'string', Rule::in(PlatformSubscription::STATUSES)],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $subscription = $doctor->platformSubscriptions()->create([
            'plan_name' => trim($validated['plan_name']),
            'billing_cycle' => $validated['billing_cycle'],
            'amount' => (int) $validated['amount'],
            'currency' => strtoupper(trim($validated['currency'])),
            'status' => $validated['status'],
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] ?? null,
            'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
        ]);

        $mappedDoctorStatus = match ($subscription->status) {
            PlatformSubscription::STATUS_ACTIVE => Doctor::SUB_ACTIVE,
            PlatformSubscription::STATUS_PAST_DUE => Doctor::SUB_PAST_DUE,
            PlatformSubscription::STATUS_CANCELLED => Doctor::SUB_CANCELLED,
            default => Doctor::SUB_SUSPENDED,
        };

        $doctor->update([
            'subscription_status' => $mappedDoctorStatus,
            'subscription_ends_at' => $subscription->ends_at,
        ]);

        return redirect()
            ->route('platform.admin.index')
            ->with('status', "SaaS subscription logged for {$doctor->slug}.");
    }
}
