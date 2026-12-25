<?php

namespace App\Services\Billing;

use App\Contracts\BillingService;
use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ChargilyBillingService implements BillingService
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
        $cfg = $doctor ? $doctor->chargilyConfig() : [
            'secret' => (string) config('services.chargily.secret'),
            'base_url' => (string) config('services.chargily.base_url'),
        ];

        $secret = $cfg['secret'];
        $baseUrl = rtrim($cfg['base_url'], '/');

        if ($secret === '') {
            throw new RuntimeException('Chargily secret key is not configured.');
        }

        $metadata = [
            'user_id' => (string) $user->id,
            'plan_id' => (string) $plan->id,
            'billing_cycle' => $plan->billing_cycle,
        ];

        if ($doctor !== null) {
            $metadata['doctor_id'] = (string) $doctor->id;
        }

        if ($medicalCase !== null) {
            $metadata['medical_case_id'] = (string) $medicalCase->id;
        }

        $response = Http::withToken($secret)
            ->acceptJson()
            ->timeout(15)
            ->post("{$baseUrl}/checkouts", [
                'amount' => $plan->price_dzd,
                'currency' => 'dzd',
                'description' => $plan->localizedName($locale),
                'locale' => in_array($locale, ['fr', 'en', 'ar'], true) ? $locale : 'fr',
                'success_url' => $successUrl,
                'failure_url' => $cancelUrl,
                'webhook_endpoint' => route('webhooks.chargily'),
                'metadata' => $metadata,
            ]);

        $checkoutUrl = $response->json('checkout_url');

        if (! $response->successful() || ! is_string($checkoutUrl)) {
            Log::error('Chargily checkout session failed', [
                'status' => $response->status(),
                'doctor_id' => $doctor?->id,
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'medical_case_id' => $medicalCase?->id,
            ]);

            throw new RuntimeException('Unable to create Chargily checkout session.');
        }

        return $checkoutUrl;
    }

    public function handleWebhook(Request $request): bool
    {
        $signature = (string) $request->header('signature', '');
        if ($signature === '') {
            return false;
        }

        $rawBody = $request->getContent();
        $matchedDoctor = $this->resolveDoctorBySignature($rawBody, $signature);

        if ($matchedDoctor === null) {
            Log::warning('Chargily webhook rejected: invalid HMAC signature');

            return false;
        }

        $event = $request->json()->all();
        if (($event['type'] ?? '') === 'checkout.paid') {
            $metadata = $event['data']['metadata'] ?? [];
            $userId = isset($metadata['user_id']) ? (int) $metadata['user_id'] : null;
            $planId = isset($metadata['plan_id']) ? (int) $metadata['plan_id'] : null;
            $caseId = isset($metadata['medical_case_id']) ? (int) $metadata['medical_case_id'] : null;
            $checkoutId = (string) ($event['data']['id'] ?? '');

            $plan = ($userId && $planId)
                ? Plan::forDoctor($matchedDoctor)->find($planId)
                : null;

            if ($userId && $plan) {
                $startsAt = now();
                $endsAt = now()->addDays($plan->durationDays());

                Subscription::updateOrCreate(
                    [
                        'provider' => 'chargily',
                        'provider_subscription_id' => $checkoutId,
                    ],
                    [
                        'user_id' => $userId,
                        'plan_id' => $plan->id,
                        'status' => 'active',
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                    ]
                );

                if ($caseId) {
                    // Strictly credit only a dossier owned by the doctor whose API secret verified this webhook
                    $medicalCase = MedicalCase::forDoctor($matchedDoctor)
                        ->where('id', $caseId)
                        ->where('user_id', $userId)
                        ->first();

                    if ($medicalCase && $medicalCase->isEligibleForPayment()) {
                        $medicalCase->update([
                            'status' => MedicalCase::STATUS_PAID,
                            'payment_status' => MedicalCase::PAYMENT_PAID,
                            'plan_id' => $plan->id,
                            'payment_provider' => 'chargily',
                            'payment_reference' => $checkoutId !== '' ? $checkoutId : null,
                            'paid_at' => $startsAt,
                        ]);
                    }
                }

                Log::info('Chargily consultation payment verified', [
                    'doctor_id' => $matchedDoctor->id,
                    'user_id' => $userId,
                    'plan_id' => $plan->id,
                    'medical_case_id' => $caseId,
                ]);
            }
        }

        return true;
    }

    private function resolveDoctorBySignature(string $rawBody, string $signature): ?Doctor
    {
        $doctors = Doctor::query()->get();

        foreach ($doctors as $doctor) {
            $secret = $doctor->chargilyConfig()['secret'];
            if ($secret === '') {
                continue;
            }

            $computed = hash_hmac('sha256', $rawBody, $secret);
            if (hash_equals($computed, $signature)) {
                return $doctor;
            }
        }

        return null;
    }
}
