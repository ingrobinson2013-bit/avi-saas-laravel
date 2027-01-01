<?php

return [
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY') ?: env('GOOGLE_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.8-flash'),
    ],
    'whatsapp' => [
        'token' => env('WHATSAPP_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN', 'avi_whatsapp_verify_token_2026'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
        'central_number' => env('WHATSAPP_CENTRAL_NUMBER', '573000000000'),
    ],
    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'default_chat_id' => env('TELEGRAM_CHAT_ID'),
    ],
    'ai_service' => [
        'url' => env('FASTAPI_AI_URL', env('AI_SERVICE_URL')),
        'timeout' => (float) env('AI_SERVICE_TIMEOUT', 4.0),
    ],
    'meta' => [
        'pixel_id' => env('META_PIXEL_ID', '1655560125395952'),
        'capi_token' => env('META_CAPI_ACCESS_TOKEN'),
        'test_event_code' => env('META_TEST_EVENT_CODE'),
    ],
    'google_search' => [
        'api_key' => env('GOOGLE_SEARCH_API_KEY'),
        'engine_id' => env('GOOGLE_SEARCH_ENGINE_ID', 'd423366d7396c45e5'),
    ],
    'n8n' => [
        'enrollment_webhook_url' => env('N8N_ENROLLMENT_WEBHOOK_URL'),
        'biolab_webhook_url' => env('N8N_BIOLAB_WEBHOOK_URL', 'https://n8n.avipetapp.com/webhook/biolab-evento'),
        'biolab_webhook_secret' => env('N8N_BIOLAB_WEBHOOK_SECRET', 'biolab-salvaorden-2026'),
        'dropi_sync_webhook_url' => env('N8N_DROPI_SYNC_WEBHOOK_URL', 'https://n8n.avipetapp.com/webhook/dropi-sync-orders'),
    ],
    'analytics' => [
        'google_tag_id' => env('GOOGLE_TAG_ID') ?: env('GOOGLE_ANALYTICS_ID', 'G-YRPKPVXZ2T'),
        'gtm_id' => env('GOOGLE_TAG_MANAGER_ID'),
        'cloudflare_token' => env('CLOUDFLARE_ANALYTICS_TOKEN'),
    ],
];
