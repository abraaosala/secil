<?php

declare(strict_types=1);
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionServiceProvider;

return [
    'name' => env('APP_NAME', 'Secil Marítima'),
    'env' => env('APP_ENV', 'local'),
    'debug' => (bool) env('APP_DEBUG', true),
    'url' => env('APP_URL', 'http://localhost'),
    'timezone' => env('APP_TIMEZONE', 'Africa/Luanda'),
    'locale' => env('APP_LOCALE', 'pt_AO'),
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'pt_AO'),
    'providers' => [
        PermissionServiceProvider::class,
    ],
    'aliases' => [
        'Permission' => Permission::class,
        'Role' => Role::class,
    ],
];
