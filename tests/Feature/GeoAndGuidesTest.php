<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MedicalGuide;
use Database\Seeders\DoctorSeeder;
use Database\Seeders\MedicalGuideSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeoAndGuidesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DoctorSeeder::class);
        $this->seed(PlanSeeder::class);
        $this->seed(MedicalGuideSeeder::class);
    }

    public function test_homepage_emits_physician_medical_clinic_and_faq_jsonld(): void
    {
        $response = $this->get('/ar');
        $response->assertStatus(200)
            ->assertSee('"@type":"Physician"', false)
            ->assertSee('"@type":"MedicalClinic"', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('د. عيسى با سليمان', false)
            ->assertSee('El Guerrara', false)
            ->assertSee('Ghardaia', false)
            ->assertSee('"availableLanguage":["French","Arabic","English"]', false)
            ->assertSee('"medicalSpecialty":["Orthopedic","PhysicalMedicine","Rehabilitation"]', false)
            ->assertSee('<meta property="og:title"', false)
            ->assertSee('<meta property="og:description"', false)
            ->assertSee('<meta property="og:url"', false)
            ->assertSee('<meta property="og:type"', false);
    }

    public function test_guides_index_and_article_views_render_bilingually_with_medical_webpage_schema(): void
    {
        $this->get('/guides')->assertRedirect('/fr/guides');
        $this->get('/faq-medicale')->assertRedirect('/fr/guides');

        $guide = MedicalGuide::where('slug_fr', 'hernie-discale-irm-faut-il-operer')->firstOrFail();

        // French guide index & show
        $this->get('/fr/guides')
            ->assertStatus(200)
            ->assertSee('dir="ltr"', false)
            ->assertSee('Genou', false)
            ->assertSee('Rachis &amp; Dos', false)
            ->assertSee('Épaule', false)
            ->assertSee('Métabolisme &amp; Santé Articulaire', false)
            ->assertSee($guide->title_fr);

        $this->get('/fr/guides/'.$guide->slug_fr)
            ->assertStatus(200)
            ->assertSee('dir="ltr"', false)
            ->assertSee('<h1 ', false)
            ->assertSee($guide->title_fr)
            ->assertSee($guide->direct_answer_fr)
            ->assertSee('"@type":"MedicalWebPage"', false)
            ->assertSee('"inLanguage":"fr"', false)
            ->assertSee('"dateModified":"2026-12-15"', false)
            ->assertSee('"author":{"@id":"', false)
            ->assertSee('QR code', false)
            ->assertSee('rel="alternate" hreflang="ar"', false)
            ->assertSee('rel="alternate" hreflang="fr"', false)
            ->assertSee('rel="alternate" hreflang="x-default"', false);

        // Arabic RTL guide index & show
        $this->get('/ar/guides')
            ->assertStatus(200)
            ->assertSee('dir="rtl"', false)
            ->assertSee($guide->title_ar, false);

        $this->get('/ar/guides/'.$guide->slug_ar)
            ->assertStatus(200)
            ->assertSee('dir="rtl"', false)
            ->assertSee($guide->title_ar, false)
            ->assertSee($guide->direct_answer_ar, false)
            ->assertSee('"@type":"MedicalWebPage"', false)
            ->assertSee('"inLanguage":"ar"', false)
            ->assertSee('QR', false)
            ->assertSee('El Guerrara', false);

        // Draft guides return 404
        $draft = MedicalGuide::create([
            'doctor_id' => Doctor::where('slug', 'baslimane')->value('id'),
            'category' => 'knee',
            'slug_fr' => 'brouillon-genou',
            'slug_ar' => 'مسودة-ركبة',
            'title_fr' => 'Guide brouillon',
            'title_ar' => 'دليل مسودة',
            'direct_answer_fr' => 'Réponse brouillon.',
            'direct_answer_ar' => 'إجابة مسودة.',
            'body_fr' => 'Contenu.',
            'body_ar' => 'محتوى.',
            'is_published' => false,
        ]);

        $this->get('/fr/guides/'.$draft->slug_fr)->assertStatus(404);
    }

    public function test_robots_txt_and_sitemap_include_guides_and_block_private_routes(): void
    {
        $robotsResponse = $this->get('http://draissabaslimane.com/robots.txt')->assertStatus(200);
        $robots = $robotsResponse->getContent();
        $this->assertIsString($robots);
        $this->assertStringContainsString('Allow: /ar/guides', $robots);
        $this->assertStringContainsString('Allow: /fr/guides', $robots);
        $this->assertStringContainsString('User-agent: OAI-SearchBot', $robots);
        $this->assertStringContainsString('User-agent: PerplexityBot', $robots);
        $this->assertStringContainsString('User-agent: Google-Extended', $robots);
        $this->assertStringContainsString('Disallow: /dashboard', $robots);
        $this->assertStringContainsString('Disallow: /dossiers', $robots);
        $this->assertStringContainsString('Disallow: /reports', $robots);
        $this->assertStringContainsString('Disallow: /doctor', $robots);
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /verify/', $robots);
        $this->assertStringContainsString('Sitemap: http://draissabaslimane.com/sitemap.xml', $robots);

        $guide = MedicalGuide::where('slug_fr', 'hernie-discale-irm-faut-il-operer')->firstOrFail();

        $this->get('/sitemap.xml')
            ->assertStatus(200)
            ->assertSee('/fr/guides', false)
            ->assertSee('/ar/guides', false)
            ->assertSee('/fr/guides/'.$guide->slug_fr, false)
            ->assertSee('/ar/guides/'.$guide->slug_ar, false);
    }
}
