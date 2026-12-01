<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SignupJourney extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'resume_token',
        'email',
        'business_name',
        'industry',
        'status',
        'organization_id',
        'started_at',
        'payment_at',
        'completed_at',
        'abandoned_at',
        'trial_ends_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'payment_at' => 'datetime',
        'completed_at' => 'datetime',
        'abandoned_at' => 'datetime',
        'trial_ends_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function automationLogs(): HasMany
    {
        return $this->hasMany(SignupAutomationLog::class);
    }

    /**
     * Most recent progress timestamp — used to decide when a journey is "stale".
     */
    public function lastProgressAt(): ?\Illuminate\Support\Carbon
    {
        return $this->payment_at ?? $this->started_at ?? $this->created_at;
    }
}
