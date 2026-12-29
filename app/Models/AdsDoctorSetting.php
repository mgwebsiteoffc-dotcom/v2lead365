<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdsDoctorSetting extends Model
{
    protected $table = 'ads_doctor_settings';

    protected $fillable = [
        'user_id', 'service_areas', 'block_test_numbers', 'velocity_limit', 'anti_waste_enabled',
        'health', 'health_checked_at', 'last_audience_sync_at', 'audience_sync_log',
    ];

    protected $casts = [
        'service_areas' => 'array', 'health' => 'array', 'audience_sync_log' => 'array',
        'block_test_numbers' => 'boolean', 'anti_waste_enabled' => 'boolean',
        'health_checked_at' => 'datetime', 'last_audience_sync_at' => 'datetime', 'velocity_limit' => 'integer',
    ];
}
