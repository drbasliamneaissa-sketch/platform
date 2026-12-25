<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table): void {
            $table->json('specialties')->nullable()->after('specialty_ar');
            $table->json('intake_topics')->nullable()->after('specialties');
            $table->unsignedSmallInteger('default_sla_hours')->default(72)->after('purge_days');
        });

        Schema::table('plans', function (Blueprint $table): void {
            $table->unsignedSmallInteger('sla_hours')->nullable()->after('billing_cycle');
        });

        // Backfill default tenant #1 (Baslimane) with its existing specialties & SLA
        $baslimaneId = DB::table('doctors')->where('slug', 'baslimane')->value('id');
        if ($baslimaneId) {
            DB::table('doctors')->where('id', $baslimaneId)->update([
                'specialties' => json_encode(['Orthopedic', 'PhysicalMedicine', 'Rehabilitation']),
                'default_sla_hours' => 72,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table): void {
            $table->dropColumn('sla_hours');
        });

        Schema::table('doctors', function (Blueprint $table): void {
            $table->dropColumn(['specialties', 'intake_topics', 'default_sla_hours']);
        });
    }
};
