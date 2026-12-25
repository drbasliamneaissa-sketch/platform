<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Post;
use App\Models\SiteContent;
use App\Models\User;
use Database\Seeders\DoctorSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCmsAndArticlesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DoctorSeeder::class);
        $this->seed(PlanSeeder::class);
    }

    public function test_admin_routes_strictly_block_patients_and_assistants(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $assistant = User::factory()->assistant()->create();
        $doctor = User::factory()->doctor()->create();
        $admin = User::factory()->admin()->create();

        // Guests redirected
        $this->get('/admin/content')->assertRedirect('/login');
        $this->get('/admin/posts')->assertRedirect('/login');

        // Patients and assistants forbidden (403)
        foreach ([$patient, $assistant] as $restrictedUser) {
            $this->actingAs($restrictedUser)->get('/admin/content')->assertStatus(403);
            $this->actingAs($restrictedUser)->put('/admin/content', [])->assertStatus(403);
            $this->actingAs($restrictedUser)->get('/admin/posts')->assertStatus(403);
            $this->actingAs($restrictedUser)->post('/admin/posts', [])->assertStatus(403);
        }

        // Doctor & Admin allowed and see 3-tab navigation bar
        foreach ([$doctor, $admin] as $authorizedUser) {
            $this->actingAs($authorizedUser)
                ->withSession(['locale' => 'ar'])
                ->get('/admin/content')
                ->assertStatus(200)
                ->assertSee('الملفات السريرية', false)
                ->assertSee('إدارة المحتوى', false)
                ->assertSee('المقالات الطبية', false);

            $this->actingAs($authorizedUser)->get('/admin/posts')->assertStatus(200);
        }
    }

    public function test_admin_can_update_site_content_clear_cache_and_reflect_on_public_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $plan = Plan::where('slug', 'second-opinion')->firstOrFail();

        // Populate cache first with default fallback
        $defaultHeroAr = SiteContent::getSection('hero', 'ar');
        $this->assertNotEmpty($defaultHeroAr['title']);

        $response = $this->actingAs($admin)
            ->put('/admin/content', [
                'hero' => [
                    'ar' => [
                        'badge' => 'تقييم عظمي متخصص ومحدّث',
                        'title' => 'عنوان رئيسي جديد من لوحة الإدارة',
                        'subtitle' => 'وصف سريري محدّث لتقييم صور الرنين المغناطيسي.',
                        'cta_primary' => 'افتح ملفك الآن ←',
                        'cta_secondary' => 'خطوات المسار',
                        'pillars' => ['ميزة أولى', 'ميزة ثانية', 'ميزة ثالثة'],
                    ],
                    'fr' => [
                        'badge' => 'Expertise Orthopédique Actualisée',
                        'title' => 'Nouveau Titre Dynamique FR',
                        'subtitle' => 'Sous-titre clinique mis à jour.',
                        'cta_primary' => 'Ouvrir mon dossier →',
                        'cta_secondary' => 'Voir le processus',
                        'pillars' => ['Pilier FR 1', 'Pilier FR 2', 'Pilier FR 3'],
                    ],
                    'en' => [
                        'badge' => 'Updated Orthopedic Review',
                        'title' => 'New Dynamic Headline EN',
                        'subtitle' => 'Updated clinical evaluation subtitle.',
                        'cta_primary' => 'Open File Now →',
                        'cta_secondary' => 'Clinical Process',
                        'pillars' => ['Pillar EN 1', 'Pillar EN 2', 'Pillar EN 3'],
                    ],
                ],
                'faqs' => [
                    'ar' => [
                        'eyebrow' => 'الأسئلة',
                        'heading' => 'الأسئلة الشائعة المحدثة',
                        'items' => [
                            ['question' => 'سؤال مخصص من الإدارة؟', 'answer' => 'إجابة طبية موثقة ومحدثة.'],
                        ],
                    ],
                    'fr' => [
                        'eyebrow' => 'FAQ',
                        'heading' => 'Questions Fréquentes Mises à Jour',
                        'items' => [
                            ['question' => 'Question dynamique FR ?', 'answer' => 'Réponse médicale dynamique FR.'],
                        ],
                    ],
                    'en' => [
                        'eyebrow' => 'FAQ',
                        'heading' => 'Updated Clinical FAQ',
                        'items' => [
                            ['question' => 'Dynamic FAQ EN?', 'answer' => 'Updated medical answer EN.'],
                        ],
                    ],
                ],
                'plans' => [
                    $plan->slug => [
                        'price_dzd' => 5500,
                        'price_eur' => 8000,
                        'price_usd' => 8500,
                        'name_fr' => 'Avis Écrit Actualisé',
                        'name_en' => 'Updated Written Opinion',
                        'name_ar' => 'رأي مكتوب محدّث',
                    ],
                ],
            ]);

        $response->assertRedirect('/admin/content');

        // Plan price & localized title updated
        $plan->refresh();
        $this->assertEquals(5500, $plan->price_dzd);
        $this->assertSame('رأي مكتوب محدّث', $plan->localizedName('ar'));

        // Public landing pages render updated dynamic content immediately
        $this->get('/ar')
            ->assertStatus(200)
            ->assertSee('عنوان رئيسي جديد من لوحة الإدارة', false)
            ->assertSee('سؤال مخصص من الإدارة؟', false);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Nouveau Titre Dynamique FR', false)
            ->assertSee('Question dynamique FR ?', false);

        $this->get('/en')
            ->assertStatus(200)
            ->assertSee('New Dynamic Headline EN', false)
            ->assertSee('Dynamic FAQ EN?', false);
    }

    public function test_admin_posts_lifecycle_cover_upload_markdown_sanitization_and_public_articles(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $cover = UploadedFile::fake()->image('knee_guide.jpg', 1200, 630);

        // 1. Create Draft Post
        $this->actingAs($admin)
            ->post('/admin/posts', [
                'category' => 'knee',
                'cover_image' => $cover,
                'title_ar' => 'دليل التهاب مفصل الركبة',
                'title_fr' => 'Guide Gonarthrose du Genou',
                'title_en' => 'Knee Osteoarthritis Patient Guide',
                'excerpt_ar' => 'نظرة شاملة على خيارات العلاج التحفظي.',
                'excerpt_fr' => 'Approche conservatrice et lecture IRM.',
                'excerpt_en' => 'Conservative management before surgery.',
                'body_ar' => "## التشخيص\nشرح واضح <script>alert('xss')</script> للغضروف.",
                'body_fr' => "## Diagnostic\nExplication détaillée de l'IRM.",
                'body_en' => "## Diagnosis\nDetailed MRI guidance for patients.",
                'is_published' => '0',
            ])
            ->assertRedirect('/admin/posts');

        $post = Post::firstOrFail();
        $this->assertFalse($post->is_published);
        $this->assertNotNull($post->cover_image);
        Storage::disk('public')->assertExists($post->cover_image);

        // Unpublished drafts are 404 publicly
        $this->get('/en/articles/'.$post->slug_en)->assertStatus(404);

        // 2. Toggle publish -> live on all locales + sitemap
        $this->actingAs($admin)
            ->patch("/admin/posts/{$post->id}/toggle-publish")
            ->assertRedirect('/admin/posts');

        $post->refresh();
        $this->assertTrue($post->is_published);

        $this->get('/articles')->assertRedirect('/fr/articles');

        $this->get('/ar/articles?category=knee')
            ->assertStatus(200)
            ->assertSee('دليل التهاب مفصل الركبة', false);

        $this->get('/ar/articles?category=spine')
            ->assertStatus(200)
            ->assertDontSee('دليل التهاب مفصل الركبة', false);

        // Clean reading view with RTL, XSS-stripped Markdown, & portal CTA
        $this->get('/ar/articles/'.$post->slug_ar)
            ->assertStatus(200)
            ->assertSee('dir="rtl"', false)
            ->assertSee('دليل التهاب مفصل الركبة', false)
            ->assertDontSee('<script>alert', false)
            ->assertSee('/ar/#open-file', false)
            ->assertSee('rel="alternate" hreflang="fr"', false);

        $this->get('/fr/articles/'.$post->slug_fr)
            ->assertStatus(200)
            ->assertSee('Guide Gonarthrose du Genou', false);

        // Sitemap contains published articles
        $this->get('/sitemap.xml')
            ->assertStatus(200)
            ->assertSee('/en/articles/'.$post->slug_en, false);

        // 3. Admin deletes post -> cover removed
        $oldCover = $post->cover_image;
        $this->actingAs($admin)
            ->delete("/admin/posts/{$post->id}")
            ->assertRedirect('/admin/posts');

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        Storage::disk('public')->assertMissing($oldCover);
    }
}
