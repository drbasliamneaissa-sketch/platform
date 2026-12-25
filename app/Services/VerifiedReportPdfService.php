<?php

namespace App\Services;

use App\Models\MedicalReport;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class VerifiedReportPdfService
{
    /**
     * Generate and privately persist the official QR-verified bilingual PDF report.
     * Returns the private local disk storage path.
     */
    public function generateAndStore(MedicalReport $report): string
    {
        $report->loadMissing(['dossier.user', 'doctorUser', 'doctor']);

        $tenant = $report->doctor ?? $report->dossier?->doctor;
        if (! $report->verification_token) {
            $report->verification_token = MedicalReport::generateVerificationToken();
            $report->save();
        }

        $isArabic = $report->language === 'ar';
        $verifyUrl = route('reports.verify', ['token' => $report->verification_token]);

        $qrSvg = QrCode::format('svg')
            ->size(110)
            ->margin(1)
            ->generate($verifyUrl);
        $qrBase64 = base64_encode((string) $qrSvg);

        $signaturePath = DoctorStorage::absoluteSignaturePath($tenant);
        $signatureBase64 = ($signaturePath !== null && is_file($signaturePath))
            ? base64_encode((string) file_get_contents($signaturePath))
            : null;

        $tempDir = storage_path('app/private/mpdf-tmp');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'dejavusans',
            'margin_left' => 14,
            'margin_right' => 14,
            'margin_top' => 14,
            'margin_bottom' => 24,
            'margin_footer' => 8,
            'tempDir' => $tempDir,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        $mpdf->SetDirectionality($isArabic ? 'rtl' : 'ltr');
        $mpdf->SetTitle($report->verification_token.' — '.($isArabic ? 'تقرير رأي طبي ثانٍ' : 'Avis Médical de Second Recours'));

        $footerText = $isArabic
            ? 'وثيقة إلكترونية موثقة برمز QR. هذا التقرير يمثل رأياً طبياً ثانياً استشارياً فقط، ولا يُعد وصفة طبية (أوردونانس) ولا شهادة عطلة مرضية.'
            : "Document électronique authentifié par code QR. Ce rapport constitue uniquement un avis médical consultatif de second recours et ne vaut ni ordonnance médicale ni certificat d'arrêt de travail.";

        $mpdf->SetHTMLFooter(
            '<div style="border-top: 1px solid #cbd5e1; padding-top: 6px; font-size: 8.5pt; color: #475569; text-align: center; direction: '.($isArabic ? 'rtl' : 'ltr').';">'
            .e($footerText)
            .'<div style="margin-top: 3px; font-size: 7.5pt; color: #64748b;">'
            .e($report->verification_token).' · {PAGENO}/{nbpg}'
            .'</div></div>'
        );

        $pdfDoctorName = $tenant
            ? $tenant->localizedName($isArabic ? 'ar' : 'fr')
            : ($isArabic ? 'طبيب أخصائي' : 'Specialist Physician');
        $pdfDoctorSpecialty = $tenant
            ? $tenant->localizedSpecialty($isArabic ? 'ar' : 'fr')
            : ($isArabic ? 'رأي طبي ثانٍ متخصص' : 'Specialist Second Opinion');
        $pdfClinicAddress = $tenant
            ? $tenant->clinicLocation()
            : '';
        $pdfOrderNumber = $tenant?->order_number ?: '';

        $html = view('pdf.second-opinion', [
            'report' => $report,
            'dossier' => $report->dossier,
            'doctor' => $report->doctorUser,
            'isArabic' => $isArabic,
            'qrBase64' => $qrBase64,
            'signatureBase64' => $signatureBase64,
            'verifyUrl' => $verifyUrl,
            'orderNumber' => $pdfOrderNumber,
            'clinicAddress' => $pdfClinicAddress,
            'doctorName' => $pdfDoctorName,
            'doctorSpecialty' => $pdfDoctorSpecialty,
        ])->render();

        $mpdf->WriteHTML($html);
        $pdfBinary = $mpdf->Output('', 'S');

        $relativePath = DoctorStorage::reportPath((int) $report->doctor_id, (int) $report->dossier_id, $report->verification_token);
        Storage::disk('local')->put($relativePath, $pdfBinary);

        $report->update(['pdf_path' => $relativePath]);
        $report->dossier?->update(['doctor_report_path' => $relativePath]);

        return $relativePath;
    }
}
