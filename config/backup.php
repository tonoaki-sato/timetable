<?php

return [
    'connection' => env('DB_BACKUP_CONNECTION'),

    'storage_path' => env('DB_BACKUP_PATH', storage_path('app/private/backups/db')),

    'retention' => [
        'daily_days' => (int) env('DB_BACKUP_RETENTION_DAILY_DAYS', 30),
        'monthly_months' => (int) env('DB_BACKUP_RETENTION_MONTHLY_MONTHS', 12),
    ],

    'encryption' => [
        'passphrase' => env('DB_BACKUP_ENCRYPTION_KEY'),
        'cipher' => 'aes-256-cbc',
        'pbkdf2_iterations' => 100000,
    ],

    'mysqldump' => [
        'binary' => env('DB_BACKUP_MYSQLDUMP_BINARY'),
        'timeout' => (int) env('DB_BACKUP_TIMEOUT', 300),
    ],

    'compression' => [
        'level' => (int) env('DB_BACKUP_GZIP_LEVEL', 6),
    ],

    'permissions' => [
        'directory' => 0700,
        'file' => 0600,
    ],

    'logging' => [
        'channel' => env('DB_BACKUP_LOG_CHANNEL', 'backup'),
    ],
];
