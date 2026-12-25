<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDoctor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalCaseFile extends Model
{
    use BelongsToDoctor;

    protected $fillable = [
        'doctor_id',
        'medical_case_id',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
    ];

    public function medicalCase(): BelongsTo
    {
        return $this->belongsTo(MedicalCase::class);
    }

    public function isImage(): bool
    {
        return str_starts_with(strtolower((string) $this->mime_type), 'image/');
    }

    public function isPdf(): bool
    {
        return strtolower((string) $this->mime_type) === 'application/pdf'
            || str_ends_with(strtolower((string) $this->original_name), '.pdf');
    }
}
