<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsappClickLink extends Model
{
    protected $fillable = [
        'organization_id',
        'created_by',
        'name',
        'slug',
        'phone_number',
        'message',
        'campaign_name',
        'tags',
        'clicks_count',
        'is_active',
    ];

    protected $casts = [
        'tags' => 'array',
        'clicks_count' => 'integer',
        'is_active' => 'boolean',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(WhatsappClick::class, 'whatsapp_click_link_id');
    }
}
