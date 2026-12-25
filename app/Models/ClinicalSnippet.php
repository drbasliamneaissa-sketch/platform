<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDoctor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalSnippet extends Model
{
    use BelongsToDoctor;

    public const SECTIONS = [
        'plain_summary',
        'scan_verification',
        'treatment_options',
        'next_steps',
        'local_doctor_questions',
        'general',
    ];

    public const LANGUAGES = ['ar', 'fr'];

    protected $fillable = [
        'doctor_id',
        'doctor_user_id',
        'section',
        'language',
        'title',
        'content',
    ];

    public function doctorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_user_id');
    }
}
