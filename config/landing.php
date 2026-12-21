<?php

// An empty value uses the default link; "off" hides it.
$link = fn (string $key, ?string $default = null) => ($v = env($key)) === 'off' ? null : ($v ?: $default);

return [
    'wa_number' => preg_replace('/\D/', '', (string) env('LANDING_WA_NUMBER', '966575270141')),

    'min_fill_ms' => 3000,
    'rate_limit_per_ip' => (int) env('LEADS_RATE_LIMIT_PER_IP', 10),     // per minute
    'rate_limit_global' => (int) env('LEADS_RATE_LIMIT_GLOBAL', 3000), // per minute, whole site: a valve near what the server can save; above it visitors retry automatically
    'token_rate_limit_per_ip' => (int) env('LEADS_TOKEN_RATE_LIMIT_PER_IP', 30), // form tokens per minute per IP
    'duplicate_window_hours' => 24,
    'same_phone_guard_seconds' => 60,
    // Official contact details (same as creativemaark.com).
    'phone' => env('LANDING_PHONE', '+966 57 527 0141'),
    'address' => [
        'ar' => env('LANDING_ADDRESS_AR', 'الرياض – حي العليا – شارع البشاري – مبنى رقم 21'),
        'en' => env('LANDING_ADDRESS_EN', 'Building 21, Al Bashari St, Al Olaya, Riyadh'),
    ],
    'site_url' => env('LANDING_SITE_URL', 'https://www.creativemaark.com'),

    'noindex' => (bool) env('LANDING_NOINDEX', true),

    // Booking notifications show new bookings made from this date on (Y-m-d, Riyadh time), and none without it.
    // The form that tells visitors about the notifications went live on 2026-12-20; LANDING_ACTIVITY_SINCE overrides it.
    'activity_since' => env('LANDING_ACTIVITY_SINCE', '2026-12-20'),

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

    // Meta Conversions API. Off until META_CAPI_TOKEN is set (Events Manager → the pixel → Settings → Conversions API →
    // Generate access token) and the Meta Pixel ID is saved in the dashboard. META_CAPI_TEST_CODE: optional, for
    // Events Manager → Test events; remove it once the events show there.
    'meta_capi' => [
        'token' => env('META_CAPI_TOKEN'),
        'version' => env('META_CAPI_VERSION', 'v26.0'),
        'test_code' => env('META_CAPI_TEST_CODE'),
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
    ]),
];
