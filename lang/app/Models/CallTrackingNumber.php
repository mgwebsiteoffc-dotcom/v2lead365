<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CallTrackingNumber extends Model
{
    protected $fillable = [
        'organization_id',
        'tracking_number',
        'forward_to_number',
        'label',
        'source_tag',
        'provider',
        'is_active',
        'total_calls',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}