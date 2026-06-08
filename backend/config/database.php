<?php

use Illuminate\Support\Str;

return [
    'default' => env('DB_CONNECTION', 'landlord'),

    'connections' => [
        // Central / landlord DB: tenants, plans, subscriptions, invoices, etc.
        'landlord' => [
            'driver'    => 'mysql',
            'host'      => env('DB_LANDLORD_HOST', '127.0.0.1'),
            'port'      => env('DB_LANDLORD_PORT', '3306'),
            'database'  => env('DB_LANDLORD_DATABASE', 'mypos_landlord'),
            'username'  => env('DB_LANDLORD_USERNAME', 'mypos'),
            'password'  => env('DB_LANDLORD_PASSWORD', ''),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_0900_ai_ci',
            'prefix'    => '',
            'strict'    => true,
            'engine'    => 'InnoDB',
        ],

        // Default tenant DB. Per-request overridden when a tenant has its own
        // dedicated database (see app/Tenancy/TenantManager.php).
        'tenant' => [
            'driver'    => 'mysql',
            'host'      => env('DB_TENANT_HOST', '127.0.0.1'),
            'port'      => env('DB_TENANT_PORT', '3306'),
            'database'  => env('DB_TENANT_DATABASE', 'mypos_tenant'),
            'username'  => env('DB_TENANT_USERNAME', 'mypos'),
            'password'  => env('DB_TENANT_PASSWORD', ''),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_0900_ai_ci',
            'prefix'    => '',
            'strict'    => true,
            'engine'    => 'InnoDB',
        ],

        // Read replica for heavy reporting queries.
        'tenant_read' => [
            'driver'    => 'mysql',
            'host'      => env('DB_TENANT_READ_HOST', env('DB_TENANT_HOST', '127.0.0.1')),
            'port'      => env('DB_TENANT_READ_PORT', env('DB_TENANT_PORT', '3306')),
            'database'  => env('DB_TENANT_DATABASE', 'mypos_tenant'),
            'username'  => env('DB_TENANT_USERNAME', 'mypos'),
            'password'  => env('DB_TENANT_PASSWORD', ''),
            'charset'   => 'utf8mb4',
            'collation' => 'utf8mb4_0900_ai_ci',
            'prefix'    => '',
            'strict'    => true,
            'engine'    => 'InnoDB',
        ],
    ],

    'migrations' => 'migrations',

    'redis' => [
        'client'  => env('REDIS_CLIENT', 'predis'),
        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix'  => env('REDIS_PREFIX', Str::slug(env('APP_NAME', 'mypos'), '_') . '_database_'),
        ],
        'default' => [
            'url'      => env('REDIS_URL'),
            'host'     => env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD'),
            'port'     => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
        ],
        'cache' => [
            'url'      => env('REDIS_URL'),
            'host'     => env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD'),
            'port'     => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
        ],
    ],
];
