<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoPage extends Model
{
    protected $fillable = [
        'slug', 'page_type', 'title', 'h1_title', 'body',
        'meta_title', 'meta_description', 'meta_keywords',
        'og_title', 'og_description', 'og_image', 'canonical_url',
        'schema_markup', 'faq_schema', 'page_data', 'is_active',
        'noindex', 'views_count',
    ];

    protected $casts = [
        'schema_markup' => 'array',
        'faq_schema' => 'array',
        'page_data' => 'array',
        'is_active' => 'boolean',
        'noindex' => 'boolean',
    ];
}