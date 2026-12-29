<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RepAvailability extends Model
{
    protected $table = 'rep_availability';

    protected $fillable = ['user_id', 'status', 'until', 'note'];

    protected $casts = ['until' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function for(User $user): self
    {
        return static::firstOrCreate(['user_id' => $user->id], ['status' => 'available']);
    }
}
