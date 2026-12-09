<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One entry in a service job's timeline: a status change, a note, or both. */
class ServiceUpdate extends Model
{
    protected $table = 'service_updates';

    protected $fillable = ['organization_id', 'service_job_id', 'user_id', 'status_from', 'status_to', 'note'];

    protected $casts = ['created_at' => 'datetime'];

    public function job(): BelongsTo
    {
        return $this->belongsTo(ServiceJob::class, 'service_job_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
