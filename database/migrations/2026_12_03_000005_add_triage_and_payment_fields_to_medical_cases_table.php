<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_cases', function (Blueprint $table): void {
            $table->foreignId('plan_id')
                ->nullable()
                ->after('user_id')
                ->constrained('plans')
                ->nullOnDelete();

            $table->string('payment_provider', 20)->nullable()->after('doctor_notes');
            $table->string('payment_reference', 64)->nullable()->index()->after('payment_provider');
            $table->timestamp('paid_at')->nullable()->after('payment_reference');
            $table->timestamp('triaged_at')->nullable()->after('paid_at');
            $table->text('triage_note')->nullable()->after('triaged_at');
        });
    }

    public function down(): void
    {
        Schema::table('medical_cases', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn([
                'payment_provider',
                'payment_reference',
                'paid_at',
                'triaged_at',
                'triage_note',
            ]);
        });
    }
};
