<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Automation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'name',
        'description',
        'is_active',
        'trigger_type',
        'trigger_conditions',
        'actions',
        'executions_count',
        'last_executed_at',
        'round_robin_last_user_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'trigger_conditions' => 'array',
        'actions' => 'array',
        'last_executed_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AutomationLog::class)->latest();
    }

    public function getTriggerLabelAttribute(): string
    {
        return match ($this->trigger_type) {
            'lead_created' => 'When a new lead is created',
            'lead_stage_changed' => 'When lead stage changes',
            'lead_assigned' => 'When a lead is assigned',
            'lead_priority_changed' => 'When lead priority changes',
            'follow_up_due' => 'When follow-up is due',
            'no_contact_x_hours' => 'When no contact for X hours',
            'form_submitted' => 'When a form is submitted',
            'meta_lead_received' => 'When Meta lead is received',
            'meeting_reminder' => 'Meeting reminder (before/on/after the meeting)',
            default => ucfirst(str_replace('_', ' ', $this->trigger_type)),
        };
    }
}