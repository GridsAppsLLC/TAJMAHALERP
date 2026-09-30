<?php

/*
|--------------------------------------------------------------------------
| Public API v1 (Online Store / Mobile App)
|--------------------------------------------------------------------------
|
| Settings for the customer-facing API served under /api/v1.
| The staff dashboard API (routes/api.php) is not affected by these.
|
*/

return [

    // Comma-separated list of origins allowed to call /api/v1 from a browser,
    // e.g. "https://shop.taj-mahal.online,http://localhost:3000".
    // Mobile apps are not browsers and do not need to be listed.
    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('API_V1_ALLOWED_ORIGINS', ''))
    ))),

    // Requests per minute, per client IP (or per customer once authenticated).
    'rate_limits' => [
        'public' => (int) env('API_V1_RATE_LIMIT_PUBLIC', 60),
        'auth' => (int) env('API_V1_RATE_LIMIT_AUTH', 10),
    ],

    // ISO 4217 code returned with every catalog price.
    'currency' => env('API_V1_CURRENCY', 'ILS'),

    // Seconds a browser may cache a CORS preflight answer.
    'cors_max_age' => (int) env('API_V1_CORS_MAX_AGE', 600),

];
