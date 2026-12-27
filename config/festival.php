<?php

return [
    'default_rental_vendor' => env('FESTIVAL_DEFAULT_RENTAL_VENDOR', '株式会社オーバーカム'),
    'seed_admin' => [
        'email' => env('SEED_ADMIN_EMAIL', 'admin@example.com'),
        'name' => env('SEED_ADMIN_NAME', 'システム管理者'),
        'password' => env('SEED_ADMIN_PASSWORD', 'password'),
    ],
];
