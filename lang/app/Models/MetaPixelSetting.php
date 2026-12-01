<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaPixelSetting extends Model
{
    protected $fillable = [
        'organization_id',
        'meta_integration_id',
        'pixel_id',
        'dataset_id',
        'access_token',
        'test_event_code',
        'capi_enabled',
        'dedup_enabled',
        'event_mapping',
        'settings',
    ];

    protected $casts = [
        'capi_enabled' => 'boolean',
        'dedup_enabled' => 'boolean',
        'event_mapping' => 'array',
        'settings' => 'array',
    ];

    protected $hidden = ['access_token'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function metaIntegration(): BelongsTo
    {
        return $this->belongsTo(MetaIntegration::class);
    }

    /**
     * Get default event mapping (CRM stage → Meta event)
     */
    public static function getDefaultEventMapping(): array
    {
        return [
            'lead_created' => 'Lead',
            'lead_contacted' => 'Contact',
            'site_visit_scheduled' => 'Schedule',
            'demo_scheduled' => 'Schedule',
            'proposal_sent' => 'SubmitApplication',
            'negotiation' => 'InitiateCheckout',
            'lead_won' => 'Purchase',
        ];
    }

    public function getDecryptedAccessToken(): ?string
    {
        if (empty($this->access_token)) return null;
        try {
            return decrypt($this->access_token);
        } catch (\Exception $e) {
            return null;
        }
    }
}