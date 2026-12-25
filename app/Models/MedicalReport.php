<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDoctor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MedicalReport extends Model
{
    use BelongsToDoctor;

    public const FIELDS = [
        'plain_summary',
        'scan_verification',
        'treatment_options',
        'next_steps',
        'local_doctor_questions',
    ];

    protected $fillable = [
        'doctor_id',
        'dossier_id',
        'doctor_user_id',
        'language',
        'plain_summary',
        'scan_verification',
        'treatment_options',
        'next_steps',
        'local_doctor_questions',
        'is_locked',
        'verification_token',
        'pdf_path',
        'signed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_locked' => 'boolean',
            'signed_at' => 'datetime',
        ];
    }

    public function dossier(): BelongsTo
    {
        return $this->belongsTo(MedicalCase::class, 'dossier_id');
    }

    public function doctorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_user_id');
    }

    public function isComplete(): bool
    {
        foreach (self::FIELDS as $field) {
            if (trim((string) $this->{$field}) === '') {
                return false;
            }
        }

        return true;
    }

    public static function generateVerificationToken(): string
    {
        do {
            $token = sprintf(
                'AB-%s-%s-%s',
                strtoupper(Str::random(4)),
                strtoupper(Str::random(4)),
                strtoupper(Str::random(4))
            );
        } while (self::query()->where('verification_token', $token)->exists());

        return $token;
    }

    /**
     * Derive non-identifying patient initials for public QR verification (e.g. "A. B.").
     */
    public function patientInitials(): string
    {
        $name = trim((string) ($this->dossier?->user?->name ?? ''));
        if ($name === '') {
            return '—';
        }

        $parts = preg_split('/\s+/u', $name) ?: [];
        $initials = [];

        foreach ($parts as $part) {
            $first = mb_substr($part, 0, 1);
            if ($first !== '') {
                $initials[] = mb_strtoupper($first).'.';
            }
        }

        return implode(' ', $initials) ?: '—';
    }
}
