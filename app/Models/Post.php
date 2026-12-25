<?php

namespace App\Models;

use App\Models\Concerns\BelongsToDoctor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Post extends Model
{
    use BelongsToDoctor;

    public const CATEGORIES = [
        'knee',
        'hip',
        'spine',
        'shoulder_rehab',
        'imaging_guide',
    ];

    protected $fillable = [
        'doctor_id',
        'author_id',
        'category',
        'cover_image',
        'title_ar',
        'title_fr',
        'title_en',
        'slug_ar',
        'slug_fr',
        'slug_en',
        'excerpt_ar',
        'excerpt_fr',
        'excerpt_en',
        'body_ar',
        'body_fr',
        'body_en',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    public static function resolveByLocaleAndSlug(string $locale, string $slug): ?self
    {
        $column = match ($locale) {
            'ar' => 'slug_ar',
            'en' => 'slug_en',
            default => 'slug_fr',
        };

        return self::query()->published()->where($column, $slug)->first();
    }

    public function localizedTitle(string $locale): string
    {
        return match ($locale) {
            'ar' => $this->title_ar,
            'en' => $this->title_en,
            default => $this->title_fr,
        };
    }

    public function localizedSlug(string $locale): string
    {
        return match ($locale) {
            'ar' => $this->slug_ar,
            'en' => $this->slug_en,
            default => $this->slug_fr,
        };
    }

    public function localizedExcerpt(string $locale): string
    {
        $excerpt = match ($locale) {
            'ar' => $this->excerpt_ar,
            'en' => $this->excerpt_en,
            default => $this->excerpt_fr,
        };

        if (filled($excerpt)) {
            return (string) $excerpt;
        }

        return Str::limit(strip_tags($this->renderedBody($locale)), 180);
    }

    public function localizedBody(string $locale): string
    {
        return match ($locale) {
            'ar' => $this->body_ar,
            'en' => $this->body_en,
            default => $this->body_fr,
        };
    }

    public function renderedBody(string $locale): string
    {
        return Str::markdown($this->localizedBody($locale), [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function coverUrl(): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        return Storage::disk('public')->url($this->cover_image);
    }

    public static function makeSlug(string $value, string $locale = 'fr'): string
    {
        $trimmed = trim($value);
        if ($locale === 'ar') {
            $cleaned = preg_replace('/[^\p{Arabic}\p{L}\p{N}\s-]+/u', '', $trimmed) ?? '';
            $dashed = preg_replace('/[\s-]+/u', '-', trim($cleaned)) ?? '';

            return mb_strtolower(trim($dashed, '-')) ?: 'article-'.Str::lower(Str::random(6));
        }

        return Str::slug($trimmed) ?: 'article-'.Str::lower(Str::random(6));
    }
}
