<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class JobPosting extends Model
{
    protected $fillable = ['organization_id', 'title', 'department', 'location', 'employment_type', 'description', 'status'];

    public function candidates()
    {
        return $this->hasMany(Candidate::class);
    }
}
