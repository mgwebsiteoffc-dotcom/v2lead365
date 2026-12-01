<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Widget extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'name',
        'type',
        'config',
        'embed_key',
        'is_active',
        'impressions',
        'conversions',
        'trigger_settings',
    ];

    protected $casts = [
        'config' => 'array',
        'trigger_settings' => 'array',
        'is_active' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Widget $widget) {
            if (empty($widget->embed_key)) {
                $widget->embed_key = Str::random(32);
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function getEmbedScriptAttribute(): string
    {
        return '<script src="' . asset('js/widget.js') . '" data-key="' . $this->embed_key . '"></script>';
    }

    public function getConversionRateAttribute(): float
    {
        if ($this->impressions === 0) return 0;
        return round(($this->conversions / $this->impressions) * 100, 2);
    }
}