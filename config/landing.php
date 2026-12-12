<?php

return [
    'wa_number' => preg_replace('/\D/', '', (string) env('LANDING_WA_NUMBER', '966500000000')),

    'min_fill_ms' => 3000,
    'rate_limit_per_ip' => (int) env('LEADS_RATE_LIMIT_PER_IP', 10),     // per minute
    'rate_limit_global' => (int) env('LEADS_RATE_LIMIT_GLOBAL', 3000), // per minute, whole site: a valve near what the server can save; above it visitors retry automatically
    'token_rate_limit_per_ip' => (int) env('LEADS_TOKEN_RATE_LIMIT_PER_IP', 30), // form tokens per minute per IP
    'duplicate_window_hours' => 24,
    'same_phone_guard_seconds' => 60,
    'noindex' => (bool) env('LANDING_NOINDEX', true),

    'admin' => [
        'name' => env('ADMIN_NAME', 'Creative Mark Admin'),
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
    ],

    'notify_email' => env('LEADS_NOTIFY_EMAIL'),

    'sheets' => [
        'url' => env('SHEETS_WEBHOOK_URL'),
        'secret' => env('SHEETS_WEBHOOK_SECRET'),
        'batch' => 200,
        'timeout' => 20,
    ],

    'pixels' => [
        'meta' => env('META_PIXEL_ID'),
        'tiktok' => env('TIKTOK_PIXEL_ID'),
        'snap' => env('SNAP_PIXEL_ID'),
        'google_ads' => env('GOOGLE_ADS_ID'),
        'google_ads_label' => env('GOOGLE_ADS_LEAD_LABEL'),
    ],

    'social' => array_filter([
        'instagram' => env('SOCIAL_INSTAGRAM'),
        'facebook' => env('SOCIAL_FACEBOOK'),
        'tiktok' => env('SOCIAL_TIKTOK'),
        'linkedin' => env('SOCIAL_LINKEDIN'),
    ]),
];
