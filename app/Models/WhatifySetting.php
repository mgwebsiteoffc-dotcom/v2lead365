<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatifySetting extends Model
{
    protected $fillable = [
        'organization_id',
        'api_key',
        'default_template',
        'is_active',
        'last_tested_at',
        'last_test_success',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_tested_at' => 'datetime',
        'last_test_success' => 'boolean',
    ];

    protected $hidden = ['api_key'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function getDecryptedApiKey(): ?string
    {
        if (empty($this->api_key)) return null;
        try {
            return decrypt($this->api_key);
        } catch (\Exception $e) {
            return null;
        }
    }
}
