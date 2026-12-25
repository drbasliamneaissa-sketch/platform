<?php

namespace App\View\Components;

use App\Models\MedicalGuide;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class SchemaJsonLd extends Component
{
    /**
     * @param  array<int, array<string, mixed>>  $faqs
     * @param  array<string, mixed>  $doctorProfile
     */
    public function __construct(
        public string $locale,
        public string $canonicalUrl,
        public string $description,
        public bool $isLandingPage = false,
        public bool $isPricingPage = false,
        public bool $isGuidePage = false,
        public ?MedicalGuide $guide = null,
        public array $faqs = [],
        public array $doctorProfile = [],
    ) {}

    public function render(): View
    {
        $doctor = currentDoctor();
        $baseUrl = rtrim(url('/'), '/');
        $physicianName = $doctor
            ? $doctor->localizedName($this->locale)
            : ($this->doctorProfile['name'] ?? __('brand_name', [], $this->locale));
        $addressLocality = $doctor?->clinic_city ?: (string) config('services.medical_desk.address_locality', 'El Guerrara');
        $addressRegion = (string) config('services.medical_desk.address_region', 'Ghardaia');
        $addressCountry = $doctor?->clinic_country ?: (string) config('services.medical_desk.address_country', 'DZ');
        $sameAs = ($doctor && is_array($doctor->same_as))
            ? array_values(array_filter($doctor->same_as))
            : config('services.medical_desk.same_as', []);
        $telephone = $doctor?->phone ?: (string) config('services.medical_desk.telephone', '');
        $email = $doctor?->email ?: (string) config('services.medical_desk.email', '');
        $imageUrl = $doctor?->photoUrl() ?? '';
        $languages = $doctor ? $doctor->availableLanguageNames() : ['Arabic', 'French'];
        $alumni = ($doctor && is_array($doctor->alumni_of))
            ? array_map(fn (string $name): array => ['@type' => 'CollegeOrUniversity', 'name' => $name], array_values(array_filter($doctor->alumni_of)))
            : [];
        $alternateNames = array_values(array_unique(array_filter([
            $doctor?->full_name,
            $doctor?->full_name_ar,
        ])));

        $postalAddress = [
            '@type' => 'PostalAddress',
            'addressLocality' => $addressLocality,
            'addressRegion' => $addressRegion,
            'addressCountry' => $addressCountry,
        ];

        $specialties = $doctor
            ? $doctor->specialtiesList()
            : ['Orthopedic', 'PhysicalMedicine', 'Rehabilitation'];

        $physicianNode = [
            '@type' => 'Physician',
            '@id' => "{$baseUrl}/#physician",
            'name' => $physicianName,
            'url' => $baseUrl.'/',
            'telephone' => $telephone,
            'email' => $email,
            'medicalSpecialty' => $specialties,
            'availableLanguage' => $languages,
            'address' => $postalAddress,
            'worksFor' => ['@id' => "{$baseUrl}/#clinic"],
        ];

        if (! empty($alternateNames)) {
            $physicianNode['alternateName'] = $alternateNames;
        }
        if ($imageUrl !== '') {
            $physicianNode['image'] = $imageUrl;
        }
        if (! empty($alumni)) {
            $physicianNode['alumniOf'] = $alumni;
        }

        $clinicNode = [
            '@type' => 'MedicalClinic',
            '@id' => "{$baseUrl}/#clinic",
            'name' => $doctor?->clinic_name ?: $physicianName,
            'url' => $baseUrl.'/',
            'telephone' => $telephone,
            'medicalSpecialty' => $specialties,
            'availableLanguage' => $languages,
            'address' => $postalAddress,
            'areaServed' => 'Worldwide',
        ];

        if ($imageUrl !== '') {
            $clinicNode['image'] = $imageUrl;
        }

        if (! empty($sameAs)) {
            $physicianNode['sameAs'] = array_values($sameAs);
            $clinicNode['sameAs'] = array_values($sameAs);
        }

        $graph = [$physicianNode, $clinicNode];

        if ($this->isLandingPage || $this->isPricingPage) {
            $faqEntities = collect($this->faqs)
                ->filter(fn ($item): bool => is_array($item) && filled($item['question'] ?? '') && filled($item['answer'] ?? ''))
                ->map(fn (array $item): array => [
                    '@type' => 'Question',
                    'name' => $item['question'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $item['answer'],
                    ],
                ])
                ->values()
                ->all();

            // Include core pricing & triage-gate Q&A when rendering FAQPage on pricing or if absent
            $triagePricingQuestion = __('fee_box_title', [], $this->locale);
            $triagePricingAnswer = __('fee_box_notice', [], $this->locale);
            $hasPricingFaq = collect($faqEntities)->contains(
                fn (array $entity): bool => str_contains(mb_strtolower($entity['name']), 'fee')
                    || str_contains(mb_strtolower($entity['name']), 'honoraire')
                    || str_contains($entity['name'], 'الرسوم')
                    || str_contains($entity['name'], 'أتعاب')
            );

            if (! $hasPricingFaq && filled($triagePricingQuestion) && filled($triagePricingAnswer)) {
                $faqEntities[] = [
                    '@type' => 'Question',
                    'name' => $triagePricingQuestion,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $triagePricingAnswer,
                    ],
                ];
            }

            if (! empty($faqEntities)) {
                $graph[] = [
                    '@type' => 'FAQPage',
                    '@id' => "{$this->canonicalUrl}#faq",
                    'mainEntity' => $faqEntities,
                ];
            }
        }

        if ($this->isGuidePage && $this->guide !== null) {
            $guideLocale = $this->guide->schemaLanguage($this->locale);
            $graph[] = [
                '@type' => 'MedicalWebPage',
                '@id' => "{$this->canonicalUrl}#medical-webpage",
                'url' => $this->canonicalUrl,
                'name' => $this->guide->localizedTitle($guideLocale),
                'headline' => $this->guide->localizedTitle($guideLocale),
                'description' => $this->guide->localizedDirectAnswer($guideLocale),
                'inLanguage' => $guideLocale,
                'dateModified' => ($this->guide->last_reviewed_at ?? $this->guide->updated_at ?? now())->toDateString(),
                'author' => ['@id' => "{$baseUrl}/#physician"],
                'reviewedBy' => ['@id' => "{$baseUrl}/#physician"],
                'publisher' => ['@id' => "{$baseUrl}/#clinic"],
            ];
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];

        return view('components.schema-jsonld', [
            'schemaJson' => json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }
}
