<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentRule extends Model
{
    protected $table = 'assignment_rules';

    protected $fillable = ['user_id', 'type', 'match_value', 'rep_user_id', 'priority', 'enabled'];

    protected $casts = ['enabled' => 'boolean', 'priority' => 'integer'];

    public function rep()
    {
        return $this->belongsTo(User::class, 'rep_user_id');
    }
}
