<?php

namespace App\Http\Controllers;

use App\Models\MedicalReport;
use Illuminate\Http\Response;

class ReportVerificationController extends Controller
{
    /**
     * Publicly verify a locked medical report authenticity token without exposing any PHI or PDF download.
     */
    public function show(string $token): Response
    {
        $cleanToken = trim($token);

        $report = MedicalReport::withoutGlobalScope('doctor')
            ->with([
                'dossier' => fn ($q) => $q->withoutGlobalScope('doctor')->with('user'),
                'doctorUser',
                'doctor',
            ])
            ->where('verification_token', $cleanToken)
            ->where('is_locked', true)
            ->first();

        if (! $report) {
            return response()
                ->view('reports.verify', [
                    'isValid' => false,
                    'token' => $cleanToken,
                    'report' => null,
                    'locale' => app()->getLocale(),
                ], 404);
        }

        $tenant = $report->doctor ?? $report->dossier?->doctor;
        $orderNumber = $tenant?->order_number ?? '';
        $specialistName = $tenant
            ? $tenant->localizedName(app()->getLocale())
            : '';
        $specialistSpecialty = $tenant
            ? $tenant->localizedSpecialty(app()->getLocale())
            : '';
        $clinicLocation = $tenant
            ? $tenant->clinicLocation()
            : '';

        return response()
            ->view('reports.verify', [
                'isValid' => true,
                'token' => $report->verification_token,
                'report' => $report,
                'doctor' => $tenant,
                'specialistName' => $specialistName,
                'specialistSpecialty' => $specialistSpecialty,
                'clinicLocation' => $clinicLocation,
                'patientInitials' => $report->patientInitials(),
                'orderNumber' => $orderNumber,
                'locale' => app()->getLocale(),
            ], 200);
    }
}
