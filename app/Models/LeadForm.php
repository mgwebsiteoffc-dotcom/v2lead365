<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class LeadForm extends Model
{
    use SoftDeletes;

    protected $table = 'lead_forms';

    protected $fillable = [
        'organization_id',
        'name',
        'slug',
        'title',
        'description',
        'fields',
        'settings',
        'submit_button_text',
        'thank_you_message',
        'redirect_url',
        'background_color',
        'button_color',
        'text_color',
        'is_active',
        'submissions_count',
    ];

    protected $casts = [
        'fields' => 'array',
        'settings' => 'array',
        'is_active' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (LeadForm $form) {
            if (empty($form->slug)) {
                $form->slug = Str::slug($form->name) . '-' . Str::random(8);
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'form_id');
    }

    public function getShareUrlAttribute(): string
    {
        return route('public.forms.show', $this->slug);
    }

    public function getEmbedCodeAttribute(): string
    {
        return '<iframe src="' . $this->share_url . '" width="100%" height="600" frameborder="0"></iframe>';
    }
}