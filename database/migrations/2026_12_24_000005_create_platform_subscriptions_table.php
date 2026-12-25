<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')
                ->index()
                ->constrained('doctors')
                ->cascadeOnDelete();
            $table->string('plan_name', 64); // e.g. starter, pro, clinic
            $table->string('billing_cycle', 20); // monthly, yearly
            $table->unsignedInteger('amount'); // Fixed SaaS subscription fee (never a commission)
            $table->string('currency', 10)->default('DZD');
            $table->string('status', 20)->default('active')->index(); // active, past_due, cancelled, expired
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_subscriptions');
    }
};
