<?php

/*
|--------------------------------------------------------------------------
| WhatsApp platform settings (legacy "whatify" config key)
|--------------------------------------------------------------------------
| The key name is historical — nothing here talks to the Whatify BSP. These
| are the Meta WhatsApp Cloud API settings used by the inbox, the webhook
| controller, Meta Embedded Signup and the platform webhooks. The Super Admin
| → WhatsApp settings screen writes the WHATSAPP_* variables; the META_*
| variables of the Meta app are used as fallbacks so one app serves all.
*/

return [

    'whatsapp' => [
        'api_url' => env('WHATSAPP_API_URL', 'https://graph.facebook.com'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
        'app_id' => env('WHATSAPP_APP_ID') ?: env('META_APP_ID'),
        'app_secret' => env('WHATSAPP_APP_SECRET') ?: env('META_APP_SECRET'),
        // Embedded Signup configuration id (App Dashboard → WhatsApp → Configuration)
        'config_id' => env('WHATSAPP_CONFIG_ID') ?: env('META_EMBEDDED_CONFIG_ID'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN') ?: env('META_VERIFY_TOKEN'),
        'setup_video_url' => env('WHATSAPP_SETUP_VIDEO_URL'),
        'flow_json_version' => env('WHATSAPP_FLOW_JSON_VERSION', '3.0'),
        'calling' => [
            'cost_per_minute' => env('WHATSAPP_CALLING_COST_PER_MINUTE', 0),
            'markup_percentage' => env('WHATSAPP_CALLING_MARKUP_PERCENTAGE', 50),
            'permission_valid_hours' => env('WHATSAPP_CALLING_PERMISSION_VALID_HOURS', 24),
        ],
    ],

    // Platform webhooks (outgoing webhooks + delayed inbound delivery)
    'webhooks' => [
        'timeout_seconds' => env('WEBHOOK_TIMEOUT_SECONDS', 15),
        'delivery_delay_seconds' => env('WEBHOOK_DELIVERY_DELAY_SECONDS', 30),
    ],
];
