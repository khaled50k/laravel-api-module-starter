<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Audit Module Configuration
    |--------------------------------------------------------------------------
    */

    // Log retention (days)
    'retention_days' => env('AUDIT_RETENTION_DAYS', 90),

    // Default pagination
    'per_page' => 25,

    // Log cleanup
    'cleanup' => [
        'enabled' => env('AUDIT_CLEANUP_ENABLED', true),
        'schedule' => 'daily', // daily, weekly, monthly
    ],

    // Export settings
    'export' => [
        'formats' => ['csv', 'json'],
        'max_records' => 50000,
        'queue' => 'exports',
    ],

    // Events to log
    'log_events' => [
        'login',
        'logout',
        'login_failed',
        'password_reset',
        'model_created',
        'model_updated',
        'model_deleted',
        'permission_changed',
        'role_assigned',
    ],

    // Properties to always include
    'default_properties' => [
        'ip' => true,
        'user_agent' => true,
        'url' => true,
    ],
];
