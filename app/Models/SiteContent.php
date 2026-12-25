<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDoctor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SiteContent extends Model
{
    use BelongsToDoctor;

    public const SECTION_KEYS = [
        'hero',
        'doctor_profile',
        'specialties',
        'clinical_steps',
        'faqs',
        'emergency_notice',
        'consultation_tiers',
    ];

    protected $fillable = [
        'doctor_id',
        'section_key',
        'content_ar',
        'content_fr',
        'content_en',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'content_ar' => 'array',
            'content_fr' => 'array',
            'content_en' => 'array',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Retrieve a localized content section from cache/database with clean translation fallback.
     *
     * @return array<string, mixed>
     */
    public static function getSection(string $key, string $locale, ?Doctor $doctor = null): array
    {
        $resolvedLocale = in_array($locale, ['fr', 'en', 'ar'], true) ? $locale : 'fr';
        $tenant = $doctor ?? currentDoctor();
        $doctorId = $tenant?->id;
        $defaults = self::defaultSection($key, $resolvedLocale, $tenant);

        if ($doctorId === null) {
            return $defaults;
        }

        $cacheKey = self::cacheKey($doctorId, $key);

        $cached = Cache::rememberForever($cacheKey, function () use ($doctorId, $key): ?array {
            if (! Schema::hasTable('site_contents')) {
                return null;
            }

            $record = self::withoutGlobalScope('doctor')
                ->where('doctor_id', $doctorId)
                ->where('section_key', $key)
                ->first();
            if (! $record) {
                return null;
            }

            return [
                'ar' => $record->content_ar ?? [],
                'fr' => $record->content_fr ?? [],
                'en' => $record->content_en ?? [],
            ];
        });

        if (! is_array($cached) || empty($cached[$resolvedLocale])) {
            return $defaults;
        }

        $stored = $cached[$resolvedLocale];
        $merged = $defaults;

        foreach ($stored as $field => $value) {
            if ($field === 'items' || $field === 'pillars') {
                if (is_array($value) && count($value) > 0) {
                    $merged[$field] = array_values($value);
                }

                continue;
            }

            if (is_string($value) && trim($value) !== '') {
                $merged[$field] = $value;
            } elseif (is_numeric($value)) {
                $merged[$field] = $value;
            }
        }

        return $merged;
    }

    public static function cacheKey(int $doctorId, string $key): string
    {
        return "site_content.doctor_{$doctorId}.{$key}";
    }

    public static function clearCache(string $key, ?int $doctorId = null): void
    {
        $resolvedId = $doctorId ?? currentDoctor()?->id;
        if ($resolvedId !== null) {
            Cache::forget(self::cacheKey($resolvedId, $key));
        }

        // Clean legacy global key if present
        Cache::forget("site_content.{$key}");
    }

    public static function clearAllCache(?int $doctorId = null): void
    {
        foreach (self::SECTION_KEYS as $key) {
            self::clearCache($key, $doctorId);
        }
    }

    /**
     * Build clean default values for a section strictly from localization dictionaries, tenant metadata & Plan rows.
     *
     * @return array<string, mixed>
     */
    public static function defaultSection(string $key, string $locale, ?Doctor $doctor = null): array
    {
        $tenant = $doctor ?? currentDoctor();

        return match ($key) {
            'hero' => [
                'badge' => __('hero_badge', [], $locale),
                'title' => __('hero_h1', [], $locale),
                'subtitle' => __('hero_subtitle', [], $locale),
                'cta_primary' => __('hero_cta_primary', [], $locale),
                'cta_secondary' => __('hero_cta_secondary', [], $locale),
                'pillars' => [
                    __('pillar_1', [], $locale),
                    __('pillar_2', [], $locale),
                    __('pillar_3', [], $locale),
                ],
            ],
            'doctor_profile' => [
                'name' => $tenant ? $tenant->localizedName($locale) : __('brand_name', [], $locale),
                'subtitle' => $tenant ? $tenant->localizedSpecialty($locale) : __('brand_subtitle', [], $locale),
                'cred_md_title' => __('cred_md_title', [], $locale),
                'cred_md_detail' => __('cred_md_detail', [], $locale),
                'cred_dems_title' => __('cred_dems_title', [], $locale),
                'cred_dems_detail' => __('cred_dems_detail', [], $locale),
            ],
            'specialties' => [
                'eyebrow' => __('spec_eyebrow', [], $locale),
                'heading' => __('spec_heading', [], $locale),
                'subheading' => __('spec_subheading', [], $locale),
                'items' => [
                    ['title' => __('spec_1_title', [], $locale), 'description' => __('spec_1_desc', [], $locale)],
                    ['title' => __('spec_2_title', [], $locale), 'description' => __('spec_2_desc', [], $locale)],
                    ['title' => __('spec_3_title', [], $locale), 'description' => __('spec_3_desc', [], $locale)],
                    ['title' => __('spec_4_title', [], $locale), 'description' => __('spec_4_desc', [], $locale)],
                ],
            ],
            'clinical_steps' => [
                'eyebrow' => __('proc_eyebrow', [], $locale),
                'heading' => __('proc_heading', [], $locale),
                'subheading' => __('proc_subheading', [], $locale),
                'items' => [
                    ['badge' => __('proc_1_badge', [], $locale), 'title' => __('proc_1_title', [], $locale), 'description' => __('proc_1_desc', [], $locale)],
                    ['badge' => __('proc_2_badge', [], $locale), 'title' => __('proc_2_title', [], $locale), 'description' => __('proc_2_desc', [], $locale)],
                    ['badge' => __('proc_3_badge', [], $locale), 'title' => __('proc_3_title', [], $locale), 'description' => __('proc_3_desc', [], $locale)],
                ],
            ],
            'faqs' => [
                'eyebrow' => __('faq_eyebrow', [], $locale),
                'heading' => __('faq_heading', [], $locale),
                'items' => [
                    ['question' => __('faq_q1', [], $locale), 'answer' => __('faq_a1', [], $locale)],
                    ['question' => __('faq_q2', [], $locale), 'answer' => __('faq_a2', [], $locale)],
                    ['question' => __('faq_q3', [], $locale), 'answer' => __('faq_a3', [], $locale)],
                    ['question' => __('faq_q4', [], $locale), 'answer' => __('faq_a4', [], $locale)],
                ],
            ],
            'emergency_notice' => [
                'title' => __('disclaimer_title', [], $locale),
                'body' => __('disclaimer_body', [], $locale),
            ],
            'consultation_tiers' => [
                'title' => __('portal_eligible_title', [], $locale),
                'subtitle' => __('portal_eligible_desc', [], $locale),
                'items' => Schema::hasTable('plans')
                    ? ($tenant
                        ? Plan::forDoctor($tenant)
                        : Plan::query())
                        ->where('is_active', true)
                        ->orderBy('price_dzd')
                        ->get()
                        ->map(fn (Plan $plan): array => [
                            'slug' => $plan->slug,
                            'name' => $plan->localizedName($locale),
                            'description' => $plan->localizedDescription($locale),
                            'price_dzd' => $plan->price_dzd,
                            'price_eur' => $plan->price_eur,
                            'price_usd' => $plan->price_usd,
                        ])
                        ->all()
                    : [],
            ],
            default => [],
        };
    }
}
