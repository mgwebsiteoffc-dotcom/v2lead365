<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BulkCampaignRecipient extends Model
{
    protected $table = 'bulk_campaign_recipients';

    protected $fillable = ['organization_id', 'campaign_id', 'lead_id', 'name', 'contact', 'status', 'error', 'sent_at'];

    protected $casts = ['sent_at' => 'datetime'];

    public const STATUSES = ['pending' => 'Pending', 'sent' => 'Sent', 'failed' => 'Failed', 'skipped' => 'Skipped'];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(BulkCampaign::class, 'campaign_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
