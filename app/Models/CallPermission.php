<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CallPermission extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'whatsapp_account_id', 'contact_id', 'status',
        'requested_at', 'granted_at', 'expires_at',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'granted_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function whatsappAccount()
    {
        return $this->belongsTo(WhatsappAccount::class);
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'granted' && $this->expires_at && $this->expires_at->isFuture();
    }
}
