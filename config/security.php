<?php

return [
    'force_https' => (bool) env('APP_FORCE_HTTPS', false),

    'trust_sakura_ssl_proxy' => (bool) env('APP_TRUST_SAKURA_SSL_PROXY', false),

    'self_registration' => [
        'max_window_days' => (int) env('SELF_REGISTRATION_MAX_WINDOW_DAYS', 30),
    ],

    'log_masking' => [
        'enabled' => (bool) env('SECURITY_LOG_MASKING', true),
    ],
];
