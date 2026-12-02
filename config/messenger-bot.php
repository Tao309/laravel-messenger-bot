<?php

use Tao309\MessengerBot\Http\Middleware\ThrottleMessengerWebhook;

return [
    'bots' => [],
    'http' => [
        'timeout' => 10,
        'connect_timeout' => 3,
    ],

    'webhook' => [
        'lock_timeout_minutes' => 10,

        'rate_limit' => [
            'max_attempts' => 60,
            'decay_seconds' => 60,
        ],
    ],

    'rate_limit' => [
        'messages' => [
            'max_attempts' => 10,
            'decay_seconds' => 60,
        ],

        'token_attempts' => [
            'max_attempts' => 3,
            'decay_seconds' => 3600,
        ],
    ],

    'routes' => [
        'enabled' => true,
        'middleware' => [
            'api',
            ThrottleMessengerWebhook::class,
        ],
    ],
];
