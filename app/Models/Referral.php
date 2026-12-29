<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** A won customer's personal referral link (lead365.in/r/{code}). */
class Referral extends Model
{
    use HasFactory;

    protected $fillable = ['organization_id', 'lead_id', 'code', 'link', 'clicks', 'leads_count', 'reward_amount'];

    protected $casts = ['reward_amount' => 'decimal:2'];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }
}
