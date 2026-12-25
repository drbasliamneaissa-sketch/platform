<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('full_name');
            $table->string('full_name_ar')->nullable();
            $table->string('specialty');
            $table->string('specialty_ar')->nullable();
            $table->string('order_number', 64);
            $table->string('clinic_name');
            $table->string('clinic_city');
            $table->string('clinic_country', 10)->default('DZ');
            $table->string('email')->nullable();
            $table->string('phone', 64)->nullable();
            $table->string('whatsapp_url')->nullable();
            $table->json('same_as')->nullable();
            $table->json('alumni_of')->nullable();
            $table->string('signature_path')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('brand_color', 32)->nullable();
            $table->json('locales_allowed')->nullable();
            $table->unsignedSmallInteger('purge_days')->default(7);
            $table->string('subscription_status', 32)->default('active')->index(); // trial, active, past_due, suspended, cancelled
            $table->timestamp('subscription_ends_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('onboarded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
