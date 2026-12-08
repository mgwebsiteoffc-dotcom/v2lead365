<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Greeting extends Model
{
    protected $fillable = ['organization_id', 'created_by', 'title', 'occasion', 'message', 'audience', 'scheduled_at', 'status', 'sent_at'];

    protected $casts = ['scheduled_at' => 'datetime', 'sent_at' => 'datetime'];

    public const OCCASIONS = ['birthday' => 'Birthday', 'anniversary' => 'Customer anniversary', 'festival' => 'Festival', 'custom' => 'Custom'];

    public const AUDIENCES = ['all_leads' => 'All leads', 'won_leads' => 'Won customers', 'pipeline_leads' => 'Open leads'];
}
