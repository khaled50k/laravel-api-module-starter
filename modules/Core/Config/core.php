<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Core Module Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains configuration options for the Core module.
    |
    */

    // Default pagination settings
    'pagination' => [
        'per_page' => 15,
        'max_per_page' => 100,
    ],

    // API response settings
    'response' => [
        'include_timestamps' => true,
        'include_version' => true,
    ],

    // Logging settings
    'logging' => [
        'enabled' => true,
        'channel' => 'api',
        'mask_sensitive_data' => true,
    ],
];
