<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDoctor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MedicalGuide extends Model
{
    use BelongsToDoctor;

    public const CATEGORIES = [
        'knee',
        'spine',
        'shoulder',
        'metabolic_joint',
    ];

    protected $fillable = [
        'doctor_id',
        'category',
        'slug_ar',
        'slug_fr',
        'title_ar',
        'title_fr',
        'direct_answer_ar',
        'direct_answer_fr',
        'body_ar',
        'body_fr',
        'meta_description_ar',
        'meta_description_fr',
        'last_reviewed_at',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'last_reviewed_at' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public static function resolveByLocaleAndSlug(string $locale, string $slug): ?self
    {
        $column = $locale === 'ar' ? 'slug_ar' : 'slug_fr';

        return self::query()->published()->where($column, $slug)->first();
    }

    public function localizedTitle(string $locale): string
    {
        return $locale === 'ar' ? $this->title_ar : $this->title_fr;
    }

    public function localizedSlug(string $locale): string
    {
        return $locale === 'ar' ? $this->slug_ar : $this->slug_fr;
    }

    public function localizedDirectAnswer(string $locale): string
    {
        return $locale === 'ar' ? $this->direct_answer_ar : $this->direct_answer_fr;
    }

    public function localizedBody(string $locale): string
    {
        return $locale === 'ar' ? $this->body_ar : $this->body_fr;
    }

    public function localizedMetaDescription(string $locale): string
    {
        $meta = $locale === 'ar' ? $this->meta_description_ar : $this->meta_description_fr;

        return filled($meta) ? (string) $meta : Str::limit($this->localizedDirectAnswer($locale), 155);
    }

    public function renderedBody(string $locale): string
    {
        return Str::markdown($this->localizedBody($locale), [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function schemaLanguage(string $locale): string
    {
        return $locale === 'ar' ? 'ar' : 'fr';
    }
}
