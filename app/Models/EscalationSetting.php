<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EscalationSetting extends Model
{
    protected $table = 'escalation_settings';

    protected $fillable = [
        'user_id', 'enabled', 'rep_minutes', 'manager_minutes', 'owner_minutes', 'manager_phone',
        'owner_auto_reply', 'owner_auto_reply_text', 'smart_assignment', 'language_match',
        'area_routing', 'workload_limit',
    ];

    protected $casts = [
        'enabled' => 'boolean', 'owner_auto_reply' => 'boolean', 'smart_assignment' => 'boolean',
        'language_match' => 'boolean', 'area_routing' => 'boolean',
    ];
}
