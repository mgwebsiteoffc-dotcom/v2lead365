<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    protected $fillable = [
        'super_admin_id',
        'title',
        'content',
        'type',
        'target',
        'is_active',
        'is_dismissible',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_dismissible' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'super_admin_id');
    }

    /**
     * Get active announcements for an organization
     */
    public static function getActive(?string $plan = null): \Illuminate\Database\Eloquent\Collection
    {
        return self::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->where(function ($q) use ($plan) {
                $q->where('target', 'all');
                if ($plan) {
                    $q->orWhere('target', $plan);
                }
            })
            ->latest()
            ->get();
    }

    public function getTypeColorAttribute(): string
    {
        return match ($this->type) {
            'info' => 'blue',
            'warning' => 'yellow',
            'success' => 'green',
            'danger' => 'red',
            default => 'gray',
        };
    }
}