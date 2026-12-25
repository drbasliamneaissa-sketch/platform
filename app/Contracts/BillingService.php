<?php

namespace App\Contracts;

use App\Models\MedicalCase;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\Request;

interface BillingService
{
    /**
     * Create a provider-hosted checkout session and return its redirect URL.
     */
    public function createCheckoutSession(
        User $user,
        Plan $plan,
        string $currency,
        string $locale,
        string $successUrl,
        string $cancelUrl,
        ?MedicalCase $medicalCase = null
    ): string;

    /**
     * Verify incoming provider webhook signature & process payment state.
     */
    public function handleWebhook(Request $request): bool;
}
