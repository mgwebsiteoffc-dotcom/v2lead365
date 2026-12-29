<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /** Conversion events recorded against this organization's settings. */
    public function events(): HasMany
    {
        return $this->hasMany(MetaConversionEvent::class, 'organization_id', 'organization_id');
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

    /**
     * Effective CAPI settings for a lead.
     *
     * The organization-wide row stays the single source of truth (enable switch, dedup,
     * event mapping). If the lead came from a connected Page that has its own Pixel /
     * Dataset override (meta_page_pixels), those credentials replace the org's in an
     * in-memory copy. Nothing is persisted, and with no override the org row is returned
     * unchanged — so existing setups behave exactly as before.
     */
    public static function forLead(Lead $lead): ?self
    {
        $base = static::where('organization_id', $lead->organization_id)->first();

        if (!$base || empty($lead->source_page_id)) {
            return $base;
        }

        $override = MetaPagePixel::where('organization_id', $lead->organization_id)
            ->whereHas('metaIntegration', fn ($q) => $q
                ->where('organization_id', $lead->organization_id)
                ->where('page_id', $lead->source_page_id))
            ->first();

        if (!$override) {
            return $base;
        }

        $resolved = $base->replicate();

        if ($override->pixel_id || $override->dataset_id) {
            $resolved->pixel_id = $override->pixel_id;
            $resolved->dataset_id = $override->dataset_id;
        }
        if (!empty($override->access_token)) {
            $resolved->access_token = $override->access_token;
        }
        if (!empty($override->test_event_code)) {
            $resolved->test_event_code = $override->test_event_code;
        }

        return $resolved;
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