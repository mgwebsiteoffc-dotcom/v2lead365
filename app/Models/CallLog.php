<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CallLog extends Model
{
    protected $fillable = [
        'organization_id',
        'lead_id',
        'user_id',
        'call_sid',
        'from_number',
        'to_number',
        'direction',
        'status',
        'duration',
        'recording_url',
        'recording_sid',
        'notes',
        'provider_data',
        'provider',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'provider_data' => 'array',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function transcript()
    {
        return $this->hasOne(\App\Models\CallTranscript::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getFormattedDurationAttribute(): string
    {
        if ($this->duration <= 0) return '0:00';

        $minutes = intdiv($this->duration, 60);
        $seconds = $this->duration % 60;

        return "{$minutes}:" . str_pad($seconds, 2, '0', STR_PAD_LEFT);
    }

    public function getStatusIconAttribute(): string
    {
        return match ($this->status) {
            'completed' => 'check-circle',
            'failed' => 'x-circle',
            'busy' => 'circle',
            'no_answer' => 'phone-off',
            'canceled' => 'ban',
            'in_progress' => 'phone',
            'ringing' => 'phone-call',
            default => 'phone',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'completed' => 'green',
            'failed', 'busy' => 'red',
            'no_answer', 'canceled' => 'orange',
            'in_progress', 'ringing' => 'blue',
            default => 'gray',
        };
    }

    public function getDirectionIconAttribute(): string
    {
        return $this->direction === 'inbound' ? 'phone' : 'upload';
    }
}