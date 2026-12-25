<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\SiteContent;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class Step3PublicContentAndBrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_content_is_cached_and_isolated_per_doctor(): void
    {
        $this->seed(DatabaseSeeder::class);

        $baslimane = Doctor::where('slug', 'baslimane')->firstOrFail();
        $khelifi = Doctor::factory()->create([
            'slug' => 'khelifi',
            'full_name' => 'Dr. Nadia Khelifi',
            'full_name_ar' => 'د. نادية خليفي',
            'specialty' => 'Rhumatologie & Rachis',
            'brand_color' => '#0D9488',
            'clinic_city' => 'Oran',
            'email' => 'contact@drkhelifi.dz',
            'whatsapp_url' => 'https://wa.me/213555112233',
            'photo_path' => null,
        ]);

        // Seeded tenant #1 has all 7 sections persisted in site_contents
        $this->assertSame(
            count(SiteContent::SECTION_KEYS),
            SiteContent::forDoctor($baslimane)->count()
        );

        SiteContent::withoutGlobalScope('doctor')->create([
            'doctor_id' => $khelifi->id,
            'section_key' => 'hero',
            'content_fr' => ['title' => 'Second avis rhumatologique à Oran'],
        ]);
        SiteContent::clearAllCache($khelifi->id);

        // Tenant #1 sees Baslimane content and #003366 brand color
        $this->get('http://draissabaslimane.com/')
            ->assertStatus(200)
            ->assertSee('--brand: #003366;', false)
            ->assertSee('Dr. Aïssa Baslimane')
            ->assertDontSee('Second avis rhumatologique à Oran');

        // Tenant #2 sees Khelifi content, #0D9488 brand color, NK monogram, and NO Baslimane leak
        $this->get('http://khelifi.draissabaslimane.com/')
            ->assertStatus(200)
            ->assertSee('--brand: #0D9488;', false)
            ->assertSee('Dr. Nadia Khelifi')
            ->assertSee('Second avis rhumatologique à Oran')
            ->assertSee('contact@drkhelifi.dz')
            ->assertSee('>NK<', false)
            ->assertDontSee('dr.baslimane.aissa@gmail.com')
            ->assertDontSee('baslimane_aissa.jpeg');

        // Cache keys are tenant-prefixed
        $this->assertTrue(Cache::has(SiteContent::cacheKey($baslimane->id, 'hero')));
        $this->assertTrue(Cache::has(SiteContent::cacheKey($khelifi->id, 'hero')));
    }

    public function test_updating_site_content_for_tenant_one_does_not_flush_or_affect_tenant_two(): void
    {
        $this->seed(DatabaseSeeder::class);

        $baslimane = Doctor::where('slug', 'baslimane')->firstOrFail();
        $khelifi = Doctor::factory()->create(['slug' => 'khelifi', 'full_name' => 'Dr. Nadia Khelifi']);

        SiteContent::withoutGlobalScope('doctor')->create([
            'doctor_id' => $khelifi->id,
            'section_key' => 'hero',
            'content_fr' => ['title' => 'Hero Khelifi Stable'],
        ]);

        // Warm both caches
        $this->assertNotSame('Hero Khelifi Stable', SiteContent::getSection('hero', 'fr', $baslimane)['title']);
        $this->assertSame('Hero Khelifi Stable', SiteContent::getSection('hero', 'fr', $khelifi)['title']);

        // Clear only tenant #1 cache
        SiteContent::clearCache('hero', $baslimane->id);

        $this->assertFalse(Cache::has(SiteContent::cacheKey($baslimane->id, 'hero')));
        $this->assertTrue(Cache::has(SiteContent::cacheKey($khelifi->id, 'hero')));
    }
}
