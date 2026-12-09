<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One message sent to a segment of leads (email, WhatsApp links, WhatsApp API or SMS). */
class BulkCampaign extends Model
{
    protected $table = 'bulk_campaigns';

    protected $fillable = [
        'organization_id', 'created_by', 'name', 'channel', 'whatsapp_mode', 'audience', 'subject', 'body', 'template_name',
        'template_language', 'personalise', 'status', 'total_count', 'sent_count', 'failed_count', 'started_at', 'completed_at', 'error',
    ];

    protected $casts = ['personalise' => 'boolean', 'started_at' => 'datetime', 'completed_at' => 'datetime'];

    public const CHANNELS = ['email' => 'Email', 'whatsapp' => 'WhatsApp', 'sms' => 'SMS'];

    public const WHATSAPP_MODES = ['links' => 'I will send from my WhatsApp (links)', 'api' => 'Send automatically from my WhatsApp Business number'];

    public const AUDIENCES = ['all' => 'All leads', 'open' => 'Open leads (not won or lost)', 'won' => 'Won customers', 'mine' => 'Leads assigned to me'];

    public const STATUSES = ['draft' => 'Draft', 'queued' => 'Queued', 'sending' => 'Sending', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'failed' => 'Failed'];

    public function recipients(): HasMany
    {
        return $this->hasMany(BulkCampaignRecipient::class, 'campaign_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isFinished(): bool
    {
        return in_array($this->status, ['completed', 'cancelled', 'failed'], true);
    }

    public function progressPercent(): int
    {
        $total = max(1, (int) $this->total_count);

        return (int) min(100, round((($this->sent_count + $this->failed_count) / $total) * 100));
    }

    /** Refresh the counters and close the campaign when nothing is left to send. */
    public function refreshCounts(): void
    {
        $this->sent_count = (int) $this->recipients()->where('status', 'sent')->count();
        $this->failed_count = (int) $this->recipients()->where('status', 'failed')->count();
        $this->total_count = (int) $this->recipients()->count();

        $pending = (int) $this->recipients()->where('status', 'pending')->count();

        if ($pending === 0 && in_array($this->status, ['sending', 'queued'], true)) {
            $this->status = $this->sent_count > 0 ? 'completed' : 'failed';
            $this->completed_at = now();
        }

        $this->save();
    }

    /** The message for one lead, with {name} replaced. */
    public function messageFor(?string $name): string
    {
        $body = (string) $this->body;

        return $this->personalise ? str_replace('{name}', $name ?? 'there', $body) : $body;
    }

    public function subjectFor(?string $name): string
    {
        $subject = (string) ($this->subject ?: 'Message from ' . (auth()->user()?->organization?->name ?? 'us'));

        return $this->personalise ? str_replace('{name}', $name ?? 'there', $subject) : $subject;
    }
}
