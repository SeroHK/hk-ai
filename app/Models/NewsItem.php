<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NewsItem extends Model
{
    use HasFactory;

    public const SOURCE_TYPES = [
        'official',
        'gaming',
        'podcast',
        'industry',
    ];

    public const CATEGORIES = [
        'Official Statements',
        'Gaming & Interactive',
        'Podcasts & Discussions',
        'Tools & Dev',
        'Research & Breakthroughs',
    ];

    protected $fillable = [
        'guid',
        'slug',
        'title',
        'simple_title',
        'source_name',
        'source_type',
        'source_url',
        'thumbnail_url',
        'category',
        'relevance_score',
        'standard_summary',
        'simple_summary',
        'why_it_matters',
        'tags',
        'views_count',
        'likes_count',
        'is_featured',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'relevance_score' => 'integer',
            'views_count' => 'integer',
            'likes_count' => 'integer',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Generate a guaranteed-unique URL-friendly slug from a headline.
     */
    public static function generateUniqueSlug(string $title, ?string $fallbackSeed = null): string
    {
        $base = Str::slug(Str::limit($title, 90, ''));
        if ($base === '') {
            $base = 'ai-story-'.substr(md5($fallbackSeed ?? Str::uuid()->toString()), 0, 8);
        }

        $slug = $base;
        $suffix = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = Str::limit($base, 110, '').'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * Allow only safe HTTP(S) URLs to prevent javascript:/data: XSS injection.
     */
    public static function sanitizeUrl(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || strlen($trimmed) > 2048) {
            return null;
        }

        $validated = filter_var($trimmed, FILTER_VALIDATE_URL);
        if ($validated === false) {
            return null;
        }

        $scheme = strtolower((string) parse_url($validated, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return $validated;
    }

    /**
     * Normalize a feed GUID into a safe unique key (<= 255 chars).
     */
    public static function normalizeGuid(string $rawGuid): string
    {
        $clean = trim($rawGuid);
        if (strlen($clean) <= 255) {
            return $clean;
        }

        return 'sha256:'.hash('sha256', $clean);
    }

    public function scopeCategory(Builder $query, ?string $category): Builder
    {
        if ($category && in_array($category, self::CATEGORIES, true)) {
            return $query->where('category', $category);
        }

        return $query;
    }

    public function scopeSourceType(Builder $query, ?string $sourceType): Builder
    {
        if ($sourceType && in_array($sourceType, self::SOURCE_TYPES, true)) {
            return $query->where('source_type', $sourceType);
        }

        return $query;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        // Escape LIKE wildcards to avoid expensive wildcard abuse
        $escaped = addcslashes($term, '%_\\');
        $pattern = "%{$escaped}%";

        return $query->where(function (Builder $q) use ($pattern) {
            $q->where('title', 'like', $pattern)
                ->orWhere('simple_title', 'like', $pattern)
                ->orWhere('standard_summary', 'like', $pattern)
                ->orWhere('simple_summary', 'like', $pattern)
                ->orWhere('why_it_matters', 'like', $pattern)
                ->orWhere('source_name', 'like', $pattern);
        });
    }

    public function scopeFeaturedDigest(Builder $query): Builder
    {
        return $query
            ->where('is_featured', true)
            ->where('published_at', '>=', now()->subHours(48))
            ->orderByDesc('relevance_score')
            ->orderByDesc('published_at');
    }
}
