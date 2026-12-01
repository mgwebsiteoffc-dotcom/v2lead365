<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopifyComplianceLog extends Model
{
    protected $fillable = [
        'topic',
        'shop_domain',
        'shopify_customer_id',
        'integration_id',
        'payload',
        'response_data',
        'status',
        'notes',
        'processed_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'response_data' => 'array',
        'processed_at' => 'datetime',
    ];
}