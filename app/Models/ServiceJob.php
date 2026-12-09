<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceJob extends Model
{
    protected $table = 'service_jobs';

    protected $fillable = [
        'organization_id', 'lead_id', 'created_by', 'assigned_to', 'number', 'title', 'customer_name', 'customer_phone', 'address',
        'type', 'priority', 'status', 'description', 'scheduled_at', 'completed_at', 'amount',
    ];

    protected $casts = ['scheduled_at' => 'datetime', 'completed_at' => 'datetime', 'amount' => 'decimal:2'];

    public const STATUSES = ['requested' => 'Requested', 'scheduled' => 'Scheduled', 'in_progress' => 'In progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];

    public const TYPES = ['repair' => 'Repair', 'installation' => 'Installation', 'amc' => 'AMC visit', 'visit' => 'Site visit', 'other' => 'Other'];

    public const PRIORITIES = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'];

    /** Statuses that mean the job is still open. */
    public const OPEN = ['requested', 'scheduled', 'in_progress'];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ServiceUpdate::class)->oldest('id');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    /** Next status a technician would normally move the job to (null when closed). */
    public function nextStatus(): ?string
    {
        return match ($this->status) {
            'requested' => 'scheduled',
            'scheduled' => 'in_progress',
            'in_progress' => 'completed',
            default => null,
        };
    }

    public function nextStatusLabel(): ?string
    {
        return match ($this->nextStatus()) {
            'scheduled' => 'Mark scheduled',
            'in_progress' => 'Start job',
            'completed' => 'Complete job',
            default => null,
        };
    }
}
