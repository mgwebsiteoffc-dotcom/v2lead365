<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EscalationEvent extends Model
{
    protected $table = 'escalation_events';

    protected $fillable = [
        'lead_id', 'user_id', 'rep_user_id', 'level', 'status', 'simulated',
        'rep_notified_at', 'manager_notified_at', 'owner_notified_at', 'resolved_at', 'resolved_by',
    ];

    protected $casts = [
        'level' => 'integer', 'simulated' => 'boolean',
        'rep_notified_at' => 'datetime', 'manager_notified_at' => 'datetime',
        'owner_notified_at' => 'datetime', 'resolved_at' => 'datetime',
    ];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function rep()
    {
        return $this->belongsTo(User::class, 'rep_user_id');
    }
}
