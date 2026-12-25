<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_cases', function (Blueprint $table): void {
            $table->timestamp('privacy_consent_at')->nullable()->after('intake_verified_by');
            $table->timestamp('triage_disclaimer_at')->nullable()->after('privacy_consent_at');
            $table->string('consent_version', 20)->default('v1.0')->after('triage_disclaimer_at');
            $table->string('consent_ip', 45)->nullable()->after('consent_version');
            $table->string('triage_status', 30)->default('pending')->index()->after('consent_ip');
            $table->timestamp('triage_reviewed_at')->nullable()->index()->after('triage_status');
            $table->string('payment_status', 20)->default('unpaid')->index()->after('triage_reviewed_at');
            $table->timestamp('files_purged_at')->nullable()->index()->after('payment_status');
        });

        // Backfill existing rows cleanly for consistent triage_status & payment_status
        DB::table('medical_cases')
            ->where('status', 'eligible_for_payment')
            ->update(['triage_status' => 'triage_approved', 'payment_status' => 'unpaid']);

        DB::table('medical_cases')
            ->where('status', 'declined_er')
            ->update(['triage_status' => 'triage_rejected', 'payment_status' => 'unpaid']);

        DB::table('medical_cases')
            ->whereIn('status', ['paid', 'pending', 'in_review', 'completed'])
            ->update(['triage_status' => 'triage_approved', 'payment_status' => 'paid']);

        Schema::create('dossier_purge_audits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('medical_case_id')->index();
            $table->string('triage_status', 30);
            $table->string('payment_status', 20);
            $table->timestamp('privacy_consent_at')->nullable();
            $table->timestamp('triage_disclaimer_at')->nullable();
            $table->string('consent_version', 20)->default('v1.0');
            $table->timestamp('purged_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dossier_purge_audits');

        Schema::table('medical_cases', function (Blueprint $table): void {
            $table->dropColumn([
                'privacy_consent_at',
                'triage_disclaimer_at',
                'consent_version',
                'consent_ip',
                'triage_status',
                'triage_reviewed_at',
                'payment_status',
                'files_purged_at',
            ]);
        });
    }
};
