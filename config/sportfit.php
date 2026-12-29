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

    /*
    | Uploaded product import files (CSV / Excel). They must be on a disk that both the web
    | service (upload, preview) and the queue worker (the import itself) can read. Local
    | development uses the private "local" disk; on Railway the web and worker are separate
    | containers, so IMPORT_DISK=r2-private (a private R2 bucket, never the public images bucket).
    */
    'imports' => [
        'disk' => env('IMPORT_DISK', 'local'),
    ],

    // Homepage hero videos (MP4 or WebM). Keep clips short and compressed; PHP and nginx limits must allow this size.
    'hero_video_max_kb' => 20480,
    // On: the homepage hero plays a banner's video, or the built-in stock clip in public/videos/ when there is no active banner.
    // Set HERO_VIDEO=false to go back to pictures only (this also hides the video fields in admin).
    'hero_video_enabled' => env('HERO_VIDEO', true),

    // Timestamps are stored in UTC and shown to customers in this timezone.
    // First day of the dashboard's "this week": 0 = Sunday (Kuwait business week), 1 = Monday.
    'week_starts_on' => (int) env('WEEK_STARTS_ON', 0),

    // A Confirmed order not yet moved to Processing after this many hours is flagged on the dashboard.
    'stale_order_hours' => (int) env('STALE_ORDER_HOURS', 24),

    'display_timezone' => env('APP_DISPLAY_TIMEZONE', 'Asia/Kuwait'),

    // How many delivery addresses one customer can save in their account.
    'max_saved_addresses' => 10,

    // Requests per minute. Counted per shopper (logged-in customer, else browser session) so customers sharing a
    // mobile network's IP never block each other; the per-IP ceiling only stops bots that drop their cookies.
    'rate_limits' => [
        'add-to-cart' => ['per_shopper' => 60, 'per_ip' => 600],
        'checkout' => ['per_shopper' => 10, 'per_ip' => 100],
        'register' => ['per_shopper' => 10, 'per_ip' => 60],
        'password-email' => ['per_shopper' => 6, 'per_ip' => 60],   // and one email a minute per account (config/auth.php)
        'password-reset' => ['per_shopper' => 10, 'per_ip' => 60],
        'verify-link' => ['per_shopper' => 6, 'per_ip' => 60],
        'verify-resend' => ['per_shopper' => 6, 'per_ip' => 60],
        'track-order' => ['per_shopper' => 10, 'per_ip' => 60],     // and 10 a minute per order number
        'pay' => ['per_shopper' => 10, 'per_ip' => 100],
        'contact' => ['per_shopper' => 5, 'per_ip' => 20],
        'reviews' => ['per_shopper' => 5, 'per_ip' => 20],
        'password-check' => ['per_shopper' => 10, 'per_ip' => 100],   // forms that ask for the current password
    ],

    // Wrong passwords at login before a wait (App\Support\LoginLimits explains the three counts).
    'login_limits' => [
        'pair' => ['attempts' => 5, 'minutes' => 1],
        'connection' => ['attempts' => 50, 'minutes' => 15],
        'account' => ['attempts' => 20, 'minutes' => 15],
    ],

    // Second login step for staff (a code from a phone app). Always on in production, whatever this says;
    // STAFF_TWO_FACTOR=false only skips it on a developer's own computer.
    'staff_two_factor' => filter_var(env('STAFF_TWO_FACTOR', true), FILTER_VALIDATE_BOOL),

    // Refuse passwords known from data leaks (Have I Been Pwned; only the first 5 characters of the password's hash are sent).
    'password_leak_check' => filter_var(env('PASSWORD_LEAK_CHECK', true), FILTER_VALIDATE_BOOL),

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
    | Cash on delivery is the Owner's switch in Settings. Online payment is on only when
    | PAYMENT_GATEWAY names a driver. "fake" exists for local development and tests and
    | is ignored in production. A real driver (MyFatoorah, Tap, ...) is added once the
    | business chooses a provider.
    */
    'payments' => [
        'gateway' => env('PAYMENT_GATEWAY'),
        'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
        'hold_minutes' => (int) env('PAYMENT_HOLD_MINUTES', 30),
        // The provider's payment page, for the browser rule on forms (App\Support\ContentSecurityPolicy).
        // Space separated, such as "https://pay.example.com https://*.example.com". Empty = any https page.
        'page_hosts' => env('PAYMENT_PAGE_HOSTS'),
    ],

    // Browser rule that blocks unknown scripts. CSP_ENABLED=false switches it off in an emergency.
    'csp' => [
        'enabled' => filter_var(env('CSP_ENABLED', true), FILTER_VALIDATE_BOOL),
    ],
];
