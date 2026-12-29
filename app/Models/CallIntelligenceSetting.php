<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Per-workspace Call Intelligence switches: auto-process, language, keywords. */
class CallIntelligenceSetting extends Model
{
    public const DEFAULTS = [
        'auto_process' => true,
        'language' => 'auto',
        'create_follow_ups' => true,
        'keywords' => null,
    ];

    protected $fillable = ['organization_id', 'auto_process', 'language', 'create_follow_ups', 'keywords'];

    protected $casts = ['auto_process' => 'boolean', 'create_follow_ups' => 'boolean', 'keywords' => 'array'];

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }
}
