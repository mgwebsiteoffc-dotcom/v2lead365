<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SupportTicket extends Model
{
    protected $fillable = [
        'organization_id',
        'user_id',
        'assigned_admin_id',
        'subject',
        'description',
        'ticket_number',
        'status',
        'priority',
        'category',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (SupportTicket $ticket) {
            if (empty($ticket->ticket_number)) {
                $ticket->ticket_number = 'TKT-' . strtoupper(Str::random(8));
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'assigned_admin_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(SupportTicketReply::class)->latest();
    }

    /**
     * Replies visible to the customer (internal staff notes excluded).
     */
    public function publicReplies(): HasMany
    {
        return $this->hasMany(SupportTicketReply::class)->where('is_internal_note', false)->latest();
    }

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }

    public function isClosed(): bool
    {
        return in_array($this->status, ['resolved', 'closed'], true);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'open' => 'badge-blue',
            'in_progress' => 'badge-purple',
            'waiting' => 'badge-orange',
            'resolved' => 'badge-green',
            'closed' => 'badge-gray',
            default => 'badge-gray',
        };
    }

    public function getPriorityBadgeAttribute(): string
    {
        return match ($this->priority) {
            'urgent' => 'badge-red',
            'high' => 'badge-orange',
            'medium' => 'badge-blue',
            'low' => 'badge-gray',
            default => 'badge-gray',
        };
    }
}