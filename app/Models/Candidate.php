<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Candidate extends Model
{
    protected $fillable = ['organization_id', 'job_posting_id', 'name', 'email', 'phone', 'stage', 'expected_salary', 'notes'];

    public const STAGES = ['applied' => 'Applied', 'screening' => 'Screening', 'interview' => 'Interview', 'offer' => 'Offer', 'hired' => 'Hired', 'rejected' => 'Rejected'];

    public function job()
    {
        return $this->belongsTo(JobPosting::class, 'job_posting_id');
    }
}
