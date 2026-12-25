@php
    $dir = $isArabic ? 'rtl' : 'ltr';
    $align = $isArabic ? 'right' : 'left';
    $oppAlign = $isArabic ? 'left' : 'right';
    $signedFormatted = ($report->signed_at ?? now())->format('Y-m-d H:i');

    $sections = [
        [
            'title' => $isArabic ? '1. ملخص مبسط للحالة' : '1. Résumé simplifié',
            'content' => (string) $report->plain_summary,
        ],
        [
            'title' => $isArabic ? '2. تقييم الملف والأشعة' : '2. Analyse du dossier et imagerie',
            'content' => (string) $report->scan_verification,
        ],
        [
            'title' => $isArabic ? '3. خيارات العلاج وموقف الجراحة' : '3. Options thérapeutiques et avis chirurgical',
            'content' => (string) $report->treatment_options,
        ],
        [
            'title' => $isArabic ? '4. الخطوات العملية القادمة' : "4. Plan d'action concret",
            'content' => (string) $report->next_steps,
        ],
        [
            'title' => $isArabic ? '5. أسئلة لطبيبك المعالج' : '5. Questions pour votre médecin traitant',
            'content' => (string) $report->local_doctor_questions,
        ],
    ];
@endphp
<!doctype html>
<html lang="{{ $report->language }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8" />
    <style>
        body {
            font-family: dejavusans, sans-serif;
            font-size: 10.5pt;
            line-height: 1.6;
            color: #0f172a;
            direction: {{ $dir }};
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .brand-mark {
            display: inline-block;
            width: 34px;
            height: 34px;
            line-height: 34px;
            text-align: center;
            background-color: #0f172a;
            color: #ffffff;
            font-weight: bold;
            font-size: 13pt;
            border-radius: 6px;
        }
        .patient-strip {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            margin-bottom: 16px;
        }
        .patient-strip td {
            padding: 8px 12px;
            font-size: 9.5pt;
        }
        .section-block {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 12px;
            background-color: #ffffff;
        }
        .section-title {
            font-size: 11pt;
            font-weight: bold;
            color: #0f172a;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin-bottom: 6px;
        }
        .section-body {
            font-size: 10pt;
            color: #1e293b;
            white-space: pre-wrap;
        }
        .verification-box {
            margin-top: 22px;
            border-top: 2px solid #0f172a;
            padding-top: 14px;
            page-break-inside: avoid;
        }
        .signature-wrap {
            position: relative;
            display: inline-block;
            width: 220px;
            min-height: 92px;
            border: 1px dashed #94a3b8;
            background-color: #f8fafc;
            text-align: center;
            padding: 6px;
        }
        .signature-img {
            max-width: 195px;
            max-height: 76px;
            opacity: 0.85;
        }
        .signature-overlay {
            position: absolute;
            bottom: 4px;
            left: 4px;
            right: 4px;
            font-size: 7pt;
            color: #0f172a;
            background-color: rgba(255, 255, 255, 0.78);
            border-top: 1px solid #cbd5e1;
            padding: 2px 4px;
            text-align: center;
        }
        .token-mono {
            font-family: dejavusansmono, monospace;
            font-size: 8.5pt;
            font-weight: bold;
            color: #0f172a;
        }
    </style>
</head>
<body>

    <!-- Official Clinical Header -->
    <table class="header-table">
        <tr>
            <td style="width: 64%; vertical-align: top; text-align: {{ $align }}; padding-bottom: 8px;">
                <table style="width: auto;">
                    <tr>
                        <td style="vertical-align: middle; padding-{{ $oppAlign }}: 10px;">
                            <div class="brand-mark">{{ $isArabic ? 'ع' : 'AB' }}</div>
                        </td>
                        <td style="vertical-align: middle;">
                            <div style="font-size: 14pt; font-weight: bold; color: #0f172a;">{{ $doctorName }}</div>
                            <div style="font-size: 9pt; color: #334155;">{{ $doctorSpecialty }}</div>
                        </td>
                    </tr>
                </table>
                <div style="margin-top: 6px; font-size: 8.5pt; color: #475569;">
                    {{ $isArabic ? 'رقم التسجيل في عمادة الأطباء:' : "N° d'Ordre :" }} <strong>{{ $orderNumber }}</strong>
                    · {{ $clinicAddress }}
                </div>
            </td>
            <td style="width: 36%; vertical-align: top; text-align: {{ $oppAlign }}; font-size: 8.5pt; color: #334155; padding-bottom: 8px;">
                <div style="font-size: 10pt; font-weight: bold; color: #0f172a; margin-bottom: 4px;">
                    {{ $isArabic ? 'تقرير رأي طبي ثانٍ' : 'Avis Médical de Second Recours' }}
                </div>
                <div>{{ $isArabic ? 'تاريخ الإصدار:' : "Date d'émission :" }} <span dir="ltr">{{ $signedFormatted }}</span></div>
                <div>{{ $isArabic ? 'معرّف الوثيقة:' : 'ID Document :' }} <span class="token-mono" dir="ltr">{{ $report->verification_token }}</span></div>
            </td>
        </tr>
    </table>

    <!-- Patient Info Strip -->
    <table class="patient-strip">
        <tr>
            <td style="width: 45%; text-align: {{ $align }};">
                <strong>{{ $isArabic ? 'المريض:' : 'Patient :' }}</strong> {{ $dossier?->user?->name ?? '—' }}
            </td>
            <td style="width: 22%; text-align: center;">
                <strong>{{ $isArabic ? 'العمر:' : 'Âge :' }}</strong> {{ $dossier?->patient_age ?? '—' }}
            </td>
            <td style="width: 33%; text-align: {{ $oppAlign }};">
                <strong>{{ $isArabic ? 'رقم الملف:' : 'Dossier :' }}</strong> <span dir="ltr">DOS-{{ $dossier?->id }}</span>
            </td>
        </tr>
    </table>

    <!-- 5 Structured Clinical Sections -->
    @foreach ($sections as $section)
        <div class="section-block">
            <div class="section-title">{{ $section['title'] }}</div>
            <div class="section-body">{{ $section['content'] }}</div>
        </div>
    @endforeach

    <!-- Anti-Copy Signature & QR Verification Block -->
    <div class="verification-box">
        <table>
            <tr>
                <!-- QR Column -->
                <td style="width: 38%; vertical-align: top; text-align: center;">
                    <img
                        src="data:image/svg+xml;base64,{{ $qrBase64 }}"
                        width="110"
                        height="110"
                        alt="QR"
                    />
                    <div class="token-mono" style="margin-top: 5px;" dir="ltr">{{ $report->verification_token }}</div>
                    <div style="font-size: 7.5pt; color: #64748b; margin-top: 2px;">
                        {{ $isArabic ? 'امسح الرمز للتحقق من الأصالة' : "Scanner pour vérifier l'authenticité" }}
                    </div>
                </td>

                <!-- Anti-Copy Signature & Stamp Column -->
                <td style="width: 62%; vertical-align: top; text-align: {{ $oppAlign }};">
                    <div class="signature-wrap">
                        @if ($signatureBase64)
                            <img
                                src="data:image/png;base64,{{ $signatureBase64 }}"
                                class="signature-img"
                                alt="Signature"
                            />
                        @else
                            <div style="padding-top: 18px; padding-bottom: 24px; font-size: 11pt; font-weight: bold; color: #334155; opacity: 0.85;">
                                {{ $doctorName }}<br />
                                <span style="font-size: 8pt; font-weight: normal;">{{ $orderNumber }}</span>
                            </div>
                        @endif
                        <div class="signature-overlay" dir="ltr">
                            {{ $report->verification_token }} · {{ $signedFormatted }}
                        </div>
                    </div>

                    <div style="margin-top: 8px; font-size: 9pt; color: #0f172a; font-weight: bold;">
                        {{ $doctorName }}
                    </div>
                    <div style="font-size: 8pt; color: #334155;">
                        {{ $doctorSpecialty }}
                    </div>
                    <div style="font-size: 8pt; color: #475569;">
                        {{ $isArabic ? 'رقم التسجيل:' : "N° d'Ordre :" }} {{ $orderNumber }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
