<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_cases', function (Blueprint $table): void {
            $table->text('assistant_notes')->nullable()->after('triage_note');
            $table->timestamp('intake_verified_at')->nullable()->after('assistant_notes');
            $table->foreignId('intake_verified_by')
                ->nullable()
                ->after('intake_verified_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('medical_cases', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('intake_verified_by');
            $table->dropColumn([
                'assistant_notes',
                'intake_verified_at',
            ]);
        });
    }
};
