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
        $isMysql = in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);

        // On MySQL, migration 000002 originally renamed doctor_id -> doctor_user_id without renaming the FK constraint.
        // Normalize any leftover *_doctor_id_foreign constraint on doctor_user_id before adding the tenant doctor_id FK.
        if ($isMysql) {
            foreach (['clinical_snippets', 'medical_reports'] as $tableName) {
                $legacyFkName = "{$tableName}_doctor_id_foreign";
                $hasLegacyFk = collect(Schema::getForeignKeys($tableName))->contains(
                    fn (array $fk): bool => ($fk['name'] ?? null) === $legacyFkName
                        && ($fk['columns'] ?? []) === ['doctor_user_id']
                );

                if ($hasLegacyFk) {
                    Schema::table($tableName, function (Blueprint $table) use ($legacyFkName): void {
                        $table->dropForeign($legacyFkName);
                    });

                    Schema::table($tableName, function (Blueprint $table): void {
                        $table->foreign('doctor_user_id')
                            ->references('id')
                            ->on('users')
                            ->cascadeOnDelete();
                    });
                }
            }
        }

        // Phase A: Add nullable tenant doctor_id FK + index on all 8 tenant tables (idempotent for partial MySQL retries)
        foreach ($this->tenantTables as $tableName) {
            if (! Schema::hasColumn($tableName, 'doctor_id')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->foreignId('doctor_id')
                        ->nullable()
                        ->after('id')
                        ->index()
                        ->constrained('doctors')
                        ->cascadeOnDelete();
                });

                continue;
            }

            $hasTenantFk = collect(Schema::getForeignKeys($tableName))->contains(
                fn (array $fk): bool => ($fk['columns'] ?? []) === ['doctor_id']
            );
            if (! $hasTenantFk) {
                $hasIndex = Schema::hasIndex($tableName, ['doctor_id']);
                Schema::table($tableName, function (Blueprint $table) use ($hasIndex): void {
                    if (! $hasIndex) {
                        $table->index('doctor_id');
                    }
                    $table->foreign('doctor_id')
                        ->references('id')
                        ->on('doctors')
                        ->cascadeOnDelete();
                });
            }
        }

        // Users remain excluded from the BelongsToDoctor global scope,
        // but staff members belong to a tenant and platform admins hold a dedicated flag.
        if (! Schema::hasColumn('users', 'doctor_id')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->foreignId('doctor_id')
                    ->nullable()
                    ->after('role')
                    ->index()
                    ->constrained('doctors')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('users', 'is_platform_admin')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->boolean('is_platform_admin')->default(false)->after('doctor_id');
            });
        }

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
            if (Schema::hasIndex('plans', 'plans_slug_unique')) {
                $table->dropUnique('plans_slug_unique');
            }
            if (! Schema::hasIndex('plans', ['doctor_id', 'slug'], 'unique')) {
                $table->unique(['doctor_id', 'slug']);
            }
        });

        Schema::table('site_contents', function (Blueprint $table): void {
            if (Schema::hasIndex('site_contents', 'site_contents_section_key_unique')) {
                $table->dropUnique('site_contents_section_key_unique');
            }
            if (! Schema::hasIndex('site_contents', ['doctor_id', 'section_key'], 'unique')) {
                $table->unique(['doctor_id', 'section_key']);
            }
        });

        Schema::table('posts', function (Blueprint $table): void {
            foreach (['ar', 'fr', 'en'] as $loc) {
                if (Schema::hasIndex('posts', "posts_slug_{$loc}_unique")) {
                    $table->dropUnique("posts_slug_{$loc}_unique");
                }
                if (! Schema::hasIndex('posts', ['doctor_id', "slug_{$loc}"], 'unique')) {
                    $table->unique(['doctor_id', "slug_{$loc}"]);
                }
            }
        });

        Schema::table('medical_guides', function (Blueprint $table): void {
            foreach (['ar', 'fr'] as $loc) {
                if (Schema::hasIndex('medical_guides', "medical_guides_slug_{$loc}_unique")) {
                    $table->dropUnique("medical_guides_slug_{$loc}_unique");
                }
                if (! Schema::hasIndex('medical_guides', ['doctor_id', "slug_{$loc}"], 'unique')) {
                    $table->unique(['doctor_id', "slug_{$loc}"]);
                }
            }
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
