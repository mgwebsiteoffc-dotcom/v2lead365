<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoogleAdsSyncLog extends Model
{
    protected $fillable = [
        'organization_id',
        'google_ads_integration_id',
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
        return $this->belongsTo(GoogleAdsIntegration::class, 'google_ads_integration_id');
    }
}
