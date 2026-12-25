<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\Plan;
use App\Models\PlatformSubscription;
use App\Models\SiteContent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Atomic provisioning service ensuring every new doctor tenant automatically inherits:
 * - Second-opinion workflow, workspace, signing & QR verification
 * - Multi-specialty metadata & configurable intake topics
 * - Neutral starter CMS sections (zero cross-doctor copy leaks)
 * - Editable consultation plans with pricing & SLA turnaround hours
 * - Law 18-07 consent, retention (purge_days) & isolated storage
 * - Optional fixed SaaS subscription (zero commission per dossier)
 */
class DoctorProvisioningService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function provision(
        array $data,
        ?UploadedFile $photo = null,
        ?UploadedFile $signature = null,
    ): Doctor {
        return DB::transaction(function () use ($data, $photo, $signature): Doctor {
            $specialties = $this->parseList($data['specialties_input'] ?? null, (string) $data['specialty']);
            $intakeTopics = $this->parseList($data['intake_topics_input'] ?? null);
            $localesAllowed = $this->sanitizeLocales($data['locales_allowed'] ?? ['fr', 'ar', 'en']);
            $defaultSla = max(12, (int) ($data['default_sla_hours'] ?? 72));
            $purgeDays = max(1, (int) ($data['purge_days'] ?? 7));

            $doctor = Doctor::create([
                'slug' => Str::slug((string) $data['slug']),
                'full_name' => trim((string) $data['full_name']),
                'full_name_ar' => filled($data['full_name_ar'] ?? null) ? trim((string) $data['full_name_ar']) : null,
                'specialty' => trim((string) $data['specialty']),
                'specialty_ar' => filled($data['specialty_ar'] ?? null) ? trim((string) $data['specialty_ar']) : null,
                'specialties' => $specialties,
                'intake_topics' => ! empty($intakeTopics) ? $intakeTopics : null,
                'order_number' => trim((string) $data['order_number']),
                'clinic_name' => trim((string) $data['clinic_name']),
                'clinic_city' => trim((string) $data['clinic_city']),
                'clinic_country' => strtoupper(trim((string) ($data['clinic_country'] ?? 'DZ'))),
                'email' => filled($data['email'] ?? null) ? trim((string) $data['email']) : null,
                'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
                'whatsapp_url' => filled($data['whatsapp_url'] ?? null) ? trim((string) $data['whatsapp_url']) : null,
                'brand_color' => filled($data['brand_color'] ?? null) ? trim((string) $data['brand_color']) : '#003366',
                'locales_allowed' => $localesAllowed,
                'purge_days' => $purgeDays,
                'default_sla_hours' => $defaultSla,
                'subscription_status' => (string) ($data['subscription_status'] ?? Doctor::SUB_ACTIVE),
                'subscription_ends_at' => $data['subscription_ends_at'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'onboarded_at' => now(),
                'chargily_mode' => $this->nullableTrim($data['chargily_mode'] ?? null),
                'chargily_base_url' => $this->nullableTrim($data['chargily_base_url'] ?? null),
                'chargily_public_key' => $this->nullableTrim($data['chargily_public_key'] ?? null),
                'chargily_secret_key' => $this->nullableTrim($data['chargily_secret_key'] ?? null),
                'stripe_key' => $this->nullableTrim($data['stripe_key'] ?? null),
                'stripe_secret' => $this->nullableTrim($data['stripe_secret'] ?? null),
                'stripe_webhook_secret' => $this->nullableTrim($data['stripe_webhook_secret'] ?? null),
                'paypal_mode' => $this->nullableTrim($data['paypal_mode'] ?? null),
                'paypal_base_url' => $this->nullableTrim($data['paypal_base_url'] ?? null),
                'paypal_client_id' => $this->nullableTrim($data['paypal_client_id'] ?? null),
                'paypal_secret' => $this->nullableTrim($data['paypal_secret'] ?? null),
                'paypal_webhook_id' => $this->nullableTrim($data['paypal_webhook_id'] ?? null),
            ]);

            $this->storeBrandingFiles($doctor, $photo, $signature);

            // Create primary doctor login account linked strictly to this tenant
            User::create([
                'doctor_id' => $doctor->id,
                'name' => $doctor->full_name,
                'email' => trim((string) $data['doctor_account_email']),
                'phone' => $doctor->phone,
                'role' => 'doctor',
                'locale' => $doctor->fallbackLocale(),
                'email_verified_at' => now(),
                'password' => Hash::make((string) $data['doctor_account_password']),
            ]);

            // Optional assistant intake account
            if (filled($data['assistant_account_email'] ?? null) && filled($data['assistant_account_password'] ?? null)) {
                User::create([
                    'doctor_id' => $doctor->id,
                    'name' => filled($data['assistant_account_name'] ?? null)
                        ? trim((string) $data['assistant_account_name'])
                        : 'Assistant — '.$doctor->full_name,
                    'email' => trim((string) $data['assistant_account_email']),
                    'role' => 'assistant',
                    'locale' => $doctor->fallbackLocale(),
                    'email_verified_at' => now(),
                    'password' => Hash::make((string) $data['assistant_account_password']),
                ]);
            }

            $this->seedStarterPlans($doctor, $data);
            $this->seedStarterSiteContents($doctor);

            // Optional initial fixed SaaS subscription record (zero commission)
            if (filled($data['saas_plan_name'] ?? null) && isset($data['saas_amount']) && $data['saas_amount'] !== '') {
                PlatformSubscription::create([
                    'doctor_id' => $doctor->id,
                    'plan_name' => trim((string) $data['saas_plan_name']),
                    'billing_cycle' => (string) ($data['saas_billing_cycle'] ?? 'monthly'),
                    'amount' => max(0, (int) $data['saas_amount']),
                    'currency' => strtoupper(trim((string) ($data['saas_currency'] ?? 'DZD'))),
                    'status' => PlatformSubscription::STATUS_ACTIVE,
                    'starts_at' => now(),
                    'ends_at' => $doctor->subscription_ends_at,
                    'notes' => 'Initial subscription created during onboarding',
                ]);
            }

            return $doctor;
        });
    }

    /**
     * Update an existing doctor tenant without overwriting encrypted payment secrets left blank.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(
        Doctor $doctor,
        array $data,
        ?UploadedFile $photo = null,
        ?UploadedFile $signature = null,
    ): Doctor {
        return DB::transaction(function () use ($doctor, $data, $photo, $signature): Doctor {
            $specialties = $this->parseList($data['specialties_input'] ?? null, (string) $data['specialty']);
            $intakeTopics = $this->parseList($data['intake_topics_input'] ?? null);
            $localesAllowed = $this->sanitizeLocales($data['locales_allowed'] ?? $doctor->locales_allowed ?? ['fr', 'ar', 'en']);

            $updates = [
                'full_name' => trim((string) $data['full_name']),
                'full_name_ar' => filled($data['full_name_ar'] ?? null) ? trim((string) $data['full_name_ar']) : null,
                'specialty' => trim((string) $data['specialty']),
                'specialty_ar' => filled($data['specialty_ar'] ?? null) ? trim((string) $data['specialty_ar']) : null,
                'specialties' => $specialties,
                'intake_topics' => ! empty($intakeTopics) ? $intakeTopics : null,
                'order_number' => trim((string) $data['order_number']),
                'clinic_name' => trim((string) $data['clinic_name']),
                'clinic_city' => trim((string) $data['clinic_city']),
                'clinic_country' => strtoupper(trim((string) ($data['clinic_country'] ?? 'DZ'))),
                'email' => filled($data['email'] ?? null) ? trim((string) $data['email']) : null,
                'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
                'whatsapp_url' => filled($data['whatsapp_url'] ?? null) ? trim((string) $data['whatsapp_url']) : null,
                'brand_color' => filled($data['brand_color'] ?? null) ? trim((string) $data['brand_color']) : '#003366',
                'locales_allowed' => $localesAllowed,
                'purge_days' => max(1, (int) ($data['purge_days'] ?? $doctor->purge_days ?? 7)),
                'default_sla_hours' => max(12, (int) ($data['default_sla_hours'] ?? $doctor->default_sla_hours ?? 72)),
                'chargily_mode' => $this->nullableTrim($data['chargily_mode'] ?? null) ?? $doctor->chargily_mode,
                'chargily_base_url' => $this->nullableTrim($data['chargily_base_url'] ?? null) ?? $doctor->chargily_base_url,
                'paypal_mode' => $this->nullableTrim($data['paypal_mode'] ?? null) ?? $doctor->paypal_mode,
                'paypal_base_url' => $this->nullableTrim($data['paypal_base_url'] ?? null) ?? $doctor->paypal_base_url,
            ];

            // Only update encrypted credentials when a new non-empty value is supplied
            $secretFields = [
                'chargily_public_key',
                'chargily_secret_key',
                'stripe_key',
                'stripe_secret',
                'stripe_webhook_secret',
                'paypal_client_id',
                'paypal_secret',
                'paypal_webhook_id',
            ];

            foreach ($secretFields as $field) {
                $value = $this->nullableTrim($data[$field] ?? null);
                if ($value !== null) {
                    $updates[$field] = $value;
                }
            }

            $doctor->update($updates);

            $this->storeBrandingFiles($doctor, $photo, $signature);

            SiteContent::clearAllCache($doctor->id);

            return $doctor->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedStarterPlans(Doctor $doctor, array $data): void
    {
        $baseDzd = max(100, (int) ($data['starter_price_dzd'] ?? 5000));
        $baseEurCents = max(100, (int) ($data['starter_price_eur'] ?? 75) * 100);
        $baseUsdCents = max(100, (int) ($data['starter_price_usd'] ?? 79) * 100);
        $baseSla = max(12, (int) $doctor->default_sla_hours);
        $prioritySla = max(12, (int) round($baseSla / 2));

        $plans = [
            [
                'slug' => 'second-opinion',
                'name' => [
                    'fr' => 'Deuxième Avis Médical Écrit',
                    'en' => 'Written Medical Second Opinion',
                    'ar' => 'رأي طبي ثانٍ مكتوب',
                ],
                'description' => [
                    'fr' => "Analyse complète de votre dossier avec rapport écrit signé et vérifié par QR code sous {$baseSla}h.",
                    'en' => "Comprehensive review of your medical dossier with a signed, QR-verified PDF report within {$baseSla}h.",
                    'ar' => "دراسة شاملة لملفك الطبي مع تقرير مكتوب وموقّع وموثق برمز QR خلال {$baseSla} ساعة.",
                ],
                'price_dzd' => $baseDzd,
                'price_eur' => $baseEurCents,
                'price_usd' => $baseUsdCents,
                'billing_cycle' => 'one_time',
                'sla_hours' => $baseSla,
                'features' => [
                    'fr' => ['Revue clinique approfondie de votre dossier', 'Rapport structuré PDF vérifié par QR code', 'Orientation thérapeutique claire'],
                    'en' => ['Thorough specialist dossier review', 'Structured QR-verified PDF report', 'Clear next-step therapeutic guidance'],
                    'ar' => ['مراجعة سريرية دقيقة لملفك الطبي', 'تقرير طبي منظم بصيغة PDF موثق برمز QR', 'توجيه علاجي واضح للخطوات القادمة'],
                ],
                'is_active' => true,
            ],
            [
                'slug' => 'video-consultation',
                'name' => [
                    'fr' => 'Consultation Vidéo Approfondie (45 min)',
                    'en' => 'Comprehensive Video Consultation (45 min)',
                    'ar' => 'استشارة فيديو شاملة (45 دقيقة)',
                ],
                'description' => [
                    'fr' => "Échange vidéo direct de 45 minutes avec {$doctor->full_name} et compte-rendu PDF signé sous {$baseSla}h.",
                    'en' => "Direct 45-minute video consultation with {$doctor->full_name} and signed PDF summary within {$baseSla}h.",
                    'ar' => "استشارة طبية مباشرة عبر الفيديو لمدة 45 دقيقة مع {$doctor->localizedName('ar')} وتقرير PDF موقّع.",
                ],
                'price_dzd' => (int) round($baseDzd * 1.4),
                'price_eur' => (int) round($baseEurCents * 1.6),
                'price_usd' => (int) round($baseUsdCents * 1.6),
                'billing_cycle' => 'one_time',
                'sla_hours' => $baseSla,
                'features' => [
                    'fr' => ['Échange vidéo direct de 45 minutes', 'Revue commentée de vos examens', 'Rapport médical écrit (PDF + QR)'],
                    'en' => ['45-minute direct specialist video call', 'Guided walkthrough of your exams', 'Written medical report (PDF + QR)'],
                    'ar' => ['جلسة استشارية مباشرة عبر الفيديو لمدة 45 دقيقة', 'مراجعة تفاعلية للتحاليل والأشعة', 'تقرير طبي مكتوب (PDF + QR)'],
                ],
                'is_active' => true,
            ],
            [
                'slug' => 'priority-case',
                'name' => [
                    'fr' => 'Dossier Complexe & Avis Prioritaire',
                    'en' => 'Complex Case & Priority Review',
                    'ar' => 'ملف معقد ومراجعة ذات أولوية',
                ],
                'description' => [
                    'fr' => "Évaluation prioritaire sous {$prioritySla}h avec suivi structuré à 30 jours.",
                    'en' => "Priority specialist evaluation within {$prioritySla}h including structured 30-day follow-up.",
                    'ar' => "تقييم طبي ذو أولوية خلال {$prioritySla} ساعة مع متابعة منظمة لمدة 30 يوماً.",
                ],
                'price_dzd' => (int) round($baseDzd * 2.4),
                'price_eur' => (int) round($baseEurCents * 3.0),
                'price_usd' => (int) round($baseUsdCents * 3.0),
                'billing_cycle' => 'monthly',
                'sla_hours' => $prioritySla,
                'features' => [
                    'fr' => ["Réponse prioritaire sous {$prioritySla}h", 'Suivi évolutif pendant 30 jours', 'Synthèse PDF vérifiée pour votre médecin traitant'],
                    'en' => ["Priority turnaround within {$prioritySla}h", '30-day clinical progress follow-up', 'Verified PDF summary for your local physician'],
                    'ar' => ["رد ذو أولوية خلال {$prioritySla} ساعة", 'متابعة تطور الحالة لمدة 30 يوماً', 'ملخص PDF موثق لطبيبك المعالج'],
                ],
                'is_active' => true,
            ],
        ];

        foreach ($plans as $planData) {
            Plan::withoutGlobalScope('doctor')->create(array_merge($planData, [
                'doctor_id' => $doctor->id,
            ]));
        }
    }

    private function seedStarterSiteContents(Doctor $doctor): void
    {
        $specialtiesText = implode(' · ', $doctor->specialtiesList());
        $nameFr = $doctor->full_name;
        $nameAr = $doctor->localizedName('ar');
        $specFr = $doctor->specialty;
        $specAr = $doctor->localizedSpecialty('ar');
        $sla = (int) $doctor->default_sla_hours;
        $purgeDays = (int) $doctor->purge_days;

        $sections = [
            'hero' => [
                'fr' => [
                    'badge' => $specFr,
                    'title' => "Deuxième avis médical spécialisé avec {$nameFr}",
                    'subtitle' => "Déposez votre dossier médical en toute confidentialité. Aucun paiement préalable : le règlement n'est activé qu'après validation de votre triage clinique (délai indicatif {$sla}h).",
                    'cta_primary' => 'Ouvrir mon dossier médical',
                    'cta_secondary' => 'Découvrir le parcours',
                    'pillars' => [
                        "Spécialités : {$specialtiesText}",
                        "N° d'Ordre : {$doctor->order_number} · {$doctor->clinic_city}",
                        "Rapport PDF signé & vérifié par QR code ({$sla}h)",
                    ],
                ],
                'en' => [
                    'badge' => $specFr,
                    'title' => "Specialist medical second opinion with {$nameFr}",
                    'subtitle' => "Submit your medical dossier privately. No upfront payment required: payment unlocks only after clinical triage approves your file (typical turnaround {$sla}h).",
                    'cta_primary' => 'Open your medical file',
                    'cta_secondary' => 'How it works',
                    'pillars' => [
                        "Specialties: {$specialtiesText}",
                        "License: {$doctor->order_number} · {$doctor->clinic_city}",
                        "Signed QR-verified PDF report ({$sla}h)",
                    ],
                ],
                'ar' => [
                    'badge' => $specAr,
                    'title' => "رأي طبي ثانٍ متخصص مع {$nameAr}",
                    'subtitle' => "أرسل ملفك الطبي بسرية تامة. لا يُطلب أي دفع مسبق: يُفعّل الدفع فقط بعد قبول ملفك في الفرز السريري (المدة التقديرية {$sla} ساعة).",
                    'cta_primary' => 'افتح ملفك الطبي',
                    'cta_secondary' => 'خطوات العمل',
                    'pillars' => [
                        "التخصصات: {$specAr}",
                        "رقم التسجيل: {$doctor->order_number} · {$doctor->clinic_city}",
                        "تقرير PDF موقّع وموثق برمز QR ({$sla} ساعة)",
                    ],
                ],
            ],
            'doctor_profile' => [
                'fr' => [
                    'name' => $nameFr,
                    'subtitle' => $specFr,
                    'cred_md_title' => 'Médecin Spécialiste',
                    'cred_md_detail' => "N° d'Ordre : {$doctor->order_number}",
                    'cred_dems_title' => $doctor->clinic_name,
                    'cred_dems_detail' => $doctor->clinicLocation(),
                ],
                'en' => [
                    'name' => $nameFr,
                    'subtitle' => $specFr,
                    'cred_md_title' => 'Specialist Physician',
                    'cred_md_detail' => "Order Number: {$doctor->order_number}",
                    'cred_dems_title' => $doctor->clinic_name,
                    'cred_dems_detail' => $doctor->clinicLocation(),
                ],
                'ar' => [
                    'name' => $nameAr,
                    'subtitle' => $specAr,
                    'cred_md_title' => 'طبيب أخصائي',
                    'cred_md_detail' => "رقم التسجيل: {$doctor->order_number}",
                    'cred_dems_title' => $doctor->clinic_name,
                    'cred_dems_detail' => $doctor->clinicLocation(),
                ],
            ],
            'specialties' => [
                'fr' => [
                    'eyebrow' => 'Spécialités',
                    'heading' => 'Domaines pris en charge',
                    'subheading' => 'Évaluation clinique structurée et second avis argumenté.',
                    'items' => array_map(fn (string $s): array => [
                        'title' => $s,
                        'description' => "Analyse de dossier et avis spécialisé en {$s}.",
                    ], array_slice($doctor->specialtiesList(), 0, 4)),
                ],
                'en' => [
                    'eyebrow' => 'Specialties',
                    'heading' => 'Clinical areas covered',
                    'subheading' => 'Structured clinical review and evidence-based second opinions.',
                    'items' => array_map(fn (string $s): array => [
                        'title' => $s,
                        'description' => "Dossier review and specialist second opinion in {$s}.",
                    ], array_slice($doctor->specialtiesList(), 0, 4)),
                ],
                'ar' => [
                    'eyebrow' => 'التخصصات',
                    'heading' => 'المجالات الطبية المشمولة',
                    'subheading' => 'تقييم سريري منظم ورأي طبي ثانٍ موثق.',
                    'items' => array_map(fn (string $s): array => [
                        'title' => $s,
                        'description' => "مراجعة الملف وتقديم رأي طبي متخصص في {$s}.",
                    ], array_slice($doctor->specialtiesList(), 0, 4)),
                ],
            ],
            'faqs' => [
                'fr' => [
                    'eyebrow' => 'Questions fréquentes',
                    'heading' => 'Comprendre le parcours de second avis',
                    'items' => [
                        [
                            'question' => 'Dois-je payer avant que mon dossier soit examiné ?',
                            'answer' => "Non. Vous ouvrez votre dossier gratuitement. Le paiement ne s'active qu'après confirmation lors du triage clinique que votre dossier est complet et dans le périmètre de spécialité.",
                        ],
                        [
                            'question' => 'Comment mes données médicales sont-elles protégées ?',
                            'answer' => "Vos fichiers sont stockés en espace privé chiffré conformément à la loi n° 18-07. Tout dossier non retenu ou non réglé est automatiquement supprimé après {$purgeDays} jours.",
                        ],
                    ],
                ],
                'en' => [
                    'eyebrow' => 'FAQ',
                    'heading' => 'Understanding the second-opinion process',
                    'items' => [
                        [
                            'question' => 'Do I pay before my dossier is screened?',
                            'answer' => 'No. Payment unlocks only after clinical triage confirms your dossier is complete and within specialty.',
                        ],
                        [
                            'question' => 'How is my medical privacy protected?',
                            'answer' => "Files are stored privately under strict access controls. Rejected or unpaid dossiers are automatically purged after {$purgeDays} days.",
                        ],
                    ],
                ],
                'ar' => [
                    'eyebrow' => 'الأسئلة الشائعة',
                    'heading' => 'معلومات حول مسار الرأي الطبي الثاني',
                    'items' => [
                        [
                            'question' => 'هل أدفع قبل مراجعة الملف؟',
                            'answer' => 'لا. يُفعّل الدفع فقط بعد قبول الملف في مرحلة الفرز السريري وتأكيد اكتماله وملاءمته للتخصص.',
                        ],
                        [
                            'question' => 'كيف تتم حماية ملفاتي الطبية؟',
                            'answer' => "تُحفظ الملفات في مساحة خاصة ومؤمّنة وفق القانون 18-07، وتُحذف الملفات المرفوضة أو غير المسددة تلقائياً بعد {$purgeDays} أيام.",
                        ],
                    ],
                ],
            ],
            'clinical_steps' => [
                'fr' => [
                    'eyebrow' => 'Parcours clinique',
                    'heading' => 'Comment se déroule votre second avis en 3 étapes',
                    'subheading' => 'Un processus confidentiel, structuré et validé avant tout paiement.',
                    'items' => [
                        ['badge' => '01', 'title' => 'Ouvrez votre dossier privé', 'description' => 'Créez votre compte et déposez vos comptes-rendus, analyses et examens médicaux dans votre espace sécurisé.'],
                        ['badge' => '02', 'title' => 'Triage clinique initial', 'description' => "{$nameFr} vérifie la lisibilité et l'adéquation de votre dossier avec ses spécialités avant toute facturation."],
                        ['badge' => '03', 'title' => 'Rapport signé & vérifié QR', 'description' => "Recevez un avis écrit détaillé au format PDF, signé et authentifié par QR code (délai indicatif {$sla}h)."],
                    ],
                ],
                'en' => [
                    'eyebrow' => 'Clinical Pathway',
                    'heading' => 'How your second opinion works in 3 steps',
                    'subheading' => 'A confidential, structured process reviewed before any payment is requested.',
                    'items' => [
                        ['badge' => '01', 'title' => 'Open your private dossier', 'description' => 'Create your account and upload your medical reports, labs, and imaging securely inside your private vault.'],
                        ['badge' => '02', 'title' => 'Initial clinical triage', 'description' => "{$nameFr} checks file readability and specialty suitability before unlocking payment."],
                        ['badge' => '03', 'title' => 'Signed QR-verified report', 'description' => "Receive a detailed, signed PDF second opinion authenticated via QR code (typical turnaround {$sla}h)."],
                    ],
                ],
                'ar' => [
                    'eyebrow' => 'المسار السريري',
                    'heading' => 'كيف تحصل على رأيك الطبي الثاني في 3 خطوات',
                    'subheading' => 'إجراء سري ومنظم يُراجع طبياً قبل طلب أي رسوم.',
                    'items' => [
                        ['badge' => '01', 'title' => 'افتح ملفك الطبي الخاص', 'description' => 'أنشئ حسابك وارفع التقارير والتحاليل وصور الأشعة داخل بوابتك الآمنة والخاصة.'],
                        ['badge' => '02', 'title' => 'الفرز السريري الأولي', 'description' => "يراجع {$nameAr} وضوح الملف وملاءمته لتخصصه قبل تفعيل أي خيار للدفع."],
                        ['badge' => '03', 'title' => 'تقرير موقّع وموثق برمز QR', 'description' => "تسلّم تقريراً طبياً مفصلاً بصيغة PDF موقّعاً وموثقاً برمز QR (المدة التقديرية {$sla} ساعة)."],
                    ],
                ],
            ],
            'emergency_notice' => [
                'fr' => [
                    'title' => "Avertissement Médical & Cas d'Urgence",
                    'body' => "Ce service de second avis à distance est strictement consultatif et ne remplace pas une prise en charge d'urgence. En cas de symptôme aigu sévère, douleur soudaine intense, trouble neurologique ou détresse vitale, rendez-vous immédiatement aux urgences les plus proches ou appelez la Protection Civile (14).",
                ],
                'en' => [
                    'title' => 'Medical Disclaimer & Emergency Scope',
                    'body' => 'This remote second-opinion service is strictly consultative and is not intended for medical emergencies. If you experience sudden severe symptoms, acute neurological deficits, or any urgent condition, go immediately to the nearest emergency department or call emergency services (14).',
                ],
                'ar' => [
                    'title' => 'تنبيه طبي وحالات الطوارئ',
                    'body' => 'هذه المنصة مخصصة للرأي الطبي الثاني الاستشاري عن بُعد وليست للحالات الاستعجالية. في حال وجود أعراض حادة مفاجئة أو حالة تستدعي تدخلاً فورياً، توجه مباشرة إلى أقرب مصلحة استعجالات أو اتصل بالحماية المدنية (14).',
                ],
            ],
            'consultation_tiers' => [
                'fr' => [
                    'title' => 'Formules de second avis disponibles',
                    'subtitle' => "Aucune facturation avant la validation du triage clinique par {$nameFr}.",
                    'items' => Plan::forDoctor($doctor)->where('is_active', true)->orderBy('price_dzd')->get()
                        ->map(fn (Plan $plan): array => [
                            'slug' => $plan->slug,
                            'name' => $plan->localizedName('fr'),
                            'description' => $plan->localizedDescription('fr'),
                            'price_dzd' => $plan->price_dzd,
                            'price_eur' => $plan->price_eur,
                            'price_usd' => $plan->price_usd,
                            'sla_hours' => $plan->sla_hours,
                        ])->all(),
                ],
                'en' => [
                    'title' => 'Available second-opinion options',
                    'subtitle' => "Payment unlocks only after clinical triage approval by {$nameFr}.",
                    'items' => Plan::forDoctor($doctor)->where('is_active', true)->orderBy('price_dzd')->get()
                        ->map(fn (Plan $plan): array => [
                            'slug' => $plan->slug,
                            'name' => $plan->localizedName('en'),
                            'description' => $plan->localizedDescription('en'),
                            'price_dzd' => $plan->price_dzd,
                            'price_eur' => $plan->price_eur,
                            'price_usd' => $plan->price_usd,
                            'sla_hours' => $plan->sla_hours,
                        ])->all(),
                ],
                'ar' => [
                    'title' => 'خيارات الرأي الطبي الثاني المتاحة',
                    'subtitle' => "لا يُفعّل الدفع إلا بعد موافقة {$nameAr} في مرحلة الفرز السريري.",
                    'items' => Plan::forDoctor($doctor)->where('is_active', true)->orderBy('price_dzd')->get()
                        ->map(fn (Plan $plan): array => [
                            'slug' => $plan->slug,
                            'name' => $plan->localizedName('ar'),
                            'description' => $plan->localizedDescription('ar'),
                            'price_dzd' => $plan->price_dzd,
                            'price_eur' => $plan->price_eur,
                            'price_usd' => $plan->price_usd,
                            'sla_hours' => $plan->sla_hours,
                        ])->all(),
                ],
            ],
        ];

        foreach ($sections as $key => $locales) {
            SiteContent::withoutGlobalScope('doctor')->updateOrCreate(
                ['doctor_id' => $doctor->id, 'section_key' => $key],
                [
                    'content_ar' => $locales['ar'],
                    'content_fr' => $locales['fr'],
                    'content_en' => $locales['en'],
                ]
            );
            SiteContent::clearCache($key, $doctor->id);
        }
    }

    private function storeBrandingFiles(Doctor $doctor, ?UploadedFile $photo, ?UploadedFile $signature): void
    {
        if ($photo !== null) {
            $oldPhoto = $doctor->photo_path;
            $ext = strtolower($photo->getClientOriginalExtension() ?: 'jpg');
            $storedPhoto = DoctorStorage::putProfilePhoto($doctor, $photo, 'portrait_'.Str::random(8).'.'.$ext);
            $doctor->update(['photo_path' => 'storage/'.$storedPhoto]);

            if ($oldPhoto && str_starts_with($oldPhoto, 'storage/')) {
                $oldRelative = substr($oldPhoto, 8);
                if (Storage::disk('public')->exists($oldRelative)) {
                    Storage::disk('public')->delete($oldRelative);
                }
            }
        }

        if ($signature !== null) {
            $storedSig = DoctorStorage::putSignature($doctor, $signature);
            $doctor->update(['signature_path' => $storedSig]);
        }
    }

    /**
     * @return list<string>
     */
    private function parseList(mixed $raw, ?string $fallback = null): array
    {
        if (is_array($raw)) {
            $items = $raw;
        } elseif (is_string($raw) && trim($raw) !== '') {
            $items = preg_split('/[\r\n,]+/', $raw) ?: [];
        } else {
            $items = [];
        }

        $cleaned = array_values(array_unique(array_filter(array_map(
            fn ($item): string => trim((string) $item),
            $items
        ))));

        if (empty($cleaned) && filled($fallback)) {
            return [trim($fallback)];
        }

        return $cleaned;
    }

    /**
     * @return list<string>
     */
    private function sanitizeLocales(mixed $locales): array
    {
        $valid = ['fr', 'ar', 'en'];
        $filtered = is_array($locales)
            ? array_values(array_intersect($valid, array_map('strval', $locales)))
            : [];

        return ! empty($filtered) ? $filtered : ['fr', 'ar', 'en'];
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
