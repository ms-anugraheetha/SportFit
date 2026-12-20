<?php

return [

    /*
    | Currency. Amounts are stored as whole minor units. 1 KWD = 1,000 fils,
    | so a price of 12.500 KWD is stored as 12500.
    */
    'currency' => [
        'code' => 'KWD',
        'minor_units' => 1000,
        'decimals' => 3,
    ],

    /*
    | Storefront languages. English is the default. Arabic is right-to-left.
    */
    'locales' => ['en', 'ar'],
    'default_locale' => 'en',
    'rtl_locales' => ['ar'],

    /*
    | Product images. Local development uses the "public" disk; production uses
    | Cloudflare R2 by setting PRODUCT_IMAGE_DISK=r2. The per-product limit can be
    | changed with the "max_product_images" row in the settings table.
    */
    'images' => [
        'disk' => env('PRODUCT_IMAGE_DISK', 'public'),
        'max_per_product' => 8,
        'max_kb' => 2048,
    ],

    // Homepage hero videos (MP4 or WebM). Keep clips short and compressed; PHP and nginx limits must allow this size.
    'hero_video_max_kb' => 20480,
    // Off for now: the homepage banner is a picture. Set HERO_VIDEO=true to show the video fields in admin and play videos on the homepage.
    'hero_video_enabled' => env('HERO_VIDEO', false),

    // Timestamps are stored in UTC and shown to customers in this timezone.
    // First day of the dashboard's "this week": 0 = Sunday (Kuwait business week), 1 = Monday.
    'week_starts_on' => (int) env('WEEK_STARTS_ON', 0),

    // A Confirmed order not yet moved to Processing after this many hours is flagged on the dashboard.
    'stale_order_hours' => (int) env('STALE_ORDER_HOURS', 24),

    'display_timezone' => env('APP_DISPLAY_TIMEZONE', 'Asia/Kuwait'),

    // Requests per minute. Counted per shopper (logged-in customer, else browser session) so customers sharing a
    // mobile network's IP never block each other; the per-IP ceiling only stops bots that drop their cookies.
    'rate_limits' => [
        'add-to-cart' => ['per_shopper' => 60, 'per_ip' => 600],
        'checkout' => ['per_shopper' => 10, 'per_ip' => 100],
    ],

    // Search engines may list the site. Staging sets SEARCH_INDEXING=false, which adds
    // "X-Robots-Tag: noindex, nofollow" to every response so a staging copy is never indexed.
    'search_indexing' => filter_var(env('SEARCH_INDEXING', true), FILTER_VALIDATE_BOOL),

    // Local development Owner account, created by DatabaseSeeder (local environment only).
    'seed_owner' => [
        'email' => env('SEED_OWNER_EMAIL', 'owner@sportfit.test'),
        'password' => env('SEED_OWNER_PASSWORD', 'password'),
    ],


    /*
    |--------------------------------------------------------------------------
    | Online payments
    |--------------------------------------------------------------------------
    | Cash on delivery is always available. Online payment is switched on only when
    | PAYMENT_GATEWAY names a driver. "fake" exists for local development and tests and
    | is ignored in production. A real driver (MyFatoorah, Tap, ...) is added once the
    | business chooses a provider.
    */
    'payments' => [
        'gateway' => env('PAYMENT_GATEWAY'),
        'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
        'hold_minutes' => (int) env('PAYMENT_HOLD_MINUTES', 30),
    ],
];
