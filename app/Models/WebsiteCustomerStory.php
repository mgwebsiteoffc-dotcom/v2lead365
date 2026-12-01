<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WebsiteCustomerStory extends Model
{
    protected $fillable = [
        'client_name',
        'company',
        'role',
        'city',
        'industry',
        'quote',
        'metric',
        'logo_path',
        'video_url',
        'video_caption',
        'rating',
        'sort_order',
        'is_published',
    ];

    protected $casts = [
        'rating' => 'integer',
        'sort_order' => 'integer',
        'is_published' => 'boolean',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('company');
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? asset('storage/' . $this->logo_path) : null;
    }

    /**
     * Return an embeddable URL only for known video providers. Keeping this
     * allowlist here means a CMS editor cannot inject an arbitrary iframe URL.
     */
    public function getVideoEmbedUrlAttribute(): ?string
    {
        if (!$this->video_url) {
            return null;
        }

        $parts = parse_url(trim($this->video_url));
        $host = strtolower($parts['host'] ?? '');
        $path = trim($parts['path'] ?? '', '/');
        $query = [];
        parse_str($parts['query'] ?? '', $query);

        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $id = explode('/', $path)[0] ?? '';
            return $id !== '' ? 'https://www.youtube-nocookie.com/embed/' . rawurlencode($id) : null;
        }

        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
            $id = $query['v'] ?? null;

            if (!$id && preg_match('~^(?:embed|shorts)/([^/]+)~', $path, $matches)) {
                $id = $matches[1];
            }

            return $id ? 'https://www.youtube-nocookie.com/embed/' . rawurlencode($id) : null;
        }

        if (in_array($host, ['vimeo.com', 'www.vimeo.com'], true) && preg_match('~(?:^|/)(\d+)$~', $path, $matches)) {
            return 'https://player.vimeo.com/video/' . $matches[1];
        }

        if ($host === 'player.vimeo.com' && preg_match('~^video/(\d+)$~', $path, $matches)) {
            return 'https://player.vimeo.com/video/' . $matches[1];
        }

        return null;
    }

    public function getInitialsAttribute(): string
    {
        return Str::of($this->client_name)
            ->squish()
            ->explode(' ')
            ->take(2)
            ->map(fn (string $part) => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');
    }
}
