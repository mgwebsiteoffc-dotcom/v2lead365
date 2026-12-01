<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Call extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'whatsapp_account_id', 'contact_id', 'conversation_id',
        'initiated_by', 'direction', 'status', 'meta_call_id', 'end_reason',
        'started_at', 'connected_at', 'ended_at', 'duration_seconds', 'cost',
        'recording_path', 'recording_status',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'connected_at' => 'datetime',
        'ended_at' => 'datetime',
        'duration_seconds' => 'integer',
        'cost' => 'float',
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

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function initiator()
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['ringing', 'connected'], true);
    }

    public function getRecordingUrlAttribute(): ?string
    {
        return $this->recording_path ? asset('storage/' . $this->recording_path) : null;
    }
}
