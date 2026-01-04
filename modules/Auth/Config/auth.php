<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Auth Module Configuration
    |--------------------------------------------------------------------------
    */

    // Token settings
    'token' => [
        'expiration_days' => env('AUTH_TOKEN_EXPIRATION_DAYS', 7),
        'refresh_threshold_hours' => env('AUTH_TOKEN_REFRESH_THRESHOLD', 24),
    ],

    // Password settings
    'password' => [
        'min_length' => 8,
        'require_uppercase' => true,
        'require_lowercase' => true,
        'require_numeric' => true,
        'require_special' => true,
    ],

    // Login settings
    'login' => [
        'max_attempts' => env('AUTH_MAX_LOGIN_ATTEMPTS', 5),
        'lockout_minutes' => env('AUTH_LOCKOUT_MINUTES', 15),
        'track_devices' => true,
    ],

    // Registration settings
    'registration' => [
        'enabled' => env('AUTH_REGISTRATION_ENABLED', true),
        'require_email_verification' => env('AUTH_REQUIRE_EMAIL_VERIFICATION', true),
        'default_role' => 'user',
    ],

    // Two-factor authentication
    'two_factor' => [
        'enabled' => env('AUTH_TWO_FACTOR_ENABLED', false),
        'issuer' => env('APP_NAME', 'Laravel'),
    ],
];
