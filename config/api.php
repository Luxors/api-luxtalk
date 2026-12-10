<?php

declare(strict_types=1);

return [
    'jwt' => [
        'secret' => env('JWT_SECRET', env('APP_KEY', 'local-development-jwt-secret-key-2026-32bytes')),
        'algorithm' => 'HS256',
        'access_ttl_minutes' => (int) env('JWT_ACCESS_TTL_MINUTES', 5),
        'refresh_ttl_days' => (int) env('JWT_REFRESH_TTL_DAYS', 30),
    ],

    'rate_limit' => [
        'times' => (int) env('API_RATE_LIMIT_TIMES', 10),
        'seconds' => (int) env('API_RATE_LIMIT_SECONDS', 60),
    ],

    'ws' => [
        'host' => env('WS_HOST', '0.0.0.0'),
        'port' => (int) env('WS_PORT', 8080),
        'internal_host' => env('WS_INTERNAL_HOST', '127.0.0.1'),
        'internal_port' => (int) env('WS_INTERNAL_PORT', 8081),
        'rate_limit_times' => (int) env('WS_RATE_LIMIT_TIMES', 8),
        'rate_limit_seconds' => (int) env('WS_RATE_LIMIT_SECONDS', 60),
    ],

    'bot_ids' => [123, 124, 125, 126, 127],
    'test_account_ids' => [123, 124, 125, 126, 127],
    'ws_user_id' => 500,
    'ws_username' => 'test_user_ws',
];
