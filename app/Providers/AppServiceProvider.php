<?php

namespace App\Providers;

use App\Contracts\BillingService;
use App\Models\MedicalCase;
use App\Policies\MedicalCasePolicy;
use App\Services\Billing\StripeBillingService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(BillingService::class, StripeBillingService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(MedicalCase::class, MedicalCasePolicy::class);
    }
}
