<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use App\Services\SeoService;

class BlogPost extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'super_admin_id', 'blog_category_id', 'title', 'slug',
        'excerpt', 'body', 'featured_image', 'featured_image_alt',
        'meta_title', 'meta_description', 'meta_keywords',
        'og_title', 'og_description', 'og_image', 'canonical_url',
        'schema_markup', 'faq_schema', 'status', 'published_at',
        'scheduled_at', 'is_featured', 'noindex', 'reading_time',
        'views_count', 'tags', 'author_name',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'is_featured' => 'boolean',
        'noindex' => 'boolean',
        'tags' => 'array',
        'schema_markup' => 'array',
        'faq_schema' => 'array',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (BlogPost $post) {
            if (empty($post->slug)) {
                $post->slug = Str::slug($post->title);
            }
            $post->reading_time = self::calculateReadingTime($post->body ?? '');
        });

        static::updating(function (BlogPost $post) {
            $post->reading_time = self::calculateReadingTime($post->body ?? '');
        });
    }

    public static function calculateReadingTime(string $text): int
    {
        $wordCount = str_word_count(strip_tags($text));
        return max(1, (int) ceil($wordCount / 200));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'super_admin_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where('published_at', '<=', now());
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function getUrlAttribute(): string
    {
        return route('blog.show', $this->slug);
    }

    public function getImageUrlAttribute(): string
    {
        if ($this->featured_image) {
            return asset('storage/' . $this->featured_image);
        }
        return 'https://placehold.co/1200x630/3B82F6/FFFFFF?text=' . urlencode(Str::limit($this->title, 30));
    }

    public function getSeoTitleAttribute(): string
    {
        if ($this->meta_title) {
            return Str::limit($this->meta_title, 60, '');
        }

        $title = Str::of($this->title)
            ->replaceMatches('/\s*\|\s*2026 Guide/i', '')
            ->replaceMatches('/\s*\|\s*.*/', '')
            ->trim()
            ->toString();

        return Str::limit($title . ' | Lead365', 60, '');
    }

    public function getSeoDescriptionAttribute(): string
    {
        return Str::limit($this->meta_description ?: strip_tags($this->excerpt ?: $this->body), 155, '');
    }

    /**
     * Generate Article schema
     */
    public function getArticleSchemaAttribute(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $this->title,
            'description' => $this->seo_description,
            'image' => $this->image_url,
            'author' => [
                '@type' => 'Person',
                'name' => $this->author_name ?: SeoService::DEFAULT_AUTHOR_NAME,
                'description' => SeoService::DEFAULT_AUTHOR_DESCRIPTION,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'Lead365',
                'logo' => ['@type' => 'ImageObject', 'url' => asset('images/logo.png')],
            ],
            'datePublished' => $this->published_at?->toIso8601String(),
            'dateModified' => $this->updated_at?->toIso8601String(),
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $this->url],
        ];
    }
}
