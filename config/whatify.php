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
        'api_version' => env('WHATSAPP_API_VERSION', 'v27.0'),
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

    // Message prices used when a plan does not set its own rate (per message, in wallet currency).
    'message_cost' => [
        'marketing' => env('MESSAGE_COST_MARKETING', 0),
        'utility' => env('MESSAGE_COST_UTILITY', 0),
        'authentication' => env('MESSAGE_COST_AUTHENTICATION', 0),
        'service' => env('MESSAGE_COST_SERVICE', 0),
    ],

    // AI (Gemini / OpenRouter): AI Agents, knowledge retrieval and the Hot leads "Draft with AI" reply.
    // Keys are optional at platform level — an AI Agent can bring its own key.
    'gemini' => [
        'api_url' => env('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'api_key' => env('GEMINI_API_KEY'),
        // gemini-2.0-flash was retired by Google (Dec 2026): the API now answers
        // "models/gemini-2.0-flash is no longer available" — use gemini-3.8-flash.
        'embedding_model' => env('GEMINI_EMBEDDING_MODEL', 'gemini-embedding-001'),
        'generation_model' => env('GEMINI_GENERATION_MODEL', 'gemini-3.8-flash'),
        'image_model' => env('GEMINI_IMAGE_MODEL', 'imagen-3.0-generate-002'),
        'image_cost' => env('GEMINI_IMAGE_COST', 0.04),
        'cost_per_1k_input_tokens' => env('GEMINI_COST_PER_1K_INPUT_TOKENS', 0),
        'cost_per_1k_output_tokens' => env('GEMINI_COST_PER_1K_OUTPUT_TOKENS', 0),
        'cost_per_1k_embedding_tokens' => env('GEMINI_COST_PER_1K_EMBEDDING_TOKENS', 0),
        'markup_percentage' => env('GEMINI_MARKUP_PERCENTAGE', 50),
        'min_relevance_score' => env('GEMINI_MIN_RELEVANCE_SCORE', 0.55),
        'retrieval_top_k' => env('GEMINI_RETRIEVAL_TOP_K', 5),
    ],

    'openrouter' => [
        'api_url' => env('OPENROUTER_API_URL', 'https://openrouter.ai/api/v1'),
        'api_key' => env('OPENROUTER_API_KEY'),
        'default_model' => env('OPENROUTER_DEFAULT_MODEL', 'openai/gpt-4o-mini'),
    ],

    // OpenAI (ChatGPT) — chat completions + Whisper transcription. Managed by the
    // super admin (Platform Settings → AI providers) or via the environment.
    'openai' => [
        'api_url' => env('OPENAI_API_URL', 'https://api.openai.com/v1'),
        'api_key' => env('OPENAI_API_KEY'),
        'chat_model' => env('OPENAI_CHAT_MODEL', 'gpt-4o-mini'),
        'transcription_model' => env('OPENAI_TRANSCRIPTION_MODEL', 'whisper-1'),
        'embedding_model' => env('OPENAI_EMBEDDING_MODEL', 'text-embedding-3-small'),
    ],

    // Which platform provider is used when an organisation has no AI key of its own.
    // chat: gemini | openrouter | openai  — falls through to the first one that has a key.
    // transcription: auto | gemini | openai
    'ai' => [
        'chat_provider' => env('AI_CHAT_PROVIDER', 'gemini'),
        'transcription_provider' => env('AI_TRANSCRIPTION_PROVIDER', 'auto'),
        'support_url' => env('AI_SUPPORT_URL', null),
        // AI wallet: below this balance agents are paused and the business is asked to top up.
        'low_balance_alert' => env('AI_LOW_BALANCE_ALERT', 10),
        'min_recharge' => env('AI_MIN_RECHARGE', 10),
        'max_recharge' => env('AI_MAX_RECHARGE', 200000),
        'presets' => [200, 500, 1000, 2000],
    ],

    // Flat platform fee per AI reply when the customer uses their own API key.
    'ai_byok_flat_fee_per_reply' => env('AI_BYOK_FLAT_FEE_PER_REPLY', 0.20),

    // Platform webhooks (outgoing webhooks + delayed inbound delivery)
    'webhooks' => [
        'timeout_seconds' => env('WEBHOOK_TIMEOUT_SECONDS', 15),
        'delivery_delay_seconds' => env('WEBHOOK_DELIVERY_DELAY_SECONDS', 30),
    ],
];
