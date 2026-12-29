<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Owner-editable points for an intent event (clicks, downloads, replies, bookings). */
class IntentScoringRule extends Model
{
    protected $table = 'intent_scoring_rules';

    protected $fillable = ['user_id', 'key', 'label', 'points', 'enabled'];

    protected $casts = ['points' => 'integer', 'enabled' => 'boolean'];

    /**
     * Fallback signals when an owner has no organisation/industry. The real
     * list comes from config('leadflow.intent_signal_presets.{industry}') via
     * IntentSignalService::syncDefaults().
     */
    public const DEFAULTS = [
        'pricing_page_viewed' => ['Pricing page viewed', 10],
        'pricing_revisit' => ['Pricing page revisit (2nd visit in 24h)', 10],
        'brochure_clicked' => ['Brochure / catalogue opened', 10],
        'price_list_downloaded' => ['Price list / rate card downloaded', 15],
        'video_watched' => ['Video watched 80%+', 15],
        'flow_completed' => ['Qualifying flow completed', 15],
        'visit_booked' => ['Appointment / visit booked', 15],
        'budget_stated' => ['Budget stated in AI chat', 25],
        'breakup_reply' => ['Replied after breakup message', 20],
        'out_of_area' => ['Outside service area', -20],
        'invalid_number' => ['Wrong / invalid number', -40],
        'opt_out' => ['Asked to stop messages', -50],
    ];

    /**
     * Labels used before the industry presets existed. A rule still carrying one
     * of these labels was never customised, so syncDefaults() may re-label it.
     */
    public const LEGACY_LABELS = [
        'brochure_clicked' => 'Brochure clicked',
        'price_list_downloaded' => 'Price list downloaded',
        'video_watched' => 'Video tour watched 80%+',
        'flow_completed' => 'EMI / price flow completed',
        'visit_booked' => 'Visit / demo booked',
        'budget_stated' => 'Budget stated in AI chat',
    ];

    /** Rules belong to an owner; a rule is "preset" when the industry library knows its key. */
    public function isCustom(): bool
    {
        return config('leadflow.intent_signal_library.' . $this->key) === null;
    }
}
