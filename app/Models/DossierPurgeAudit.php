<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DossierPurgeAudit extends Model
{
    protected $fillable = [
        'medical_case_id',
        'triage_status',
        'payment_status',
        'privacy_consent_at',
        'triage_disclaimer_at',
        'consent_version',
        'purged_at',
    ];

    protected function casts(): array
    {
        return [
            'privacy_consent_at' => 'datetime',
            'triage_disclaimer_at' => 'datetime',
            'purged_at' => 'datetime',
        ];
    }
}
