<?php

// An empty value uses the default link; "off" hides it.
$link = fn (string $key, ?string $default = null) => ($v = env($key)) === 'off' ? null : ($v ?: $default);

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

    // Footer icons (from linktr.ee/creativemarksayed). Set a key to off in .env to hide it.
    'social' => array_filter([
        'instagram' => $link('SOCIAL_INSTAGRAM', 'https://www.instagram.com/creative_mark.co'),
        'facebook' => $link('SOCIAL_FACEBOOK', 'https://www.facebook.com/creativemark1'),
        'youtube' => $link('SOCIAL_YOUTUBE', 'https://www.youtube.com/@creativemark-b'),
        'linkedin' => $link('SOCIAL_LINKEDIN', 'https://www.linkedin.com/company/creativemark1/'),
        'tiktok' => $link('SOCIAL_TIKTOK'),
    ]),

    // Footer links (from linktr.ee/creativemarksayed).
    'links' => array_filter([
        'profile' => $link('LINK_COMPANY_PROFILE', 'https://drive.google.com/file/d/1nlRbp4iKQDspJpmLWxLg-NtF0LaN0kW2/view'),
        'site' => $link('LINK_WEBSITE', 'https://www.creativemaark.com/ar'),
        'check' => $link('LINK_SAUDI_READY_CHECK', 'https://investment.dareljamila.com/'),
    ]),
];
