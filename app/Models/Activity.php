<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activity extends Model
{
    protected $fillable = [
        'organization_id',
        'lead_id',
        'user_id',
        'type',
        'content',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeIconAttribute(): string
    {
        return match($this->type) {
            'note' => '📝',
            'call' => '📞',
            'whatsapp' => '💬',
            'email' => '📧',
            'meeting' => '🤝',
            'status_change' => '🔄',
            'assignment' => '👤',
            'auto_notification' => '🔔',
            'meta_lead_captured' => '📘',
            'form_captured' => '📋',
            'widget_captured' => '🖼️',
            'follow_up_scheduled' => '📅',
            'follow_up_done' => '✅',
            'file_uploaded' => '📎',
            default => '⚡',
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return match($this->type) {
            'note' => 'Note Added',
            'call' => 'Call Logged',
            'whatsapp' => 'WhatsApp Message',
            'email' => 'Email Sent',
            'meeting' => 'Meeting',
            'status_change' => 'Status Changed',
            'assignment' => 'Lead Assigned',
            'meta_lead_captured' => 'Captured from Meta Ad',
            'form_captured' => 'Captured from Lead Form',
            'widget_captured' => 'Captured from Widget',
            'follow_up_scheduled' => 'Follow-up Scheduled',
            'follow_up_done' => 'Follow-up Completed',
            default => 'Activity',
        };
    }
}