<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FollowupSequenceEnrollment extends Model
{
    protected $table = 'followup_sequence_enrollments';

    protected $fillable = [
        'followup_sequence_id', 'lead_id', 'status', 'enrolled_at', 'next_step_at', 'next_step_position',
        'steps_sent', 'last_step_at', 'stopped_reason', 'meta',
    ];

    protected $casts = ['enrolled_at' => 'datetime', 'next_step_at' => 'datetime', 'last_step_at' => 'datetime', 'meta' => 'array'];

    public function sequence()
    {
        return $this->belongsTo(FollowupSequence::class, 'followup_sequence_id');
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }
}
