<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_reports', function (Blueprint $table): void {
            $table->string('verification_token', 64)->nullable()->unique()->after('is_locked');
            $table->string('pdf_path')->nullable()->after('verification_token');
        });
    }

    public function down(): void
    {
        Schema::table('medical_reports', function (Blueprint $table): void {
            $table->dropColumn(['verification_token', 'pdf_path']);
        });
    }
};
