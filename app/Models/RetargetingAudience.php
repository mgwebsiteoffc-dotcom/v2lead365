<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A Meta custom audience Lead365 keeps in sync automatically (hashed phones). */
class RetargetingAudience extends Model
{
    protected $table = 'retargeting_audiences';

    protected $fillable = [
        'user_id', 'key', 'name', 'description', 'window_days', 'meta_audience_id', 'size', 'est_cpl',
        'enabled', 'last_synced_at',
    ];

    protected $casts = ['enabled' => 'boolean', 'last_synced_at' => 'datetime', 'window_days' => 'integer', 'size' => 'integer'];

    public const RULES = [
        'pricing_viewers' => ['name' => 'Pricing page viewers', 'description' => 'Visited /pricing 2+ times in the window', 'window_days' => 30],
        'brochure_clickers' => ['name' => 'Brochure / price-list clickers', 'description' => 'Clicked a brochure or downloaded the price PDF', 'window_days' => 14],
        'visited_not_won' => ['name' => 'Visited — not booked', 'description' => 'Stage reached "visit done", not Won within 7 days', 'window_days' => 60],
        'no_shows' => ['name' => 'No-shows', 'description' => 'Visit / demo booked but did not show — recovery creative', 'window_days' => 60],
        'breakup_repliers' => ['name' => 'Breakup repliers', 'description' => 'Replied after the D7 breakup message — warmest signal', 'window_days' => 90],
        'hot_not_won' => ['name' => 'Hot leads still open', 'description' => 'Score ≥ 70 and stage not Won', 'window_days' => 90],
    ];
}
