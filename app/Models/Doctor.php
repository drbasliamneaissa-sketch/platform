<?php

namespace App\Models;

use Database\Factories\DoctorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    /** @use HasFactory<DoctorFactory> */
    use HasFactory;

    public const SUB_TRIAL = 'trial';

    public const SUB_ACTIVE = 'active';

    public const SUB_PAST_DUE = 'past_due';

    public const SUB_SUSPENDED = 'suspended';

    public const SUB_CANCELLED = 'cancelled';

    public const SUBSCRIPTION_STATUSES = [
        self::SUB_TRIAL,
        self::SUB_ACTIVE,
        self::SUB_PAST_DUE,
        self::SUB_SUSPENDED,
        self::SUB_CANCELLED,
    ];

    protected $attributes = [
        'clinic_country' => 'DZ',
        'purge_days' => 7,
        'default_sla_hours' => 72,
        'subscription_status' => self::SUB_ACTIVE,
        'is_active' => true,
        'locales_allowed' => '["fr","ar","en"]',
    ];

    protected $fillable = [
        'slug',
        'full_name',
        'full_name_ar',
        'specialty',
        'specialty_ar',
        'specialties',
        'intake_topics',
        'order_number',
        'clinic_name',
        'clinic_city',
        'clinic_country',
        'email',
        'phone',
        'whatsapp_url',
        'same_as',
        'alumni_of',
        'signature_path',
        'photo_path',
        'brand_color',
        'locales_allowed',
        'purge_days',
        'default_sla_hours',
        'subscription_status',
        'subscription_ends_at',
        'is_active',
        'onboarded_at',
        'chargily_mode',
        'chargily_base_url',
        'chargily_public_key',
        'chargily_secret_key',
        'stripe_key',
        'stripe_secret',
        'stripe_webhook_secret',
        'paypal_mode',
        'paypal_base_url',
        'paypal_client_id',
        'paypal_secret',
        'paypal_webhook_id',
    ];

    protected $hidden = [
        'chargily_public_key',
        'chargily_secret_key',
        'stripe_key',
        'stripe_secret',
        'stripe_webhook_secret',
        'paypal_client_id',
        'paypal_secret',
        'paypal_webhook_id',
    ];

    protected function casts(): array
    {
        return [
            'specialties' => 'array',
            'intake_topics' => 'array',
            'same_as' => 'array',
            'alumni_of' => 'array',
            'locales_allowed' => 'array',
            'purge_days' => 'integer',
            'default_sla_hours' => 'integer',
            'subscription_ends_at' => 'datetime',
            'is_active' => 'boolean',
            'onboarded_at' => 'datetime',
            'chargily_public_key' => 'encrypted',
            'chargily_secret_key' => 'encrypted',
            'stripe_key' => 'encrypted',
            'stripe_secret' => 'encrypted',
            'stripe_webhook_secret' => 'encrypted',
            'paypal_client_id' => 'encrypted',
            'paypal_secret' => 'encrypted',
            'paypal_webhook_id' => 'encrypted',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class);
    }

    public function medicalCases(): HasMany
    {
        return $this->hasMany(MedicalCase::class);
    }

    public function medicalCaseFiles(): HasMany
    {
        return $this->hasMany(MedicalCaseFile::class);
    }

    public function medicalReports(): HasMany
    {
        return $this->hasMany(MedicalReport::class);
    }

    public function clinicalSnippets(): HasMany
    {
        return $this->hasMany(ClinicalSnippet::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function medicalGuides(): HasMany
    {
        return $this->hasMany(MedicalGuide::class);
    }

    public function siteContents(): HasMany
    {
        return $this->hasMany(SiteContent::class);
    }

    public function platformSubscriptions(): HasMany
    {
        return $this->hasMany(PlatformSubscription::class)->latest('starts_at');
    }

    public function hasActiveSubscription(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if (! in_array($this->subscription_status, [self::SUB_TRIAL, self::SUB_ACTIVE], true)) {
            return false;
        }

        return $this->subscription_ends_at === null || $this->subscription_ends_at->isFuture();
    }

    public function isDefaultTenant(): bool
    {
        return $this->slug === (string) config('tenancy.default_slug', 'baslimane');
    }

    /**
     * @return array{mode: string, base_url: string, public: string, secret: string}
     */
    public function chargilyConfig(): array
    {
        $fallback = $this->isDefaultTenant();

        return [
            'mode' => (string) ($this->chargily_mode ?: ($fallback ? config('services.chargily.mode', 'test') : 'test')),
            'base_url' => (string) ($this->chargily_base_url ?: ($fallback ? config('services.chargily.base_url', 'https://pay.chargily.net/test/api/v2') : 'https://pay.chargily.net/test/api/v2')),
            'public' => (string) ($this->chargily_public_key ?: ($fallback ? config('services.chargily.public', '') : '')),
            'secret' => (string) ($this->chargily_secret_key ?: ($fallback ? config('services.chargily.secret', '') : '')),
        ];
    }

    /**
     * @return array{key: string, secret: string, webhook_secret: string}
     */
    public function stripeConfig(): array
    {
        $fallback = $this->isDefaultTenant();

        return [
            'key' => (string) ($this->stripe_key ?: ($fallback ? config('services.stripe.key', '') : '')),
            'secret' => (string) ($this->stripe_secret ?: ($fallback ? config('services.stripe.secret', '') : '')),
            'webhook_secret' => (string) ($this->stripe_webhook_secret ?: ($fallback ? config('services.stripe.webhook_secret', '') : '')),
        ];
    }

    /**
     * @return array{mode: string, base_url: string, client_id: string, secret: string, webhook_id: string}
     */
    public function paypalConfig(): array
    {
        $fallback = $this->isDefaultTenant();

        return [
            'mode' => (string) ($this->paypal_mode ?: ($fallback ? config('services.paypal.mode', 'sandbox') : 'sandbox')),
            'base_url' => (string) ($this->paypal_base_url ?: ($fallback ? config('services.paypal.base_url', 'https://api-m.sandbox.paypal.com') : 'https://api-m.sandbox.paypal.com')),
            'client_id' => (string) ($this->paypal_client_id ?: ($fallback ? config('services.paypal.client_id', '') : '')),
            'secret' => (string) ($this->paypal_secret ?: ($fallback ? config('services.paypal.secret', '') : '')),
            'webhook_id' => (string) ($this->paypal_webhook_id ?: ($fallback ? config('services.paypal.webhook_id', '') : '')),
        ];
    }

    public function localizedName(string $locale): string
    {
        if ($locale === 'ar' && filled($this->full_name_ar)) {
            return (string) $this->full_name_ar;
        }

        return (string) $this->full_name;
    }

    public function localizedSpecialty(string $locale): string
    {
        if ($locale === 'ar' && filled($this->specialty_ar)) {
            return (string) $this->specialty_ar;
        }

        return (string) $this->specialty;
    }

    public function monogram(string $locale = 'fr'): string
    {
        if ($locale === 'ar' && $this->slug === 'baslimane') {
            return 'ع';
        }

        $clean = preg_replace('/^(Dr\.?|Docteur|د\.?)\s+/iu', '', trim((string) $this->full_name)) ?? '';
        $parts = preg_split('/\s+/u', trim($clean)) ?: [];
        $letters = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            if ($part !== '') {
                $letters .= mb_strtoupper(mb_substr($part, 0, 1));
            }
        }

        return $letters !== '' ? $letters : 'MD';
    }

    public function photoUrl(): ?string
    {
        if (! filled($this->photo_path)) {
            return null;
        }

        if (str_starts_with((string) $this->photo_path, 'http://') || str_starts_with((string) $this->photo_path, 'https://')) {
            return (string) $this->photo_path;
        }

        return asset((string) $this->photo_path);
    }

    public function clinicLocation(): string
    {
        $parts = array_filter([
            $this->clinic_city,
            $this->clinic_country,
        ]);

        return implode(', ', $parts);
    }

    /**
     * @return list<string>
     */
    public function availableLanguageNames(): array
    {
        $map = [
            'ar' => 'Arabic',
            'fr' => 'French',
            'en' => 'English',
        ];

        $allowed = is_array($this->locales_allowed) ? $this->locales_allowed : ['fr', 'ar'];

        return array_values(array_filter(array_map(fn (string $code): ?string => $map[$code] ?? null, $allowed)));
    }

    /**
     * Structured list of one or more medical specialties for UI badges and Schema.org JSON-LD.
     *
     * @return list<string>
     */
    public function specialtiesList(): array
    {
        if (is_array($this->specialties)) {
            $cleaned = array_values(array_filter(array_map(
                fn ($item): string => trim((string) $item),
                $this->specialties
            )));
            if (! empty($cleaned)) {
                return $cleaned;
            }
        }

        return filled($this->specialty) ? [trim((string) $this->specialty)] : ['Medicine'];
    }

    /**
     * Per-doctor patient intake topics (falls back to orthopedic regions when not customized).
     *
     * @return list<string>
     */
    public function intakeTopics(): array
    {
        if (is_array($this->intake_topics)) {
            $cleaned = array_values(array_filter(array_map(
                fn ($item): string => trim((string) $item),
                $this->intake_topics
            )));
            if (! empty($cleaned)) {
                return $cleaned;
            }
        }

        return MedicalCase::ANATOMICAL_REGIONS;
    }

    public function allowsLocale(string $locale): bool
    {
        $allowed = is_array($this->locales_allowed) && ! empty($this->locales_allowed)
            ? $this->locales_allowed
            : ['fr', 'ar', 'en'];

        return in_array($locale, $allowed, true);
    }

    public function fallbackLocale(): string
    {
        $allowed = is_array($this->locales_allowed) && ! empty($this->locales_allowed)
            ? array_values($this->locales_allowed)
            : ['fr'];

        return (string) ($allowed[0] ?? 'fr');
    }
}
