<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A multi-day WhatsApp follow-up sequence ("New Lead — No Reply", no-show recovery…). */
class FollowupSequence extends Model
{
    protected $fillable = [
        'organization_id', 'slug', 'name', 'description', 'trigger', 'is_active', 'stop_on_reply',
        'working_start', 'working_end', 'jitter_minutes', 'target',
        'enrolled_count', 'replied_count', 'stopped_count', 'last_enrolled_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'stop_on_reply' => 'boolean',
        'target' => 'array',
        'last_enrolled_at' => 'datetime',
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function steps()
    {
        return $this->hasMany(FollowupSequenceStep::class)->orderBy('position');
    }

    public function enrollments()
    {
        return $this->hasMany(FollowupSequenceEnrollment::class);
    }
}
