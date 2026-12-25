<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDoctor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use BelongsToDoctor, HasFactory;

    protected $fillable = [
        'doctor_id',
        'slug',
        'name',
        'description',
        'price_dzd',
        'price_eur',
        'price_usd',
        'billing_cycle',
        'sla_hours',
        'stripe_price_id',
        'features',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'features' => 'array',
            'price_dzd' => 'integer',
            'price_eur' => 'integer',
            'price_usd' => 'integer',
            'sla_hours' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function localizedName(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return $this->name[$locale] ?? $this->name['fr'] ?? (string) $this->slug;
    }

    public function localizedDescription(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return $this->description[$locale] ?? $this->description['fr'] ?? '';
    }

    /**
     * @return list<string>
     */
    public function localizedFeatures(?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();
        $list = $this->features[$locale] ?? $this->features['fr'] ?? [];

        return is_array($list) ? array_values($list) : [];
    }

    public function durationDays(): int
    {
        return match ($this->billing_cycle) {
            'monthly' => 30,
            'quarterly' => 90,
            'yearly' => 365,
            default => 30,
        };
    }

    public function formattedEur(): string
    {
        return number_format($this->price_eur / 100, 0).' €';
    }

    public function formattedUsd(): string
    {
        return '$'.number_format($this->price_usd / 100, 0);
    }

    public function formattedSla(): ?string
    {
        $hours = $this->sla_hours ?? $this->doctor?->default_sla_hours;

        return $hours ? "{$hours}h" : null;
    }
}
