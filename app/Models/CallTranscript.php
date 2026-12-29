<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One analysed call recording: transcript + AI summary (commitments, objections, next action). */
class CallTranscript extends Model
{
    protected $fillable = [
        'call_log_id', 'organization_id', 'lead_id', 'status', 'transcript', 'language', 'model', 'summary',
        'sentiment', 'score', 'prompt_tokens', 'completion_tokens', 'cost', 'attempts', 'error', 'processed_at',
    ];

    protected $casts = [
        'summary' => 'array',
        'score' => 'integer',
        'cost' => 'decimal:4',
        'processed_at' => 'datetime',
    ];

    public function callLog()
    {
        return $this->belongsTo(CallLog::class);
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function scoreLabel(): string
    {
        return match (true) {
            $this->score === null => '—',
            $this->score >= 70 => 'Hot',
            $this->score >= 40 => 'Warm',
            default => 'Cold',
        };
    }
}
