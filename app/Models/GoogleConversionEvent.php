<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoogleConversionEvent extends Model
{
    protected $fillable = [
        'organization_id',
        'lead_id',
        'pipeline_stage_id',
        'conversion_action',
        'conversion_action_name',
        'gclid',
        'conversion_value',
        'currency_code',
        'status',
        'attempts',
        'error_message',
        'response',
        'is_auto_triggered',
        'sent_at',
    ];

    protected $casts = [
        'conversion_value' => 'decimal:2',
        'response' => 'array',
        'is_auto_triggered' => 'boolean',
        'sent_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function pipelineStage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class);
    }
}
