<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\MedicalCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Centralized tenant-isolated storage path builder & file helper.
 * Every generated path is explicitly namespaced under `doctors/{doctor_id}/`.
 */
class DoctorStorage
{
    public static function resolveDoctorId(Doctor|int $doctor): int
    {
        $id = $doctor instanceof Doctor ? (int) $doctor->id : $doctor;
        if ($id <= 0) {
            throw new InvalidArgumentException('A valid positive doctor_id is required for storage paths.');
        }

        return $id;
    }

    public static function caseDirectory(Doctor|int $doctor, MedicalCase|int $case): string
    {
        $doctorId = self::resolveDoctorId($doctor);
        $caseId = $case instanceof MedicalCase ? (int) $case->id : $case;

        return "doctors/{$doctorId}/cases/{$caseId}";
    }

    public static function reportPath(Doctor|int $doctor, MedicalCase|int $case, string $token): string
    {
        return self::caseDirectory($doctor, $case)."/verified_report_{$token}.pdf";
    }

    public static function signaturePath(Doctor|int $doctor): string
    {
        $doctorId = self::resolveDoctorId($doctor);

        return "doctors/{$doctorId}/signature.png";
    }

    public static function postsDirectory(Doctor|int $doctor): string
    {
        $doctorId = self::resolveDoctorId($doctor);

        return "doctors/{$doctorId}/posts";
    }

    public static function profileDirectory(Doctor|int $doctor): string
    {
        $doctorId = self::resolveDoctorId($doctor);

        return "doctors/{$doctorId}/profile";
    }

    public static function putProfilePhoto(Doctor|int $doctor, UploadedFile $file, string $filename): string
    {
        $dir = self::profileDirectory($doctor);

        return (string) Storage::disk('public')->putFileAs($dir, $file, $filename);
    }

    public static function putSignature(Doctor|int $doctor, UploadedFile $file): string
    {
        $doctorId = self::resolveDoctorId($doctor);

        return (string) Storage::disk('local')->putFileAs("doctors/{$doctorId}", $file, 'signature.png');
    }

    public static function putCaseFile(MedicalCase $case, UploadedFile $file, string $filename): string
    {
        $dir = self::caseDirectory((int) $case->doctor_id, $case);

        return (string) Storage::disk('local')->putFileAs($dir, $file, $filename);
    }

    public static function putPostCover(Doctor|int $doctor, UploadedFile $file, string $filename): string
    {
        $dir = self::postsDirectory($doctor);

        return (string) Storage::disk('public')->putFileAs($dir, $file, $filename);
    }

    public static function absoluteSignaturePath(?Doctor $doctor): ?string
    {
        if (! $doctor) {
            return null;
        }

        $relative = $doctor->signature_path ?: self::signaturePath($doctor);
        if (! self::isPathOwnedByDoctor($relative, $doctor)) {
            return null;
        }

        if (Storage::disk('local')->exists($relative)) {
            return Storage::disk('local')->path($relative);
        }

        return null;
    }

    public static function isPathOwnedByDoctor(string $path, Doctor|int $doctor): bool
    {
        $doctorId = self::resolveDoctorId($doctor);
        $normalized = ltrim(str_replace('\\', '/', $path), '/');

        if (str_contains($normalized, '..')) {
            return false;
        }

        return str_starts_with($normalized, "doctors/{$doctorId}/");
    }
}
