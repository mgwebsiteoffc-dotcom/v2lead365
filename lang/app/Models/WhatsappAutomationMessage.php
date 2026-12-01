<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappAutomationMessage extends Model
{
    protected $fillable = [
        'organization_id',
        'automation_id',
        'automation_log_id',
        'lead_id',
        'platform_template_id',
        'template_name',
        'phone',
        'variables',
        'whatify_message_id',
        'whatify_response',
        'status',
        'price',
        'wallet_transaction_id',
        'error_message',
        'sent_at',
        'delivered_at',
        'failed_at',
    ];

    protected $casts = [
        'variables' => 'array',
        'whatify_response' => 'array',
        'price' => 'decimal:2',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function automation(): BelongsTo
    {
        return $this->belongsTo(Automation::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(WhatsappPlatformTemplate::class, 'platform_template_id');
    }

    public function walletTransaction(): BelongsTo
    {
        return $this->belongsTo(WalletTransaction::class);
    }
}
