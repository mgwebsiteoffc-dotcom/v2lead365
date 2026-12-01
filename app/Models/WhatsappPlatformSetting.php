<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WhatsappPlatformSetting extends Model
{
    protected $table = 'whatsapp_platform_settings';

    protected $fillable = [
        'price_per_message',
        'is_active',
        'webhook_secret',
    ];

    protected $casts = [
        'price_per_message' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * There's only ever one row — fetch or create it on first use.
     */
    public static function current(): self
    {
        $setting = static::query()->first();

        if (!$setting) {
            $setting = static::create([
                'price_per_message' => 0,
                'is_active' => true,
                'webhook_secret' => Str::random(40),
            ]);
        }

        if (empty($setting->webhook_secret)) {
            $setting->update(['webhook_secret' => Str::random(40)]);
        }

        return $setting;
    }
}
