<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDoctor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MedicalCase extends Model
{
    use BelongsToDoctor, HasFactory;

    public const CONSENT_VERSION = 'v1.0';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_DOCUMENTS_REQUESTED = 'documents_requested';

    public const STATUS_PENDING_TRIAGE = 'pending_triage';

    public const STATUS_ELIGIBLE_FOR_PAYMENT = 'eligible_for_payment';

    public const STATUS_PAID = 'paid';

    public const STATUS_PENDING = 'pending';

    public const STATUS_IN_REVIEW = 'in_review';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_DECLINED_ER = 'declined_er';

    public const TRIAGE_PENDING = 'pending';

    public const TRIAGE_APPROVED = 'triage_approved';

    public const TRIAGE_REJECTED = 'triage_rejected';

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PAID = 'paid';

    public const ANATOMICAL_REGIONS = [
        'Knee',
        'Hip',
        'Spine',
        'Shoulder',
        'Foot & Ankle',
        'Hand & Wrist',
        'Neuro-Rehabilitation',
    ];

    protected $fillable = [
        'doctor_id',
        'user_id',
        'assigned_doctor_id',
        'plan_id',
        'anatomical_region',
        'patient_age',
        'patient_gender',
        'pain_duration',
        'clinical_summary',
        'patient_questions',
        'dicom_archive_path',
        'status',
        'doctor_report_path',
        'doctor_notes',
        'payment_provider',
        'payment_reference',
        'paid_at',
        'triaged_at',
        'triage_note',
        'assistant_notes',
        'intake_verified_at',
        'intake_verified_by',
        'privacy_consent_at',
        'triage_disclaimer_at',
        'consent_version',
        'consent_ip',
        'triage_status',
        'triage_reviewed_at',
        'payment_status',
        'files_purged_at',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'triaged_at' => 'datetime',
            'intake_verified_at' => 'datetime',
            'privacy_consent_at' => 'datetime',
            'triage_disclaimer_at' => 'datetime',
            'triage_reviewed_at' => 'datetime',
            'files_purged_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function intakeVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'intake_verified_by');
    }

    public function assignedDoctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_doctor_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(MedicalCaseFile::class)->orderBy('id');
    }

    public function report(): HasOne
    {
        return $this->hasOne(MedicalReport::class, 'dossier_id');
    }

    public function isPaidOrTriageApproved(): bool
    {
        return $this->triage_status === self::TRIAGE_APPROVED
            || $this->payment_status === self::PAYMENT_PAID
            || in_array($this->status, [
                self::STATUS_ELIGIBLE_FOR_PAYMENT,
                self::STATUS_PAID,
                self::STATUS_IN_REVIEW,
                self::STATUS_COMPLETED,
            ], true);
    }

    /**
     * Compute dossier readiness breakdown (0-100%) for patient onboarding transparency.
     *
     * @return array{score: int, region_done: bool, summary_done: bool, imaging_done: bool, eligibility_done: bool}
     */
    public function readinessBreakdown(): array
    {
        $regionDone = filled(trim((string) $this->anatomical_region));
        $summaryDone = mb_strlen(trim((string) $this->clinical_summary)) >= 20;
        $imagingDone = filled($this->dicom_archive_path);
        $eligibilityDone = $this->triage_status === self::TRIAGE_APPROVED || in_array($this->status, [
            self::STATUS_ELIGIBLE_FOR_PAYMENT,
            self::STATUS_PAID,
            self::STATUS_PENDING,
            self::STATUS_IN_REVIEW,
            self::STATUS_COMPLETED,
        ], true);

        $score = 0;
        if ($regionDone) {
            $score += 25;
        }
        if ($summaryDone) {
            $score += 25;
        }
        if ($imagingDone) {
            $score += 25;
        }
        if ($eligibilityDone) {
            $score += 25;
        }

        return [
            'score' => $score,
            'region_done' => $regionDone,
            'summary_done' => $summaryDone,
            'imaging_done' => $imagingDone,
            'eligibility_done' => $eligibilityDone,
        ];
    }

    public function readinessScore(): int
    {
        return $this->readinessBreakdown()['score'];
    }

    public function isReadyForTriage(): bool
    {
        $breakdown = $this->readinessBreakdown();

        return $breakdown['region_done'] && $breakdown['summary_done'] && $breakdown['imaging_done'];
    }

    public function isEditableDraft(): bool
    {
        return in_array($this->status, [
            self::STATUS_DRAFT,
            self::STATUS_DOCUMENTS_REQUESTED,
            self::STATUS_PENDING_TRIAGE,
        ], true) && $this->files_purged_at === null;
    }

    public function isEligibleForPayment(): bool
    {
        return $this->triage_status === self::TRIAGE_APPROVED
            && $this->payment_status !== self::PAYMENT_PAID
            && $this->status === self::STATUS_ELIGIBLE_FOR_PAYMENT;
    }

    public function hasValidConsents(): bool
    {
        return $this->privacy_consent_at !== null && $this->triage_disclaimer_at !== null;
    }

    public function jointPreparationGuideKey(): string
    {
        $normalized = strtolower(trim((string) $this->anatomical_region));

        if (str_contains($normalized, 'knee') || str_contains($normalized, 'genou') || str_contains($normalized, 'ركب')) {
            return 'knee';
        }
        if (str_contains($normalized, 'hip') || str_contains($normalized, 'hanche') || str_contains($normalized, 'ورك')) {
            return 'hip';
        }
        if (str_contains($normalized, 'spine') || str_contains($normalized, 'rachis') || str_contains($normalized, 'عمود')) {
            return 'spine';
        }
        if (str_contains($normalized, 'shoulder') || str_contains($normalized, 'épaule') || str_contains($normalized, 'كتف')) {
            return 'shoulder';
        }

        return 'general';
    }
}
