<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappPlatformTemplate extends Model
{
    protected $fillable = [
        'template_name',
        'label',
        'category',
        'language',
        'body',
        'header',
        'footer',
        'variable_count',
        'is_enabled',
        'sort_order',
        'raw',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'variable_count' => 'integer',
        'sort_order' => 'integer',
        'raw' => 'array',
    ];

    public function getDisplayLabelAttribute(): string
    {
        return $this->label ?: $this->template_name;
    }
}
