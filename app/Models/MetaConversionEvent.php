<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MetaConversionEvent extends Model
{
    protected $fillable = [
        'organization_id',
        'lead_id',
        'event_name',
        'event_id',
        'pixel_id',
        'dataset_id',
        'user_data',
        'custom_data',
        'event_source_url',
        'action_source',
        'value',
        'currency',
        'status',
        'meta_response',
        'error_message',
        'retry_count',
        'sent_at',
        'event_time',
    ];

    protected $casts = [
        'user_data' => 'array',
        'custom_data' => 'array',
        'meta_response' => 'array',
        'sent_at' => 'datetime',
        'event_time' => 'datetime',
        'value' => 'decimal:2',
    ];
    
     public function pipelineStage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class);
    }

    /**
     * Standard Meta event names we support
     */
    public static function getStandardEvents(): array
    {
        return [
            'Lead' => [
                'description' => 'Lead captured (form/ad/popup)',
                'crm_trigger' => 'lead_created',
                'icon' => 'download',
            ],
            'Contact' => [
                'description' => 'Lead contacted (call/WhatsApp)',
                'crm_trigger' => 'lead_contacted',
                'icon' => 'phone',
            ],
            'ViewContent' => [
                'description' => 'Lead viewed a property/product',
                'crm_trigger' => 'lead_interested',
                'icon' => '',
            ],
            'Schedule' => [
                'description' => 'Meeting/demo scheduled',
                'crm_trigger' => 'demo_scheduled',
                'icon' => 'calendar',
            ],
            'SubmitApplication' => [
                'description' => 'Proposal/quote submitted',
                'crm_trigger' => 'proposal_sent',
                'icon' => 'file-text',
            ],
            'Purchase' => [
                'description' => 'Deal closed / Won',
                'crm_trigger' => 'lead_won',
                'icon' => 'sparkles',
            ],
            'StartTrial' => [
                'description' => 'Trial started',
                'crm_trigger' => 'trial_started',
                'icon' => 'rocket',
            ],
            'CompleteRegistration' => [
                'description' => 'Customer fully onboarded',
                'crm_trigger' => 'registration_complete',
                'icon' => 'check-circle',
            ],
            'InitiateCheckout' => [
                'description' => 'Checkout started',
                'crm_trigger' => 'checkout_initiated',
                'icon' => 'shopping-cart',
            ],
        ];
    }

    public static function generateEventId(
        string $eventName,
        int $leadId,
        ?string $suffix = null
    ): string {
        return 'lf_' . strtolower($eventName) . '_' . $leadId . '_' . ($suffix ?? Str::random(8));
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'sent' => '<span class="badge badge-green text-xs">Sent</span>',
            'failed' => '<span class="badge badge-red text-xs">Failed</span>',
            'pending' => '<span class="badge badge-blue text-xs">Pending</span>',
            'skipped' => '<span class="badge badge-gray text-xs">Skipped</span>',
            default => '<span class="badge badge-gray text-xs">' . ucfirst($this->status) . '</span>',
        };
    }
}