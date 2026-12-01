<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SignupAutomation extends Model
{
    protected $fillable = [
        'name',
        'trigger_event',
        'delay_minutes',
        'abandon_after_hours',
        'trial_days_before',
        'template_name',
        'body_params',
        'conditions',
        'is_active',
        'send_count',
        'last_sent_at',
    ];

    protected $casts = [
        'body_params' => 'array',
        'conditions' => 'array',
        'is_active' => 'boolean',
        'delay_minutes' => 'integer',
        'abandon_after_hours' => 'integer',
        'trial_days_before' => 'integer',
        'send_count' => 'integer',
        'last_sent_at' => 'datetime',
    ];

    public function logs(): HasMany
    {
        return $this->hasMany(SignupAutomationLog::class)->latest();
    }

    /**
     * Canonical journey events an automation can hook into.
     */
    public static function events(): array
    {
        return config('leadflow.signup_automation.events', []);
    }

    public function getTriggerLabelAttribute(): string
    {
        return self::events()[$this->trigger_event]['label'] ?? ucwords(str_replace('_', ' ', $this->trigger_event));
    }
}
