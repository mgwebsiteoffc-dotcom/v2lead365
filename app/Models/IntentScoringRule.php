<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Owner-editable points for an intent event (clicks, downloads, replies, bookings). */
class IntentScoringRule extends Model
{
    protected $table = 'intent_scoring_rules';

    protected $fillable = ['user_id', 'key', 'label', 'points', 'enabled'];

    protected $casts = ['points' => 'integer', 'enabled' => 'boolean'];

    /** key => [label, default points] — the prototype's signal list. */
    public const DEFAULTS = [
        'brochure_clicked' => ['Brochure clicked', 10],
        'price_list_downloaded' => ['Price list downloaded', 15],
        'pricing_revisit' => ['Pricing page revisit (2nd visit in 24h)', 10],
        'video_watched' => ['Video tour watched 80%+', 15],
        'breakup_reply' => ['Replied after breakup message', 20],
        'flow_completed' => ['EMI / price flow completed', 15],
        'visit_booked' => ['Visit / demo booked', 15],
        'budget_stated' => ['Budget stated in AI chat', 25],
        'out_of_area' => ['Outside service area', -20],
        'invalid_number' => ['Wrong / invalid number', -40],
    ];
}
