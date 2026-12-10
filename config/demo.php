<?php

return [

    'enabled' => env('DEMO_SEED_ENABLED', false),

    'admin' => [
        'email' => env('DEMO_ADMIN_EMAIL'),
        'password' => env('DEMO_ADMIN_PASSWORD'),
    ],

    'user' => [
        'email' => env('DEMO_USER_EMAIL'),
        'password' => env('DEMO_USER_PASSWORD'),
    ],

];