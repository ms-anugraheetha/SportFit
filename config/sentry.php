<?php

use App\Support\ErrorReport;

/*
| Error alerts (Sentry). Off until SENTRY_LARAVEL_DSN is set. Only settings that differ from the package's
| defaults are listed; the rest are in vendor/sentry/sentry-laravel/config/sentry.php.
|
| Privacy: Sentry is an outside company, so nothing about a customer may be sent. `data_collection` switches off
| forms, cookies, headers, addresses and database values; App\Support\ErrorReport cleans what is left.
| ErrorAlertsTest checks the real message. Do not loosen this without the owner's approval.
*/
return [

    'dsn' => env('SENTRY_LARAVEL_DSN'),

    // APP_ENV is "production" on staging too, so this says which site an alert is about: "staging" or "live".
    'environment' => env('SENTRY_ENVIRONMENT'),

    'before_send' => [ErrorReport::class, 'beforeSend'],

    // Errors only: no speed measurements, logs or metrics, which would use up the free plan.
    'traces_sample_rate' => null,
    'profiles_sample_rate' => null,
    'enable_logs' => false,
    'enable_metrics' => false,

    'send_default_pii' => false,
    'data_collection' => [
        'user_info' => false,
        'cookies' => ['mode' => 'off'],
        'http_headers' => ['request' => ['mode' => 'off'], 'response' => ['mode' => 'off']],
        'http_bodies' => [],
        'url_query_params' => ['mode' => 'off'],
        'database_query_data' => false,
        'queues' => false,
        'stack_frame_variables' => ['mode' => 'off'],
        'gen_ai' => ['inputs' => false, 'outputs' => false],
    ],

    // The steps before an error. Off where they could name a customer: log lines, cache keys, emails sent, typed commands.
    'breadcrumbs' => [
        'logs' => false,
        'cache' => false,
        'livewire' => false,
        'sql_queries' => true,
        'sql_bindings' => false,
        'queue_info' => true,
        'command_info' => false,
        'http_client_requests' => false,
        'notifications' => false,
    ],
];
