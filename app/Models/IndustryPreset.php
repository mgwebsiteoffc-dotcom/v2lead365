<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Super-admin customisation of one industry's defaults (wording, lead fields,
 * intent signals). One row per industry; missing rows fall back to config.
 */
class IndustryPreset extends Model
{
    protected $table = 'industry_presets';

    protected $fillable = ['industry', 'vocabulary', 'lead_fields', 'intent_signals'];

    protected $casts = [
        'vocabulary' => 'array',
        'lead_fields' => 'array',
        'intent_signals' => 'array',
    ];

    public static function for(string $industry): ?self
    {
        return static::query()->where('industry', $industry)->first();
    }
}
