<?php

namespace App\Services\Billing;

use App\Contracts\BillingService;
use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class StripeBillingService implements BillingService
{
    public function createCheckoutSession(
        User $user,
        Plan $plan,
        string $currency,
        string $locale,
        string $successUrl,
        string $cancelUrl,
        ?MedicalCase $medicalCase = null
    ): string {
        $doctor = $medicalCase?->doctor ?? $plan->doctor ?? currentDoctor();
        $secret = $doctor ? $doctor->stripeConfig()['secret'] : (string) config('services.stripe.secret');

        if ($secret === '') {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        $resolvedCurrency = strtolower($currency) === 'usd' ? 'usd' : 'eur';
        $unitAmount = $resolvedCurrency === 'usd' ? $plan->price_usd : $plan->price_eur;
        $isRecurring = in_array($plan->billing_cycle, ['monthly', 'quarterly', 'yearly'], true);
        $stripeLocale = in_array($locale, ['fr', 'en'], true) ? $locale : 'auto';

        $payload = [
            'mode' => $isRecurring ? 'subscription' : 'payment',
            'locale' => $stripeLocale,
            'customer_email' => $user->email,
            'client_reference_id' => (string) $user->id,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'metadata[user_id]' => (string) $user->id,
            'metadata[plan_id]' => (string) $plan->id,
            'metadata[billing_cycle]' => $plan->billing_cycle,
        ];

        if ($doctor !== null) {
            $payload['metadata[doctor_id]'] = (string) $doctor->id;
        }

        if ($medicalCase !== null) {
            $payload['metadata[medical_case_id]'] = (string) $medicalCase->id;
        }

        if ($isRecurring && ! empty($plan->stripe_price_id)) {
            $payload['line_items[0][price]'] = $plan->stripe_price_id;
            $payload['line_items[0][quantity]'] = 1;
        } else {
            $payload['line_items[0][price_data][currency]'] = $resolvedCurrency;
            $payload['line_items[0][price_data][product_data][name]'] = $plan->localizedName($locale);
            $payload['line_items[0][price_data][unit_amount]'] = $unitAmount;
            $payload['line_items[0][quantity]'] = 1;

            if ($isRecurring) {
                if ($plan->billing_cycle === 'quarterly') {
                    $payload['line_items[0][price_data][recurring][interval]'] = 'month';
                    $payload['line_items[0][price_data][recurring][interval_count]'] = 3;
                } elseif ($plan->billing_cycle === 'yearly') {
                    $payload['line_items[0][price_data][recurring][interval]'] = 'year';
                } else {
                    $payload['line_items[0][price_data][recurring][interval]'] = 'month';
                }
            }
        }

        if ($isRecurring) {
            $payload['subscription_data[metadata][user_id]'] = (string) $user->id;
            $payload['subscription_data[metadata][plan_id]'] = (string) $plan->id;
            if ($doctor !== null) {
                $payload['subscription_data[metadata][doctor_id]'] = (string) $doctor->id;
            }
            if ($medicalCase !== null) {
                $payload['subscription_data[metadata][medical_case_id]'] = (string) $medicalCase->id;
            }
        }

        $response = Http::withBasicAuth($secret, '')
            ->asForm()
            ->timeout(15)
            ->post('https://api.stripe.com/v1/checkout/sessions', $payload);

        $checkoutUrl = $response->json('url');

        if (! $response->successful() || ! is_string($checkoutUrl)) {
            Log::error('Stripe checkout session failed', [
                'status' => $response->status(),
                'doctor_id' => $doctor?->id,
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'medical_case_id' => $medicalCase?->id,
            ]);

            throw new RuntimeException('Unable to create Stripe checkout session.');
        }

        return $checkoutUrl;
    }

    public function handleWebhook(Request $request): bool
    {
        $sigHeader = (string) $request->header('Stripe-Signature', '');
        if ($sigHeader === '') {
            return false;
        }

        $parts = [];
        foreach (explode(',', $sigHeader) as $item) {
            [$k, $v] = array_pad(explode('=', trim($item), 2), 2, '');
            if ($k !== '' && $v !== '') {
                $parts[$k][] = $v;
            }
        }

        $timestamp = $parts['t'][0] ?? null;
        $signatures = $parts['v1'] ?? [];

        if (! $timestamp || empty($signatures) || abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $matchedDoctor = $this->resolveDoctorBySignature((string) $timestamp, $request->getContent(), $signatures);
        if ($matchedDoctor === null) {
            Log::warning('Stripe webhook rejected: invalid signature');

            return false;
        }

        $event = $request->json()->all();
        $type = $event['type'] ?? '';
        $object = $event['data']['object'] ?? [];

        if ($type === 'checkout.session.completed') {
            $metadata = $object['metadata'] ?? [];
            $userId = isset($metadata['user_id']) ? (int) $metadata['user_id'] : (int) ($object['client_reference_id'] ?? 0);
            $planId = isset($metadata['plan_id']) ? (int) $metadata['plan_id'] : 0;
            $caseId = isset($metadata['medical_case_id']) ? (int) $metadata['medical_case_id'] : 0;

            $plan = ($userId && $planId)
                ? Plan::forDoctor($matchedDoctor)->find($planId)
                : null;

            if ($userId && $plan) {
                $providerSubId = (string) ($object['subscription'] ?? $object['id'] ?? '');
                $now = now();

                Subscription::updateOrCreate(
                    [
                        'provider' => 'stripe',
                        'provider_subscription_id' => $providerSubId,
                    ],
                    [
                        'user_id' => $userId,
                        'plan_id' => $plan->id,
                        'status' => 'active',
                        'starts_at' => $now,
                        'ends_at' => $now->copy()->addDays($plan->durationDays()),
                    ]
                );

                if ($caseId > 0) {
                    $medicalCase = MedicalCase::forDoctor($matchedDoctor)
                        ->where('id', $caseId)
                        ->where('user_id', $userId)
                        ->first();

                    if ($medicalCase && $medicalCase->isEligibleForPayment()) {
                        $medicalCase->update([
                            'status' => MedicalCase::STATUS_PAID,
                            'payment_status' => MedicalCase::PAYMENT_PAID,
                            'plan_id' => $plan->id,
                            'payment_provider' => 'stripe',
                            'payment_reference' => (string) ($object['id'] ?? $providerSubId),
                            'paid_at' => $now,
                        ]);
                    }
                }
            }
        } elseif ($type === 'customer.subscription.updated' || $type === 'customer.subscription.deleted') {
            $subId = (string) ($object['id'] ?? '');
            if ($subId !== '') {
                $stripeStatus = $object['status'] ?? 'canceled';
                $mappedStatus = match ($stripeStatus) {
                    'active', 'trialing' => 'active',
                    'past_due', 'unpaid' => 'past_due',
                    default => 'canceled',
                };
                $periodEnd = isset($object['current_period_end'])
                    ? Carbon::createFromTimestamp((int) $object['current_period_end'])
                    : null;

                Subscription::where('provider', 'stripe')
                    ->where('provider_subscription_id', $subId)
                    ->whereHas('plan', fn ($q) => $q->forDoctor($matchedDoctor))
                    ->update([
                        'status' => $type === 'customer.subscription.deleted' ? 'canceled' : $mappedStatus,
                        'ends_at' => $periodEnd,
                    ]);
            }
        }

        return true;
    }

    /**
     * @param  list<string>  $signatures
     */
    private function resolveDoctorBySignature(string $timestamp, string $rawBody, array $signatures): ?Doctor
    {
        $doctors = Doctor::query()->get();

        foreach ($doctors as $doctor) {
            $secret = $doctor->stripeConfig()['webhook_secret'];
            if ($secret === '') {
                continue;
            }

            $expectedSig = hash_hmac('sha256', "{$timestamp}.{$rawBody}", $secret);
            foreach ($signatures as $sig) {
                if (hash_equals($expectedSig, $sig)) {
                    return $doctor;
                }
            }
        }

        return null;
    }
}
