<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Modules Configuration
    |--------------------------------------------------------------------------
    |
    | This file configures which modules are enabled and their settings.
    |
    */

    // List of enabled modules
    'enabled' => [
        'Core' => true,
        'Auth' => true,
        'User' => true,
        'Role' => true,
        'Audit' => true,
    ],

    // Module namespace
    'namespace' => 'Modules',

    // Module path
    'path' => base_path('modules'),

    // Stubs path for generating new modules
    'stubs' => base_path('stubs/module'),

    // Auto-discovery of modules
    'auto_discover' => env('MODULES_AUTO_DISCOVER', true),
];
