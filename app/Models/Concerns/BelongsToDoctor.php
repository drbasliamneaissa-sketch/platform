<?php

namespace App\Models\Concerns;

use App\Models\Doctor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToDoctor
{
    public static function bootBelongsToDoctor(): void
    {
        static::addGlobalScope('doctor', function (Builder $builder): void {
            $doctor = currentDoctor();
            if ($doctor !== null) {
                $builder->where($builder->getModel()->qualifyColumn('doctor_id'), $doctor->id);
            }
        });

        static::creating(function (Model $model): void {
            if (! $model->getAttribute('doctor_id')) {
                $doctor = currentDoctor();
                if ($doctor !== null) {
                    $model->setAttribute('doctor_id', $doctor->id);
                }
            }
        });
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id');
    }

    public function scopeForDoctor(Builder $query, Doctor|int $doctor): Builder
    {
        $doctorId = $doctor instanceof Doctor ? $doctor->id : $doctor;

        return $query
            ->withoutGlobalScope('doctor')
            ->where($query->getModel()->qualifyColumn('doctor_id'), $doctorId);
    }
}
