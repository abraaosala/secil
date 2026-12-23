<?php

declare(strict_types=1);

use Dotenv\Dotenv;

require __DIR__.'/vendor/autoload.php';

if (file_exists(__DIR__.'/.env')) {
    Dotenv::createImmutable(__DIR__)->load();
}

$env = static fn (string $key, mixed $default = null): mixed => $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key) ?: $default;

return [
    'paths' => [
        'migrations' => __DIR__.'/database/migrations',
        'seeds' => __DIR__.'/database/seeds',
    ],
    'environments' => [
        'default_migration_table' => 'phinxlog',
        'default_environment' => 'development',
        'development' => [
            'adapter' => $env('DB_CONNECTION', 'mysql'),
            'host' => $env('DB_HOST', '127.0.0.1'),
            'name' => $env('DB_DATABASE', 'database'),
            'user' => $env('DB_USERNAME', 'root'),
            'pass' => $env('DB_PASSWORD', ''),
            'port' => (int) $env('DB_PORT', 3306),
            'charset' => 'utf8mb4',
        ],
    ],
    'version_order' => 'creation',
];
