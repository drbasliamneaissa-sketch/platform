<?php

namespace Database\Seeders;

use App\Models\ClinicalSnippet;
use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\MedicalCaseFile;
use App\Models\Plan;
use App\Models\User;
use App\Services\DoctorStorage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoWorkspaceSeeder extends Seeder
{
    /**
     * Seed a sample paid/triage-approved dossier, private imaging/PDF previews,
     * and reusable AR/FR snippets so the doctor can preview the Split-Screen Workspace locally.
     */
    public function run(): void
    {
        $baslimane = Doctor::where('slug', 'baslimane')->firstOrFail();
        $doctor = User::where('email', 'dr.baslimane.aissa@gmail.com')->first();
        $patient = User::where('email', 'patient@draissabaslimane.com')->first();
        $plan = Plan::where('doctor_id', $baslimane->id)->where('slug', 'second-opinion')->first();

        if (! $doctor || ! $patient) {
            $this->command?->error('Run DatabaseSeeder first so doctor and patient accounts exist.');

            return;
        }

        $dossier = MedicalCase::firstOrCreate(
            [
                'doctor_id' => $baslimane->id,
                'user_id' => $patient->id,
                'anatomical_region' => 'Spine',
                'pain_duration' => '5 months',
            ],
            [
                'doctor_id' => $baslimane->id,
                'assigned_doctor_id' => $doctor->id,
                'plan_id' => $plan?->id,
                'patient_age' => 52,
                'patient_gender' => 'Male',
                'clinical_summary' => 'Douleur lombaire chronique avec irradiation sciatique intermittente vers le membre inférieur droit depuis 5 mois, aggravée en position assise prolongée. Aucun déficit moteur ni trouble sphinctérien.',
                'patient_questions' => "1. La hernie discale L4-L5 visible sur mon IRM nécessite-t-elle vraiment une chirurgie ?\n2. Quel programme de rééducation puis-je commencer sans risque ?",
                'status' => MedicalCase::STATUS_PAID,
                'triage_status' => MedicalCase::TRIAGE_APPROVED,
                'payment_status' => MedicalCase::PAYMENT_PAID,
                'triage_reviewed_at' => now()->subDay(),
                'triaged_at' => now()->subDay(),
                'paid_at' => now()->subHours(12),
                'privacy_consent_at' => now()->subDays(2),
                'triage_disclaimer_at' => now()->subDays(2),
                'consent_version' => MedicalCase::CONSENT_VERSION,
                'consent_ip' => '127.0.0.1',
                'triage_note' => 'Dossier complet et imagerie lisible — éligible pour avis conservateur à distance.',
            ]
        );

        // Create sample private image (PNG) and PDF for the inline viewer
        $disk = Storage::disk('local');
        $caseDir = DoctorStorage::caseDirectory($baslimane, $dossier);
        $imgPath = "{$caseDir}/demo_lumbar_mri.png";
        if (! $disk->exists($imgPath)) {
            $disk->put($imgPath, $this->makeSamplePng());
        }

        MedicalCaseFile::firstOrCreate(
            [
                'medical_case_id' => $dossier->id,
                'file_path' => $imgPath,
            ],
            [
                'doctor_id' => $baslimane->id,
                'original_name' => 'demo_lumbar_mri.png',
                'mime_type' => 'image/png',
                'file_size' => $disk->size($imgPath),
            ]
        );

        $pdfPath = "{$caseDir}/demo_radiology_report.pdf";
        if (! $disk->exists($pdfPath)) {
            $disk->put($pdfPath, $this->makeSamplePdf());
        }

        MedicalCaseFile::firstOrCreate(
            [
                'medical_case_id' => $dossier->id,
                'file_path' => $pdfPath,
            ],
            [
                'doctor_id' => $baslimane->id,
                'original_name' => 'demo_radiology_report.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => $disk->size($pdfPath),
            ]
        );

        // Seed reusable AR & FR clinical snippets
        $snippets = [
            [
                'section' => 'plain_summary',
                'language' => 'fr',
                'title' => 'Hernie discale - Résumé rassurant',
                'content' => "L'analyse de votre dossier montre une protrusion discale modérée sans signe de compression nerveuse sévère imposant une chirurgie urgente.",
            ],
            [
                'section' => 'treatment_options',
                'language' => 'fr',
                'title' => 'Rééducation conservatrice 6-12 semaines',
                'content' => 'En absence de déficit moteur, un traitement conservateur structuré associant kinésithérapie active et stabilisation lombaire reste prioritaire pendant 6 à 12 semaines.',
            ],
            [
                'section' => 'plain_summary',
                'language' => 'ar',
                'title' => 'انزلاق غضروفي - ملخص مطمئن',
                'content' => 'تُظهر مراجعة ملفك انزلاقاً غضروفياً متوسطاً دون علامات ضغط عصبي شديد يستدعي الجراحة الاستعجالية.',
            ],
            [
                'section' => 'treatment_options',
                'language' => 'ar',
                'title' => 'علاج تحفظي وتأهيل 6-12 أسبوعاً',
                'content' => 'عند غياب الضعف العضلي الحاد، يُنصح بالبدء بعلاج تحفظي وتأهيل وظيفي منتظم لمدة 6 إلى 12 أسبوعاً قبل طرح أي خيار جراحي.',
            ],
        ];

        foreach ($snippets as $snip) {
            ClinicalSnippet::firstOrCreate(
                [
                    'doctor_id' => $baslimane->id,
                    'doctor_user_id' => $doctor->id,
                    'language' => $snip['language'],
                    'title' => $snip['title'],
                ],
                [
                    'section' => $snip['section'],
                    'content' => $snip['content'],
                ]
            );
        }

        $this->command?->info("Demo dossier #{$dossier->id} ready at /doctor/dossiers/{$dossier->id}/workspace");
    }

    private function makeSamplePng(): string
    {
        if (function_exists('imagecreatetruecolor')) {
            $img = imagecreatetruecolor(800, 600);
            $bg = imagecolorallocate($img, 15, 23, 42);
            $border = imagecolorallocate($img, 100, 116, 139);
            $text = imagecolorallocate($img, 226, 232, 240);
            $muted = imagecolorallocate($img, 148, 163, 184);

            imagefill($img, 0, 0, $bg);
            imagerectangle($img, 24, 24, 776, 576, $border);

            // Simple sagittal spine schematic silhouettes for testing zoom/rotate
            for ($i = 0; $i < 5; $i++) {
                $y = 140 + ($i * 70);
                imagefilledrectangle($img, 360, $y, 440, $y + 46, $border);
                imagerectangle($img, 360, $y, 440, $y + 46, $text);
                imagestring($img, 4, 460, $y + 15, 'L'.($i + 1), $muted);
            }

            imagestring($img, 5, 48, 46, 'SAMPLE LUMBAR MRI SCHEMATIC (LOCAL DEMO ONLY)', $text);
            imagestring($img, 3, 48, 76, 'Use toolbar above to test Zoom (+ / -), Rotate CW / CCW, Reset, Fullscreen.', $muted);

            ob_start();
            imagepng($img);
            imagedestroy($img);

            return (string) ob_get_clean();
        }

        // Minimal 1x1 PNG fallback if GD extension is unavailable
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
    }

    private function makeSamplePdf(): string
    {
        $content = 'BT /F1 14 Tf 50 740 Td (Dr. Aissa Baslimane - Sample Radiology Report PDF) Tj 0 -28 Td /F1 11 Tf (Region: Lumbar Spine L4-L5 - Local Demo Preview Only) Tj 0 -20 Td (Findings: Moderate posterior disc protrusion without severe stenosis.) Tj ET';
        $len = strlen($content);

        return "%PDF-1.4\n"
            ."1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            ."2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            ."3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
            ."4 0 obj << /Length {$len} >> stream\n{$content}\nendstream endobj\n"
            ."5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n"
            ."xref\n0 6\n0000000000 65535 f \n"
            ."0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n"
            ."0000000241 00000 n \n0000000500 00000 n \n"
            ."trailer << /Size 6 /Root 1 0 R >>\nstartxref\n570\n%%EOF\n";
    }
}
