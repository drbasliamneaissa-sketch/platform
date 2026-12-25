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
        $isMysql = in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);

        foreach (['clinical_snippets', 'medical_reports'] as $tableName) {
            if ($isMysql) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                    $table->dropForeign("{$tableName}_doctor_id_foreign");
                });
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->renameColumn('doctor_id', 'doctor_user_id');
            });

            if ($isMysql) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->foreign('doctor_user_id')
                        ->references('id')
                        ->on('users')
                        ->cascadeOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        $isMysql = in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);

        foreach (['medical_reports', 'clinical_snippets'] as $tableName) {
            if ($isMysql) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                    $table->dropForeign("{$tableName}_doctor_user_id_foreign");
                });
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->renameColumn('doctor_user_id', 'doctor_id');
            });

            if ($isMysql) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->foreign('doctor_id')
                        ->references('id')
                        ->on('users')
                        ->cascadeOnDelete();
                });
            }
        }
    }
};
