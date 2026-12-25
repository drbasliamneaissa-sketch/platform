<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var list<string> */
    private array $tenantTables = [
        'medical_cases',
        'medical_reports',
        'medical_case_files',
        'clinical_snippets',
        'posts',
        'medical_guides',
        'site_contents',
        'plans',
    ];

    public function up(): void
    {
        // Phase A: Add nullable tenant doctor_id FK + index on all 8 tenant tables
        foreach ($this->tenantTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('doctor_id')
                    ->nullable()
                    ->after('id')
                    ->index()
                    ->constrained('doctors')
                    ->cascadeOnDelete();
            });
        }

        // Users remain excluded from the BelongsToDoctor global scope,
        // but staff members belong to a tenant and platform admins hold a dedicated flag.
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('doctor_id')
                ->nullable()
                ->after('role')
                ->index()
                ->constrained('doctors')
                ->nullOnDelete();
            $table->boolean('is_platform_admin')->default(false)->after('doctor_id');
        });

        // Phase B: Backfill any existing rows to tenant #1 (Dr. Baslimane)
        $hasExistingRows = false;
        foreach ($this->tenantTables as $tableName) {
            if (DB::table($tableName)->whereNull('doctor_id')->exists()) {
                $hasExistingRows = true;
                break;
            }
        }

        $baslimaneId = DB::table('doctors')->where('slug', 'baslimane')->value('id');

        if ($hasExistingRows && ! $baslimaneId) {
            $now = now();
            $baslimaneId = DB::table('doctors')->insertGetId([
                'slug' => 'baslimane',
                'full_name' => 'Dr. Aïssa Baslimane',
                'full_name_ar' => 'د. عيسى با سليمان',
                'specialty' => 'Médecine Physique & Réadaptation · Orthopédie',
                'specialty_ar' => 'أخصائي الطب الفيزيائي وإعادة التأهيل وجراحة العظام',
                'order_number' => (string) config('services.medical_desk.order_number', '47/2016-DZ'),
                'clinic_name' => 'Cabinet Dr. Aïssa Baslimane',
                'clinic_city' => (string) config('services.medical_desk.address_locality', 'El Guerrara'),
                'clinic_country' => (string) config('services.medical_desk.address_country', 'DZ'),
                'email' => config('services.medical_desk.email'),
                'phone' => config('services.medical_desk.telephone'),
                'whatsapp_url' => config('services.medical_desk.whatsapp_url'),
                'same_as' => json_encode(config('services.medical_desk.same_as', [])),
                'alumni_of' => json_encode([
                    'Université de Blida (Faculté de Médecine)',
                    "Université d'Alger (Faculté de Médecine)",
                ]),
                'signature_path' => null,
                'photo_path' => 'images/baslimane_aissa.jpeg',
                'brand_color' => '#0F4C81',
                'locales_allowed' => json_encode(['fr', 'ar', 'en']),
                'purge_days' => 7,
                'subscription_status' => 'active',
                'subscription_ends_at' => null,
                'is_active' => true,
                'onboarded_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if ($baslimaneId) {
            foreach ($this->tenantTables as $tableName) {
                DB::table($tableName)->whereNull('doctor_id')->update(['doctor_id' => $baslimaneId]);
            }

            DB::table('users')
                ->whereIn('role', ['doctor', 'admin', 'assistant'])
                ->whereNull('doctor_id')
                ->update(['doctor_id' => $baslimaneId]);
        }

        // Phase C: Tighten doctor_id to NOT NULL and convert single-column unique indexes to composite (doctor_id, ...)
        foreach ($this->tenantTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedBigInteger('doctor_id')->nullable(false)->change();
            });
        }

        Schema::table('plans', function (Blueprint $table): void {
            $table->dropUnique('plans_slug_unique');
            $table->unique(['doctor_id', 'slug']);
        });

        Schema::table('site_contents', function (Blueprint $table): void {
            $table->dropUnique('site_contents_section_key_unique');
            $table->unique(['doctor_id', 'section_key']);
        });

        Schema::table('posts', function (Blueprint $table): void {
            $table->dropUnique('posts_slug_ar_unique');
            $table->dropUnique('posts_slug_fr_unique');
            $table->dropUnique('posts_slug_en_unique');
            $table->unique(['doctor_id', 'slug_ar']);
            $table->unique(['doctor_id', 'slug_fr']);
            $table->unique(['doctor_id', 'slug_en']);
        });

        Schema::table('medical_guides', function (Blueprint $table): void {
            $table->dropUnique('medical_guides_slug_ar_unique');
            $table->dropUnique('medical_guides_slug_fr_unique');
            $table->unique(['doctor_id', 'slug_ar']);
            $table->unique(['doctor_id', 'slug_fr']);
        });
    }

    public function down(): void
    {
        Schema::table('medical_guides', function (Blueprint $table): void {
            $table->dropUnique(['doctor_id', 'slug_ar']);
            $table->dropUnique(['doctor_id', 'slug_fr']);
            $table->unique('slug_ar');
            $table->unique('slug_fr');
        });

        Schema::table('posts', function (Blueprint $table): void {
            $table->dropUnique(['doctor_id', 'slug_ar']);
            $table->dropUnique(['doctor_id', 'slug_fr']);
            $table->dropUnique(['doctor_id', 'slug_en']);
            $table->unique('slug_ar');
            $table->unique('slug_fr');
            $table->unique('slug_en');
        });

        Schema::table('site_contents', function (Blueprint $table): void {
            $table->dropUnique(['doctor_id', 'section_key']);
            $table->unique('section_key');
        });

        Schema::table('plans', function (Blueprint $table): void {
            $table->dropUnique(['doctor_id', 'slug']);
            $table->unique('slug');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('is_platform_admin');
            $table->dropConstrainedForeignId('doctor_id');
        });

        foreach (array_reverse($this->tenantTables) as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('doctor_id');
            });
        }
    }
};
