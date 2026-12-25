<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_cases', function (Blueprint $table): void {
            $table->foreignId('assigned_doctor_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->unsignedTinyInteger('patient_age')->nullable()->after('anatomical_region');
            $table->string('patient_gender', 20)->nullable()->after('patient_age');
            $table->string('pain_duration', 120)->nullable()->after('patient_gender');
            $table->text('patient_questions')->nullable()->after('clinical_summary');
        });

        Schema::create('medical_case_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('medical_case_id')
                ->constrained('medical_cases')
                ->cascadeOnDelete();
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 120)->default('application/octet-stream');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();
        });

        Schema::create('clinical_snippets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('doctor_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('section', 40)->index();
            $table->string('language', 5)->index();
            $table->string('title');
            $table->text('content');
            $table->timestamps();
        });

        Schema::create('medical_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dossier_id')
                ->unique()
                ->constrained('medical_cases')
                ->cascadeOnDelete();
            $table->foreignId('doctor_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('language', 5)->default('fr');
            $table->text('plain_summary')->nullable();
            $table->text('scan_verification')->nullable();
            $table->text('treatment_options')->nullable();
            $table->text('next_steps')->nullable();
            $table->text('local_doctor_questions')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_reports');
        Schema::dropIfExists('clinical_snippets');
        Schema::dropIfExists('medical_case_files');

        Schema::table('medical_cases', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('assigned_doctor_id');
            $table->dropColumn([
                'patient_age',
                'patient_gender',
                'pain_duration',
                'patient_questions',
            ]);
        });
    }
};
