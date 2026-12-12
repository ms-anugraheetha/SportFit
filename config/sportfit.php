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

    // Timestamps are stored in UTC and shown to customers in this timezone.
    'display_timezone' => env('APP_DISPLAY_TIMEZONE', 'Asia/Kuwait'),

    // Local development Owner account, created by DatabaseSeeder (local environment only).
    'seed_owner' => [
        'email' => env('SEED_OWNER_EMAIL', 'owner@sportfit.test'),
        'password' => env('SEED_OWNER_PASSWORD', 'password'),
    ],

];
