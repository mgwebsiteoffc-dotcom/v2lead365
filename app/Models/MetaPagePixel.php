<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Optional Conversions API override for one connected Facebook Page.
 * Any field left empty falls back to the organization-wide MetaPixelSetting.
 */
class MetaPagePixel extends Model
{
    protected $fillable = [
        'organization_id',
        'meta_integration_id',
        'pixel_id',
        'dataset_id',
        'access_token',
        'test_event_code',
    ];

    protected $hidden = ['access_token'];

    public function metaIntegration(): BelongsTo
    {
        return $this->belongsTo(MetaIntegration::class);
    }
}
