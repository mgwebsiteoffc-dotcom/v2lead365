<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class JobPosting extends Model
{
    protected $fillable = [
        'organization_id', 'title', 'department', 'location', 'employment_type', 'salary_min', 'salary_max',
        'openings', 'description', 'status', 'public_uuid',
    ];

    protected $casts = ['public_uuid' => 'string'];

    protected static function booted(): void
    {
        static::creating(function (self $job) {
            $job->public_uuid ??= (string) Str::uuid();
        });
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    /** Public apply page for this role (works for candidates without a Lead365 login). */
    public function applyUrl(): string
    {
        return $this->public_uuid ? route('hiring.apply', $this->public_uuid) : '';
    }

    public function salaryText(): string
    {
        if (!$this->salary_min && !$this->salary_max) {
            return '';
        }

        $low = $this->salary_min ? number_format((int) $this->salary_min) : '0';
        $high = $this->salary_max ? number_format((int) $this->salary_max) : '';

        return '₹' . $low . ($high !== '' ? ' – ₹' . $high : '+') . ' per month';
    }
}
