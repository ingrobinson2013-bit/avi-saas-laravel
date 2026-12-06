<?php

return [
    'name' => env('APP_NAME', 'AVI SaaS'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost'),
    'base_domain' => env('APP_BASE_DOMAIN', 'avipetapp.com'),
    'proxy_secret' => env('AVI_PROXY_SECRET'),
    'admin_notify_emails' => env('ADMIN_NOTIFY_EMAILS', 'contacto@avipetapp.com,ingrobinson2013@gmail.com'),
    'write_legacy_json_files' => filter_var(env('WRITE_LEGACY_JSON_FILES', false), FILTER_VALIDATE_BOOLEAN),
    'runtime_host_label' => env('K_SERVICE')
        ? ('Google Cloud Run Gen 2 (' . env('K_SERVICE') . ')')
        : env('APP_HOST_LABEL', 'Local / Docker'),
    'saas' => [
        'trial_days' => (int) env('SAAS_TRIAL_DAYS', 15),
        'default_fee' => (float) env('SAAS_DEFAULT_FEE', 99000),
        'enterprise_fee' => (float) env('SAAS_ENTERPRISE_FEE', 199000),
    ],
    'timezone' => 'America/Bogota',
    'locale' => 'es',
    'fallback_locale' => 'en',
    'faker_locale' => 'es_ES',
    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'),
    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],
];
