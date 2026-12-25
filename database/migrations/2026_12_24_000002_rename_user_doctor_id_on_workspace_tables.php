<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rename the existing user-attribution foreign key (`doctor_id` -> users.id)
     * on workspace tables so `doctor_id` can consistently denote the tenant FK (-> doctors.id).
     */
    public function up(): void
    {
        Schema::table('clinical_snippets', function (Blueprint $table): void {
            $table->renameColumn('doctor_id', 'doctor_user_id');
        });

        Schema::table('medical_reports', function (Blueprint $table): void {
            $table->renameColumn('doctor_id', 'doctor_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('medical_reports', function (Blueprint $table): void {
            $table->renameColumn('doctor_user_id', 'doctor_id');
        });

        Schema::table('clinical_snippets', function (Blueprint $table): void {
            $table->renameColumn('doctor_user_id', 'doctor_id');
        });
    }
};
