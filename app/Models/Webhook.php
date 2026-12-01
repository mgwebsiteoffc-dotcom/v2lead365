<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Webhook extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'name',
        'url',
        'events',
        'secret',
        'is_active',
        'success_count',
        'failure_count',
        'last_triggered_at',
    ];

    protected $casts = [
        'events' => 'array',
        'is_active' => 'boolean',
        'last_triggered_at' => 'datetime',
    ];

    protected $hidden = ['secret'];

    public static function getAvailableEvents(): array
    {
        return [
            'lead.created' => 'Lead Created',
            'lead.updated' => 'Lead Updated',
            'lead.deleted' => 'Lead Deleted',
            'lead.stage_changed' => 'Lead Stage Changed',
            'lead.assigned' => 'Lead Assigned',
            'lead.won' => 'Lead Won',
            'lead.lost' => 'Lead Lost',
            'form.submitted' => 'Form Submitted',
            'meta.lead_received' => 'Meta Lead Received',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(WebhookLog::class)->latest();
    }

    public function getSuccessRateAttribute(): float
    {
        $total = $this->success_count + $this->failure_count;
        return $total > 0 ? round(($this->success_count / $total) * 100, 1) : 0;
    }
}