<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SignupAutomationLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'signup_automation_id',
        'signup_journey_id',
        'organization_id',
        'phone',
        'template_name',
        'status',
        'response',
    ];

    protected $casts = [
        'response' => 'array',
        'created_at' => 'datetime',
    ];

    public function automation(): BelongsTo
    {
        return $this->belongsTo(SignupAutomation::class, 'signup_automation_id');
    }

    public function journey(): BelongsTo
    {
        return $this->belongsTo(SignupJourney::class, 'signup_journey_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
