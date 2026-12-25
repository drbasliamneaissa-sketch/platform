<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'doctor_id',
        'name',
        'email',
        'phone',
        'role',
        'locale',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
        ];
    }

    public function doctorTenant(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'doctor_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function medicalCases(): HasMany
    {
        return $this->hasMany(MedicalCase::class);
    }

    public function clinicalSnippets(): HasMany
    {
        return $this->hasMany(ClinicalSnippet::class, 'doctor_user_id');
    }

    public function activeSubscription(Doctor|int|null $doctor = null): ?Subscription
    {
        $doctorId = $doctor instanceof Doctor ? $doctor->id : ($doctor ?? currentDoctor()?->id);

        return $this->subscriptions()
            ->with(['plan' => fn ($q) => $q->withoutGlobalScope('doctor')])
            ->where('status', 'active')
            ->where(function ($query): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->when($doctorId !== null, function ($query) use ($doctorId): void {
                $query->whereHas('plan', fn ($sub) => $sub->forDoctor((int) $doctorId));
            })
            ->latest('starts_at')
            ->first();
    }

    public function hasActiveSubscription(Doctor|int|null $doctor = null): bool
    {
        $doctorId = $doctor instanceof Doctor ? $doctor->id : ($doctor ?? currentDoctor()?->id);

        return $this->subscriptions()
            ->where('status', 'active')
            ->where(function ($query): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->when($doctorId !== null, function ($query) use ($doctorId): void {
                $query->whereHas('plan', fn ($sub) => $sub->forDoctor((int) $doctorId));
            })
            ->exists();
    }

    public function isDoctor(): bool
    {
        return $this->role === 'doctor';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPlatformAdmin(): bool
    {
        return (bool) $this->is_platform_admin;
    }

    public function isAssistant(): bool
    {
        return $this->role === 'assistant';
    }

    public function isMedicalStaff(): bool
    {
        return in_array($this->role, ['doctor', 'admin'], true);
    }

    public function isClinicalStaff(): bool
    {
        return in_array($this->role, ['doctor', 'admin', 'assistant'], true);
    }

    public function portalRoute(): string
    {
        if ($this->isMedicalStaff()) {
            return route('doctor.cases.index', absolute: false);
        }

        if ($this->isAssistant()) {
            return route('assistant.cases.index', absolute: false);
        }

        return route('dashboard', absolute: false);
    }
}
