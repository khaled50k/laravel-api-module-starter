<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | API Configuration
    |--------------------------------------------------------------------------
    */

    // API version
    'version' => env('API_VERSION', 'v1'),

    // Default pagination
    'pagination' => [
        'per_page' => env('API_PER_PAGE', 15),
        'max_per_page' => env('API_MAX_PER_PAGE', 100),
    ],

    // Rate limiting
    'rate_limiting' => [
        'enabled' => env('API_RATE_LIMITING', true),
        'limits' => [
            'api' => env('API_RATE_LIMIT', 60),           // per minute
            'auth' => env('API_AUTH_RATE_LIMIT', 5),      // per minute
            'sensitive' => env('API_SENSITIVE_RATE_LIMIT', 10), // per minute
        ],
    ],

    // Response settings
    'response' => [
        'include_meta' => true,
        'include_timestamps' => true,
        'date_format' => 'c', // ISO 8601
    ],

    // Security settings
    'security' => [
        'headers' => [
            'enabled' => env('API_SECURITY_HEADERS', true),
        ],
        'force_https' => env('API_FORCE_HTTPS', true),
    ],

    // Token settings
    'token' => [
        'expiration_days' => env('API_TOKEN_EXPIRATION_DAYS', 7),
    ],

    // Debug settings
    'debug' => [
        'show_traces' => env('API_DEBUG_TRACES', false),
    ],
];
