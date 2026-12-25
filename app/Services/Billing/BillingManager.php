<?php

namespace App\Services\Billing;

use App\Contracts\BillingService;
use InvalidArgumentException;

class BillingManager
{
    public function __construct(
        private readonly StripeBillingService $stripe,
        private readonly ChargilyBillingService $chargily,
    ) {}

    public function driver(string $provider): BillingService
    {
        return match ($provider) {
            'stripe' => $this->stripe,
            'chargily' => $this->chargily,
            default => throw new InvalidArgumentException("Unsupported billing provider: {$provider}"),
        };
    }
}
