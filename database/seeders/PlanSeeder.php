<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Seed the 3 clinical consultation options presented once a patient dossier is confirmed eligible.
     */
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'second-opinion',
                'name' => [
                    'fr' => 'Deuxième Avis Médical Écrit',
                    'en' => 'Written Medical Second Opinion',
                    'ar' => 'رأي طبي ثانٍ مكتوب',
                ],
                'description' => [
                    'fr' => 'Analyse complète de votre dossier et imagerie DICOM/IRM avec rapport médical écrit détaillé sous 48 à 72h.',
                    'en' => 'Comprehensive review of your clinical file and DICOM/MRI scans with a detailed written medical report within 48–72 hours.',
                    'ar' => 'دراسة شاملة لملفك الطبي وصور الرنين/DICOM مع تقرير طبي مكتوب ومفصل خلال 48 إلى 72 ساعة.',
                ],
                'price_dzd' => 5000,
                'price_eur' => 7500,
                'price_usd' => 7900,
                'billing_cycle' => 'one_time',
                'stripe_price_id' => null,
                'features' => [
                    'fr' => [
                        'Lecture approfondie de votre imagerie DICOM / IRM',
                        'Rapport médical écrit structuré (PDF) dans votre espace patient',
                        'Évaluation des alternatives thérapeutiques avant chirurgie',
                    ],
                    'en' => [
                        'Thorough radiological review of DICOM / MRI files',
                        'Structured written clinical PDF report in your portal',
                        'Assessment of conservative non-surgical alternatives',
                    ],
                    'ar' => [
                        'قراءة دقيقة لملفات الأشعة و DICOM والرنين المغناطيسي',
                        'تقرير طبي مفصل بصيغة PDF داخل بوابتك الخاصة',
                        'تقييم البدائل العلاجية التحفظية قبل اتخاذ القرار الجراحي',
                    ],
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
                    'fr' => 'Téléconsultation directe de 45 minutes avec revue en temps réel de vos coupes IRM et compte-rendu PDF personnalisé.',
                    'en' => 'Direct 45-minute specialist video consultation with live MRI/X-ray slice review and personalized PDF report.',
                    'ar' => 'استشارة طبية مباشرة عبر الفيديو لمدة 45 دقيقة مع استعراض الصور الشعاعية وتقرير PDF مخصص.',
                ],
                'price_dzd' => 7000,
                'price_eur' => 12000,
                'price_usd' => 12900,
                'billing_cycle' => 'one_time',
                'stripe_price_id' => null,
                'features' => [
                    'fr' => [
                        'Échange vidéo direct de 45 minutes avec Dr. Baslimane',
                        'Partage d’écran et lecture commentée de vos examens',
                        'Feuille de route thérapeutique écrite (PDF)',
                    ],
                    'en' => [
                        '45-minute live video consultation with Dr. Baslimane',
                        'Guided screen-shared walkthrough of your imaging',
                        'Written therapeutic & rehabilitation roadmap (PDF)',
                    ],
                    'ar' => [
                        'جلسة استشارية مباشرة عبر الفيديو لمدة 45 دقيقة مع د. باسليمان',
                        'مراجعة تفاعلية لمقاطع الأشعة والرنين المغناطيسي',
                        'خطة علاجية وتأهيلية مكتوبة بصيغة PDF',
                    ],
                ],
                'is_active' => true,
            ],
            [
                'slug' => 'priority-case',
                'name' => [
                    'fr' => 'Dossier Complexe & Suivi Prioritaire',
                    'en' => 'Complex Case & Priority Follow-up',
                    'ar' => 'دراسة ملف معقد ومتابعة أولوية',
                ],
                'description' => [
                    'fr' => 'Analyse multidisciplinaire accélérée pour dossiers multi-articulaires ou chroniques avec suivi structuré à 30 jours.',
                    'en' => 'Accelerated review for complex multi-joint or chronic conditions including structured 30-day specialist follow-up.',
                    'ar' => 'تقييم معمق وأولوية قصوى للحالات المعقدة أو متعددة المفاصل مع متابعة طبية لمدة 30 يوماً.',
                ],
                'price_dzd' => 12000,
                'price_eur' => 23000,
                'price_usd' => 24900,
                'billing_cycle' => 'monthly',
                'stripe_price_id' => null,
                'features' => [
                    'fr' => [
                        'Révision prioritaire et consultation vidéo d’orientation',
                        'Suivi évolutif pendant 30 jours et réajustement rééducatif',
                        'Synthèse médicale complète (PDF) pour votre médecin traitant',
                    ],
                    'en' => [
                        'Priority evaluation and orientation video consultation',
                        '30-day clinical progress review and rehab adjustments',
                        'Comprehensive medical summary (PDF) for your local physician',
                    ],
                    'ar' => [
                        'تقييم عاجل واستشارة فيديو توجيهية متخصصة',
                        'متابعة تطور الحالة وتعديل برنامج التأهيل لمدة 30 يوماً',
                        'ملخص طبي شامل بصيغة PDF لمشاركته مع طبيبك المعالج',
                    ],
                ],
                'is_active' => true,
            ],
        ];

        $baslimane = Doctor::where('slug', 'baslimane')->firstOrFail();

        $activeSlugs = array_column($plans, 'slug');

        foreach ($plans as $plan) {
            Plan::updateOrCreate(
                ['doctor_id' => $baslimane->id, 'slug' => $plan['slug']],
                array_merge($plan, ['doctor_id' => $baslimane->id])
            );
        }

        Plan::where('doctor_id', $baslimane->id)->whereNotIn('slug', $activeSlugs)->update(['is_active' => false]);
    }
}
