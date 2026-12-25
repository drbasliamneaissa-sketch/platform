<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MedicalGuide;
use App\Models\Plan;
use App\Models\SiteContent;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Step1DoctorsAndTenantSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctors_table_and_tenant_doctor_id_columns_exist_on_all_required_tables(): void
    {
        $this->assertTrue(Schema::hasTable('doctors'));

        $tenantTables = [
            'medical_cases',
            'medical_reports',
            'medical_case_files',
            'clinical_snippets',
            'posts',
            'medical_guides',
            'site_contents',
            'plans',
        ];

        foreach ($tenantTables as $table) {
            $this->assertTrue(Schema::hasColumn($table, 'doctor_id'), "Missing doctor_id on {$table}");
        }

        $this->assertTrue(Schema::hasColumn('clinical_snippets', 'doctor_user_id'));
        $this->assertTrue(Schema::hasColumn('medical_reports', 'doctor_user_id'));
        $this->assertTrue(Schema::hasColumn('users', 'doctor_id'));
        $this->assertTrue(Schema::hasColumn('users', 'is_platform_admin'));
    }

    public function test_seeded_database_creates_baslimane_tenant_and_renders_same_public_pages(): void
    {
        $this->seed(DatabaseSeeder::class);

        $baslimane = Doctor::where('slug', 'baslimane')->first();
        $this->assertNotNull($baslimane);
        $this->assertSame('active', $baslimane->subscription_status);
        $this->assertNull($baslimane->subscription_ends_at);
        $this->assertTrue($baslimane->is_active);
        $this->assertSame('47/2016-DZ', $baslimane->order_number);
        $this->assertSame(['fr', 'ar', 'en'], $baslimane->locales_allowed);
        $this->assertSame(7, $baslimane->purge_days);

        // Plans & guides belong to tenant #1 with exact expected pricing
        $plans = Plan::where('doctor_id', $baslimane->id)->orderBy('price_dzd')->get();
        $this->assertCount(3, $plans);
        $this->assertSame([5000, 7000, 12000], $plans->pluck('price_dzd')->all());
        $this->assertSame([7500, 12000, 23000], $plans->pluck('price_eur')->all());
        $this->assertSame([7900, 12900, 24900], $plans->pluck('price_usd')->all());

        $this->assertGreaterThan(0, MedicalGuide::where('doctor_id', $baslimane->id)->count());

        // Composite uniqueness allows a second doctor to share identical plan slugs & section keys
        $doctor2 = Doctor::factory()->create(['slug' => 'khelifi']);
        $plan2 = Plan::create([
            'doctor_id' => $doctor2->id,
            'slug' => 'second-opinion',
            'name' => ['fr' => 'Avis Dr Khelifi', 'en' => 'Opinion', 'ar' => 'رأي'],
            'description' => ['fr' => 'Desc', 'en' => 'Desc', 'ar' => 'وصف'],
            'price_dzd' => 6000,
            'price_eur' => 8000,
            'price_usd' => 8500,
            'billing_cycle' => 'one_time',
            'features' => ['fr' => ['PDF'], 'en' => ['PDF'], 'ar' => ['PDF']],
            'is_active' => true,
        ]);
        $this->assertSame($doctor2->id, $plan2->doctor_id);

        $sc1 = SiteContent::updateOrCreate(
            ['doctor_id' => $baslimane->id, 'section_key' => 'hero'],
            ['content_fr' => ['title' => 'T1']]
        );
        $sc2 = SiteContent::updateOrCreate(
            ['doctor_id' => $doctor2->id, 'section_key' => 'hero'],
            ['content_fr' => ['title' => 'T2']]
        );
        $this->assertNotEquals($sc1->id, $sc2->id);

        // Public pages render cleanly with expected Baslimane details
        $this->get('/')->assertStatus(200)->assertSee('Baslimane')->assertSee('5,000');
        $this->get('/ar')->assertStatus(200)->assertSee('dir="rtl"', false);
        $this->get('/en')->assertStatus(200)->assertSee('Baslimane');
    }
}
