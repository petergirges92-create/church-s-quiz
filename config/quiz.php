<?php

return [

    'admin_prefix' => env('ADMIN_ROUTE_PREFIX', 'church-cp-x92'),

    'defaults' => [
        'question_seconds'     => (int) env('QUIZ_DEFAULT_QUESTION_SECONDS', 30),
        'grace_period_seconds' => (int) env('QUIZ_GRACE_PERIOD_SECONDS', 2),
        'speed_bonus_enabled'  => filter_var(env('QUIZ_SPEED_BONUS_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'device_token' => [
        'secret' => env('DEVICE_TOKEN_SECRET'),
        'cookie_name' => 'device_token',
        'cookie_lifetime_days' => 365,
    ],

    'leaderboard' => [
        'cache_ttl_seconds' => 15,
    ],

    'admin_login' => [
        'max_attempts' => 5,
        'decay_seconds' => 60,
    ],
];
