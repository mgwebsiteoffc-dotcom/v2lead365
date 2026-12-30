<?php

namespace App\Models;

use App\Services\LeadScoringService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'pipeline_stage_id',
        'assigned_to',
        'created_by',
        'name',
        'phone',
        'email',
        'city',
        'state',
        'source',
        'referred_by_lead_id',
        'source_campaign',
        'source_adset',
        'source_ad',
        'source_form_name',
        'source_page_id',
        'priority',
        'deal_value',
        'currency',
        'meta_lead_id',
        'google_lead_id',
        'gclid',
        'form_id',
        'widget_id',
        'custom_fields',
        'meta_data',
        'notes',
        'lost_reason',
        'tags',
        'last_contacted_at',
        'next_follow_up_at',
        'is_archived',
           'meta_events_sent',
        'fbclid',
        'fbc',
        'fbp',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'landing_page_url',
        'user_agent',
        'ip_address',
        'lead_score',
        'score_reasons',
        'scored_at', 'is_junk', 'junk_reason', 'duplicate_of_lead_id', 'nurture_only'];

    protected $casts = [
        'custom_fields' => 'array',
        'meta_data' => 'array',
        'tags' => 'array',
        'score_reasons' => 'array',
        'scored_at' => 'datetime',
        'last_contacted_at' => 'datetime',
        'next_follow_up_at' => 'datetime',
        'is_archived' => 'boolean',
        'deal_value' => 'decimal:2',
        'meta_events_sent' => 'array',
        'is_junk' => 'boolean',
        'nurture_only' => 'boolean',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** Intent signals logged for this lead (clicks, downloads, replies…). */
    public function signals()
    {
        return $this->hasMany(\App\Models\LeadSignal::class);
    }

    public function bookings()
    {
        return $this->hasMany(\App\Models\Booking::class);
    }

    /** Referral links this (won) lead hands out. */
    public function referrals()
    {
        return $this->hasMany(\App\Models\Referral::class);
    }

    /** The customer whose referral link brought this lead in. */
    public function referredBy()
    {
        return $this->belongsTo(self::class, 'referred_by_lead_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class, 'pipeline_stage_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)->latest();
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class)->latest('scheduled_at');
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(LeadForm::class, 'form_id');
    }

    /** Records elsewhere in the app that point at this lead ("Connected records" on the lead page). */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->latest('id');
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class)->latest('starts_at');
    }

    public function callLogs(): HasMany
    {
        return $this->hasMany(CallLog::class)->latest('id');
    }

    public function callTranscripts(): HasMany
    {
        return $this->hasMany(CallTranscript::class)->latest('id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class)->latest('id');
    }

    public function salesDocuments(): HasMany
    {
        return $this->hasMany(SalesDocument::class)->latest('id');
    }

    public function serviceJobs(): HasMany
    {
        return $this->hasMany(ServiceJob::class)->latest('id');
    }

    public function automationLogs(): HasMany
    {
        return $this->hasMany(AutomationLog::class)->latest('id');
    }

    public function bulkCampaignRecipients(): HasMany
    {
        return $this->hasMany(BulkCampaignRecipient::class)->latest('id');
    }

    public function metaConversionEvents(): HasMany
    {
        return $this->hasMany(MetaConversionEvent::class)->latest('id');
    }

    public function googleConversionEvents(): HasMany
    {
        return $this->hasMany(GoogleConversionEvent::class)->latest('id');
    }

    public function escalationEvents(): HasMany
    {
        return $this->hasMany(EscalationEvent::class)->latest('id');
    }

    public function widget(): BelongsTo
    {
        return $this->belongsTo(Widget::class, 'widget_id');
    }

    public function getSourceLabelAttribute(): string
    {
        return match($this->source) {
            'meta_ad' => 'Meta Ad',
            'google_ad' => 'Google Ad',
            'referral' => 'Referral',
            'whatsapp' => 'WhatsApp Enquiry',
            'magicbricks' => 'MagicBricks',
            'justdial' => 'JustDial',
            'facebook_ad' => 'Facebook Ad',
            'instagram_ad' => 'Instagram Ad',
            'entry_popup' => 'Entry Popup',
            'exit_popup' => 'Exit Popup',
            'floating_widget' => 'Floating Widget',
            'lead_form' => 'Lead Form',
            'manual' => 'Manual Entry',
            'import' => 'Imported',
            'api' => 'API',
            default => 'Other',
        };
    }

    public function getSourceIconAttribute(): string
    {
        return match($this->source) {
            'meta_ad', 'facebook_ad', 'instagram_ad' => 'facebook',
            'google_ad' => 'search',
            'whatsapp' => 'message-circle',
            'referral' => 'user-plus',
            'magicbricks' => 'building',
            'justdial' => 'book-open',
            'entry_popup', 'exit_popup', 'floating_widget' => '',
            'lead_form' => 'file-text',
            'manual' => 'edit',
            'import' => 'download',
            default => 'circle',
        };
    }

    public function getPriorityColorAttribute(): string
    {
        return match($this->priority) {
            'hot' => 'red',
            'warm' => 'orange',
            'cold' => 'blue',
            default => 'gray',
        };
    }

    public function getFormattedDealValueAttribute(): string
    {
        if (!$this->deal_value) return '—';
        return '₹' . number_format($this->deal_value, 0);
    }

    public function pendingFollowUp(): ?FollowUp
    {
        return $this->followUps()->where('status', 'pending')->first();
    }

    /** Hot / Warm / Cold bucket for the stored score (see LeadScoringService). */
    public function scoreLabel(): string
    {
        return (int) ($this->lead_score ?? 0) >= LeadScoringService::HOT ? 'hot'
            : ((int) ($this->lead_score ?? 0) >= LeadScoringService::WARM ? 'warm' : 'cold');
    }

    /** The WhatsApp conversation this lead was captured from, if any. */
    public function linkedConversation(): ?Conversation
    {
        $conversationId = $this->meta_data['whatsapp']['conversation_id'] ?? null;

        return $conversationId ? Conversation::find($conversationId) : null;
    }

    /**
     * Check if a Meta event has already been sent for this lead
     */
    public function hasMetaEventSent(string $eventName): bool
    {
        $sentEvents = $this->meta_events_sent ?? [];
        return in_array($eventName, $sentEvents);
    }

    /**
     * Record that a Meta event has been sent
     */
    public function recordMetaEventSent(string $eventName): void
    {
        $sentEvents = $this->meta_events_sent ?? [];
        if (!in_array($eventName, $sentEvents)) {
            $sentEvents[] = $eventName;
            $this->update(['meta_events_sent' => $sentEvents]);
        }
    }

    /**
     * Get all click IDs and browser data for CAPI
     */
    public function getMetaTrackingData(): array
    {
        $userData = \App\Services\MetaPayloadBuilder::userData($this);
        $keys = ['fbc', 'fbp', 'client_ip_address', 'client_user_agent'];

        return array_intersect_key($userData, array_flip($keys));
    }

    /**
     * Get UTM parameters
     */
    public function getUtmData(): array
    {
        return array_filter([
            'utm_source' => $this->utm_source,
            'utm_medium' => $this->utm_medium,
            'utm_campaign' => $this->utm_campaign,
            'utm_content' => $this->utm_content,
            'utm_term' => $this->utm_term,
        ]);
}
}