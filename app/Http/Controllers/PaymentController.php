<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\Plan;
use App\Models\User;
use App\Services\Billing\BillingManager;
use App\Services\Billing\ChargilyBillingService;
use App\Services\Billing\StripeBillingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class PaymentController extends Controller
{
    /**
     * Initiate checkout strictly inside the authenticated portal for an eligible medical case.
     */
    public function checkoutCase(Request $request, MedicalCase $case, BillingManager $billingManager): RedirectResponse
    {
        Gate::authorize('pay', $case);

        $validated = $request->validate([
            'plan_id' => [
                'required',
                'integer',
                Rule::exists('plans', 'id')
                    ->where('is_active', true)
                    ->where('doctor_id', (int) $case->doctor_id),
            ],
            'provider' => ['required', 'string', Rule::in(['chargily', 'stripe', 'paypal'])],
            'currency' => ['nullable', 'string', Rule::in(['DZD', 'EUR', 'USD'])],
        ]);

        $plan = Plan::forDoctor((int) $case->doctor_id)->findOrFail($validated['plan_id']);
        $locale = app()->getLocale();
        $provider = $validated['provider'];
        $currency = $provider === 'chargily' ? 'DZD' : ($validated['currency'] ?? 'EUR');
        $reference = 'CASE-'.$case->id.'-'.strtoupper(Str::random(6));

        $successUrl = route('dashboard', ['payment' => 'success', 'ref' => $reference]);
        $cancelUrl = route('dashboard', ['payment' => 'cancelled', 'ref' => $reference]);

        if ($provider === 'paypal') {
            return $this->createCasePayPalOrder($request->user(), $case, $plan, $currency, $reference, $locale, $cancelUrl);
        }

        try {
            $checkoutUrl = $billingManager
                ->driver($provider)
                ->createCheckoutSession(
                    $request->user(),
                    $plan,
                    $currency,
                    $locale,
                    $successUrl,
                    $cancelUrl,
                    $case
                );

            return redirect()->away($checkoutUrl);
        } catch (Throwable $e) {
            return back()->withErrors(['payment' => __('payment_gateway_error')]);
        }
    }

    public function success(Request $request): View
    {
        return view('payment.status', [
            'status' => 'success',
            'reference' => (string) $request->query('ref', ''),
            'locale' => app()->getLocale(),
        ]);
    }

    public function cancel(Request $request): View
    {
        return view('payment.status', [
            'status' => 'cancel',
            'reference' => (string) $request->query('ref', ''),
            'locale' => app()->getLocale(),
        ]);
    }

    public function paypalReturn(Request $request): RedirectResponse
    {
        $orderId = (string) $request->query('token', '');
        $locale = in_array($request->query('locale'), ['fr', 'en', 'ar'], true)
            ? (string) $request->query('locale')
            : 'fr';
        $ref = (string) $request->query('ref', '');
        $caseId = (int) $request->query('case_id', 0);
        $planId = (int) $request->query('plan_id', 0);

        $successRoute = "payment.success.{$locale}";
        $cancelRoute = "payment.cancel.{$locale}";

        if ($orderId === '') {
            return redirect()->route($cancelRoute, ['ref' => $ref]);
        }

        $doctor = $caseId > 0 ? MedicalCase::withoutGlobalScope('doctor')->find($caseId)?->doctor : currentDoctor();
        $accessToken = $this->getPayPalAccessToken($doctor);
        if (! $accessToken) {
            return redirect()->route($cancelRoute, ['ref' => $ref]);
        }

        $baseUrl = rtrim($doctor ? $doctor->paypalConfig()['base_url'] : (string) config('services.paypal.base_url'), '/');
        $captureResponse = Http::withToken($accessToken)
            ->timeout(15)
            ->post("{$baseUrl}/v2/checkout/orders/{$orderId}/capture", (object) []);

        if ($captureResponse->successful() && $captureResponse->json('status') === 'COMPLETED') {
            $this->markPayPalCasePaid($caseId, $planId, $orderId, $captureResponse->json('purchase_units.0.custom_id'), $doctor);

            Log::info('PayPal consultation order captured', [
                'order_id' => $orderId,
                'reference' => $ref,
                'medical_case_id' => $caseId,
            ]);

            if ($request->user()) {
                return redirect()->route('dashboard', ['payment' => 'success', 'ref' => $ref]);
            }

            return redirect()->route($successRoute, ['ref' => $ref]);
        }

        return redirect()->route($cancelRoute, ['ref' => $ref]);
    }

    public function chargilyWebhook(Request $request, ChargilyBillingService $chargilyBilling): JsonResponse
    {
        if (! $chargilyBilling->handleWebhook($request)) {
            $signature = (string) $request->header('signature', '');
            $secret = (string) config('services.chargily.secret');

            if ($signature === '' || $secret === '') {
                return response()->json(['error' => 'Missing signature configuration'], 401);
            }

            return response()->json(['error' => 'Invalid signature'], 403);
        }

        return response()->json(['received' => true]);
    }

    public function stripeWebhook(Request $request, StripeBillingService $stripeBilling): JsonResponse
    {
        if (! $stripeBilling->handleWebhook($request)) {
            $sigHeader = (string) $request->header('Stripe-Signature', '');
            $webhookSecret = (string) config('services.stripe.webhook_secret');

            if ($sigHeader === '' || $webhookSecret === '') {
                return response()->json(['error' => 'Missing webhook signature'], 401);
            }

            return response()->json(['error' => 'Invalid signature'], 403);
        }

        return response()->json(['received' => true]);
    }

    public function paypalWebhook(Request $request): JsonResponse
    {
        $doctor = $this->resolvePayPalDoctor($request);
        if ($doctor === null) {
            return response()->json(['error' => 'Unable to resolve PayPal tenant'], 401);
        }

        $cfg = $doctor->paypalConfig();
        $webhookId = $cfg['webhook_id'];
        $accessToken = $this->getPayPalAccessToken($doctor);

        if ($webhookId === '' || ! $accessToken) {
            return response()->json(['error' => 'PayPal webhook verification unavailable'], 500);
        }

        $baseUrl = rtrim($cfg['base_url'], '/');

        $verifyResponse = Http::withToken($accessToken)
            ->timeout(15)
            ->post("{$baseUrl}/v1/notifications/verify-webhook-signature", [
                'auth_algo' => $request->header('PAYPAL-AUTH-ALGO'),
                'cert_url' => $request->header('PAYPAL-CERT-URL'),
                'transmission_id' => $request->header('PAYPAL-TRANSMISSION-ID'),
                'transmission_sig' => $request->header('PAYPAL-TRANSMISSION-SIG'),
                'transmission_time' => $request->header('PAYPAL-TRANSMISSION-TIME'),
                'webhook_id' => $webhookId,
                'webhook_event' => $request->json()->all(),
            ]);

        if (! $verifyResponse->successful() || $verifyResponse->json('verification_status') !== 'SUCCESS') {
            return response()->json(['error' => 'Invalid webhook signature'], 403);
        }

        if ($request->json('event_type') === 'PAYMENT.CAPTURE.COMPLETED') {
            $captureId = (string) $request->json('resource.id', '');
            $customId = $request->json('resource.custom_id');
            $this->markPayPalCasePaid(0, 0, $captureId, is_string($customId) ? $customId : null, $doctor);

            Log::info('PayPal webhook payment captured', [
                'doctor_id' => $doctor->id,
                'capture_id' => $captureId,
            ]);
        }

        return response()->json(['received' => true]);
    }

    private function createCasePayPalOrder(
        User $user,
        MedicalCase $case,
        Plan $plan,
        string $currency,
        string $reference,
        string $locale,
        string $cancelUrl
    ): RedirectResponse {
        $doctor = $case->doctor ?? currentDoctor();
        $accessToken = $this->getPayPalAccessToken($doctor);
        if (! $accessToken) {
            return back()->withErrors(['payment' => __('payment_gateway_error')]);
        }

        $baseUrl = rtrim($doctor ? $doctor->paypalConfig()['base_url'] : (string) config('services.paypal.base_url'), '/');
        $resolvedCurrency = strtoupper($currency) === 'EUR' ? 'EUR' : 'USD';
        $amountCents = $resolvedCurrency === 'EUR' ? $plan->price_eur : $plan->price_usd;
        $amountValue = $amountCents / 100;
        $paypalLocale = match ($locale) {
            'fr' => 'fr-FR',
            'ar' => 'ar-EG',
            default => 'en-US',
        };

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(15)
            ->post("{$baseUrl}/v2/checkout/orders", [
                'intent' => 'CAPTURE',
                'purchase_units' => [
                    [
                        'reference_id' => $reference,
                        'custom_id' => "{$user->id}:{$case->id}:{$plan->id}",
                        'description' => Str::limit($plan->localizedName($locale)." ({$reference})", 120),
                        'amount' => [
                            'currency_code' => $resolvedCurrency,
                            'value' => number_format($amountValue, 2, '.', ''),
                        ],
                    ],
                ],
                'application_context' => [
                    'brand_name' => $doctor?->full_name ?: 'Medical Consultation',
                    'locale' => $paypalLocale,
                    'shipping_preference' => 'NO_SHIPPING',
                    'user_action' => 'PAY_NOW',
                    'return_url' => route('payment.paypal.return', [
                        'locale' => $locale,
                        'ref' => $reference,
                        'case_id' => $case->id,
                        'plan_id' => $plan->id,
                    ]),
                    'cancel_url' => $cancelUrl,
                ],
            ]);

        $approveLink = collect($response->json('links', []))
            ->firstWhere('rel', 'approve')['href'] ?? null;

        if ($response->successful() && is_string($approveLink)) {
            return redirect()->away($approveLink);
        }

        Log::error('PayPal order creation failed', ['status' => $response->status()]);

        return back()->withErrors(['payment' => __('payment_gateway_error')]);
    }

    private function markPayPalCasePaid(int $caseId, int $planId, string $reference, ?string $customId, ?Doctor $verifiedDoctor = null): void
    {
        $userId = 0;

        if (is_string($customId) && preg_match('/^(\d+):(\d+):(\d+)$/', $customId, $matches)) {
            $userId = (int) $matches[1];
            $caseId = $caseId > 0 ? $caseId : (int) $matches[2];
            $planId = $planId > 0 ? $planId : (int) $matches[3];
        }

        if ($caseId <= 0) {
            return;
        }

        $query = MedicalCase::withoutGlobalScope('doctor')->where('id', $caseId);
        if ($verifiedDoctor !== null) {
            $query->where('doctor_id', $verifiedDoctor->id);
        }
        if ($userId > 0) {
            $query->where('user_id', $userId);
        }

        $medicalCase = $query->first();
        if (! $medicalCase || ! $medicalCase->isEligibleForPayment()) {
            return;
        }

        $resolvedPlanId = $medicalCase->plan_id;
        if ($planId > 0 && Plan::forDoctor((int) $medicalCase->doctor_id)->where('id', $planId)->exists()) {
            $resolvedPlanId = $planId;
        }

        $medicalCase->update([
            'status' => MedicalCase::STATUS_PAID,
            'payment_status' => MedicalCase::PAYMENT_PAID,
            'plan_id' => $resolvedPlanId,
            'payment_provider' => 'paypal',
            'payment_reference' => $reference !== '' ? $reference : null,
            'paid_at' => now(),
        ]);
    }

    private function getPayPalAccessToken(?Doctor $doctor = null): ?string
    {
        $cfg = $doctor ? $doctor->paypalConfig() : [
            'client_id' => (string) config('services.paypal.client_id'),
            'secret' => (string) config('services.paypal.secret'),
            'base_url' => (string) config('services.paypal.base_url'),
        ];

        $clientId = $cfg['client_id'];
        $secret = $cfg['secret'];
        $baseUrl = rtrim($cfg['base_url'], '/');

        if ($clientId === '' || $secret === '') {
            return null;
        }

        $response = Http::withBasicAuth($clientId, $secret)
            ->asForm()
            ->timeout(10)
            ->post("{$baseUrl}/v1/oauth2/token", [
                'grant_type' => 'client_credentials',
            ]);

        return $response->successful() ? $response->json('access_token') : null;
    }

    private function resolvePayPalDoctor(Request $request): ?Doctor
    {
        $customId = $request->json('resource.custom_id');
        if (! is_string($customId) || ! preg_match('/^(\d+):(\d+):(\d+)$/', $customId, $matches)) {
            return null;
        }

        $caseId = (int) $matches[2];

        return MedicalCase::withoutGlobalScope('doctor')->find($caseId)?->doctor;
    }
}
