<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappFlow extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'whatsapp_account_id',
        'name',
        'flow_id_meta',
        'flow_token',
        'screens',
        'builder_data',
        'is_editable_in_builder',
        'builder_warning',
        'last_synced_from_meta_at',
        'status',
    ];

    protected $casts = [
        'screens' => 'array',
        'builder_data' => 'array',
        'is_editable_in_builder' => 'boolean',
        'last_synced_from_meta_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function whatsappAccount()
    {
        return $this->belongsTo(WhatsappAccount::class);
    }

    public function responses()
    {
        return $this->hasMany(WhatsappFlowResponse::class);
    }
}