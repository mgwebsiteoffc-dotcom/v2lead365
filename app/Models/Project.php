<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $fillable = ['organization_id', 'created_by', 'name', 'client_name', 'description', 'status', 'start_date', 'end_date'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];

    public function tasks()
    {
        return $this->hasMany(Task::class)->orderBy('due_date');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function progressPercent(): int
    {
        $total = (int) $this->tasks()->count();

        return $total > 0 ? (int) round($this->tasks()->where('status', 'done')->count() / $total * 100) : 0;
    }
}
