<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            // Encrypted per-tenant payment gateway credentials (100% direct to doctor — zero commission)
            $table->string('chargily_mode', 16)->nullable();
            $table->string('chargily_base_url')->nullable();
            $table->text('chargily_public_key')->nullable();
            $table->text('chargily_secret_key')->nullable();

            $table->text('stripe_key')->nullable();
            $table->text('stripe_secret')->nullable();
            $table->text('stripe_webhook_secret')->nullable();

            $table->string('paypal_mode', 16)->nullable();
            $table->string('paypal_base_url')->nullable();
            $table->text('paypal_client_id')->nullable();
            $table->text('paypal_secret')->nullable();
            $table->text('paypal_webhook_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropColumn([
                'chargily_mode',
                'chargily_base_url',
                'chargily_public_key',
                'chargily_secret_key',
                'stripe_key',
                'stripe_secret',
                'stripe_webhook_secret',
                'paypal_mode',
                'paypal_base_url',
                'paypal_client_id',
                'paypal_secret',
                'paypal_webhook_id',
            ]);
        });
    }
};
