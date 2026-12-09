<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Candidate extends Model
{
    protected $fillable = [
        'organization_id', 'job_posting_id', 'name', 'email', 'phone', 'stage', 'expected_salary',
        'notes', 'source', 'interview_at', 'interview_notes', 'rating',
    ];

    protected $casts = ['interview_at' => 'datetime'];

    public const STAGES = ['applied' => 'Applied', 'screening' => 'Screening', 'interview' => 'Interview', 'offer' => 'Offer', 'hired' => 'Hired', 'rejected' => 'Rejected'];

    public function job(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class, 'job_posting_id');
    }
}
