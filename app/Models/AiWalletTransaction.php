<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One movement on an organisation's AI wallet (recharge, usage debit, refund, adjustment). */
class AiWalletTransaction extends Model
{
    public const FEATURES = [
        'hot_lead_draft' => 'Hot-lead AI draft',
        'ai_reply' => 'AI auto-reply',
        'ai_qualification' => 'AI qualification',
        'call_intelligence' => 'Call Intelligence',
        'knowledge_indexing' => 'Knowledge-base indexing',
        'ai_creative' => 'AI creative (ads)',
        'ai_test' => 'AI agent test',
        'byok_fee' => 'Own-key flat fee',
        'recharge' => 'Recharge',
        'adjustment' => 'Manual adjustment',
    ];

    protected $table = 'ai_wallet_transactions';

    protected $fillable = [
        'organization_id', 'user_id', 'type', 'status', 'amount', 'balance_after', 'feature', 'provider', 'model',
        'prompt_tokens', 'completion_tokens', 'reference_type', 'reference_id', 'payment_id', 'description', 'meta', 'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'prompt_tokens' => 'integer',
        'completion_tokens' => 'integer',
        'meta' => 'array',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function featureLabel(): string
    {
        return self::FEATURES[$this->feature] ?? ($this->feature ? ucwords(str_replace('_', ' ', $this->feature)) : '—');
    }

    public function isCredit(): bool
    {
        return in_array($this->type, ['recharge', 'refund', 'bonus'], true) || ($this->type === 'adjustment' && (float) $this->amount >= 0);
    }
}
