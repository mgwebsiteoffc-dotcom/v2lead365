<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PipelineStage extends Model
{
    protected $fillable = [
        'organization_id',
        'name',
        'color',
        'position',
        'is_won',
        'is_lost',
        'is_default',
        'meta_event_name',
        'meta_event_value_multiplier',
        'meta_event_enabled',
        'google_conversion_action',
        'google_conversion_name',
        'google_value_multiplier',
        'google_event_enabled',
    ];

    protected $casts = [
        'is_won' => 'boolean',
        'is_lost' => 'boolean',
        'is_default' => 'boolean',
        'meta_event_enabled' => 'boolean',
        'google_event_enabled' => 'boolean',
        'google_value_multiplier' => 'decimal:2',
        'meta_event_value_multiplier' => 'decimal:2',
    ];

    /**
     * Available Meta events for mapping
     */
    public static function getMetaEventOptions(): array
    {
        return [
            '' => '— No Event —',
            'Lead' => '📥 Lead (New lead captured)',
            'Contact' => '📞 Contact (Lead contacted)',
            'ViewContent' => '👁️ ViewContent (Showed interest)',
            'Schedule' => '📅 Schedule (Meeting/demo booked)',
            'SubmitApplication' => '📋 SubmitApplication (Quote/proposal sent)',
            'InitiateCheckout' => '🛒 InitiateCheckout (Negotiation stage)',
            'AddToCart' => '🛍️ AddToCart (Strong buying intent)',
            'StartTrial' => '🚀 StartTrial (Trial started)',
            'Subscribe' => '🔔 Subscribe (Subscribed)',
            'CompleteRegistration' => '✅ CompleteRegistration (Fully onboarded)',
            'Purchase' => '🎉 Purchase (Deal closed / Won)',
            'Donate' => '💰 Donate (Payment received)',
            'FindLocation' => '📍 FindLocation (Location visited)',
            'LeadLost' => '🚫 LeadLost (Custom — lead lost)',
            'LeadSpam' => '🗑️ LeadSpam (Custom — spam / fake lead)',
            'CustomEvent' => '⚡ Custom Event',
        ];
    }

    /**
     * Custom (non-standard) events that mark a lead as lost or spam. They are
     * the only events a Lost stage may be mapped to, and they never carry a value.
     */
    public const NEGATIVE_META_EVENTS = ['LeadLost', 'LeadSpam'];

    public static function getLostStageMetaEventOptions(): array
    {
        return array_intersect_key(
            self::getMetaEventOptions(),
            array_flip(['', ...self::NEGATIVE_META_EVENTS])
        );
    }

    /**
     * Get event quality score for this stage
     * Meta uses this to understand funnel progression
     */
    public function getEventQualityAttribute(): string
    {
        if ($this->is_won) return 'high';
        if ($this->is_lost) return 'low';

        // Based on position in pipeline
        $totalStages = self::where('organization_id', $this->organization_id)
            ->where('is_lost', false)
            ->count();

        if ($totalStages <= 1) return 'medium';

        $ratio = $this->position / $totalStages;

        if ($ratio >= 0.7) return 'high';
        if ($ratio >= 0.4) return 'medium';
        return 'low';
    }

    /**
     * Calculate event value based on deal value and multiplier
     */
    public function calculateEventValue(?float $dealValue): float
    {
        if (!$dealValue || $dealValue <= 0) return 0;
        return round($dealValue * $this->meta_event_value_multiplier, 2);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'pipeline_stage_id');
    }

    public function getLeadsCountAttribute(): int
    {
        return $this->leads()->count();
    }
}