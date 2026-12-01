<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IdentityProvider extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'provider', 'provider_user_id', 'provider_domain',
        'access_token', 'refresh_token', 'metadata',
    ];

    protected $hidden = ['access_token', 'refresh_token'];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
