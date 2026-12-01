<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaSyncLog extends Model
{
    protected $fillable = [
        'organization_id',
        'meta_integration_id',
        'type',
        'leads_fetched',
        'leads_created',
        'leads_updated',
        'leads_skipped',
        'date_from',
        'date_to',
        'form_ids',
        'status',
        'error_message',
        'duration_seconds',
    ];

    protected $casts = [
        'date_from' => 'datetime',
        'date_to' => 'datetime',
        'form_ids' => 'array',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function integration(): BelongsTo
    {
        return $this->belongsTo(MetaIntegration::class, 'meta_integration_id');
    }

    public function getFormattedDurationAttribute(): string
    {
        if ($this->duration_seconds < 60) return $this->duration_seconds . 's';
        return intdiv($this->duration_seconds, 60) . 'm ' . ($this->duration_seconds % 60) . 's';
    }
}