<?php

namespace Tests\Feature;

use App\Models\MedicalCase;
use App\Models\User;
use Database\Seeders\DoctorSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultationPlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_localized_homepages_render_with_seo_and_schema(): void
    {
        $this->seed(DoctorSeeder::class);
        $this->seed(PlanSeeder::class);

        $routes = [
            ['uri' => '/', 'lang' => 'fr', 'dir' => 'ltr', 'monogram' => '>AB<', 'notice' => 'Aucun paiement préalable requis'],
            ['uri' => '/en', 'lang' => 'en', 'dir' => 'ltr', 'monogram' => '>AB<', 'notice' => 'No upfront payment required.'],
            ['uri' => '/ar', 'lang' => 'ar', 'dir' => 'rtl', 'monogram' => '>ع<', 'notice' => 'لا يُطلب أي دفع مسبق'],
        ];

        foreach ($routes as $case) {
            $response = $this->get($case['uri']);

            $response->assertStatus(200);
            $response->assertSee('lang="'.$case['lang'].'"', false);
            $response->assertSee('dir="'.$case['dir'].'"', false);
            $response->assertSee($case['monogram'], false);
            $response->assertSee('id="open-file"', false);
            $response->assertSee('aspect-[16/9]', false);
            $response->assertSee('overflow-hidden', false);
            $response->assertSee('w-full h-full object-cover object-center', false);
            $response->assertSee('images/baslimane_banner.jpg', false);
            $response->assertDontSee('max-w-[240px]', false);
            $response->assertSee('5,000 DZD', false);
            $response->assertSee($case['notice'], false);
            $response->assertDontSee('id="pricing"', false);
            $response->assertDontSee('name="gateway"', false);
            $response->assertDontSee('مجاناً', false);
            $response->assertDontSee('Free Account', false);
            $response->assertSee('ltr:right-0 rtl:left-0', false);
            $response->assertSee('@click.outside="open = false"', false);
            $response->assertSee('rel="alternate" hreflang="fr"', false);
            $response->assertSee('rel="alternate" hreflang="en"', false);
            $response->assertSee('rel="alternate" hreflang="ar"', false);
            $response->assertSee('rel="alternate" hreflang="x-default"', false);
            $response->assertSee('"@type":"Physician"', false);
            $response->assertSee('"@type":"MedicalClinic"', false);
            $response->assertSee('"@type":"FAQPage"', false);
        }

        $this->get('/fr')->assertRedirect('/');
    }

    public function test_sitemap_xml_contains_trilingual_hreflang_alternates(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<xhtml:link rel="alternate" hreflang="fr"', false);
        $response->assertSee('<xhtml:link rel="alternate" hreflang="en"', false);
        $response->assertSee('<xhtml:link rel="alternate" hreflang="ar"', false);
    }

    public function test_patient_onboarding_from_landing_page_opens_account_and_draft_file(): void
    {
        $this->seed(DoctorSeeder::class);

        $response = $this->post('/en/open-file', [
            'name' => 'Karim Benali',
            'email' => 'karim.onboarding@example.com',
            'password' => 'SecurePass#2026',
            'anatomical_region' => 'Knee',
            'clinical_summary' => 'Persistent medial knee pain for 4 months with recent MRI showing meniscus signal.',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::where('email', 'karim.onboarding@example.com')->firstOrFail();
        $this->assertEquals('patient', $user->role);
        $this->assertEquals('en', $user->locale);

        $case = MedicalCase::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals('Knee', $case->anatomical_region);
        $this->assertEquals(MedicalCase::STATUS_DRAFT, $case->status);
    }

    public function test_chargily_webhook_verifies_hmac_signature_without_csrf(): void
    {
        $this->seed(DoctorSeeder::class);

        config()->set('services.chargily.secret', 'chargily_webhook_secret');

        $payload = json_encode(['type' => 'checkout.paid', 'data' => ['id' => 'chk_123']]);
        $validSig = hash_hmac('sha256', $payload, 'chargily_webhook_secret');

        $this->withHeaders(['signature' => 'invalid'])
            ->postJson('/webhooks/chargily', json_decode($payload, true))
            ->assertStatus(403);

        $this->call('POST', '/webhooks/chargily', [], [], [], [
            'HTTP_SIGNATURE' => $validSig,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertStatus(200)->assertJson(['received' => true]);
    }
}
