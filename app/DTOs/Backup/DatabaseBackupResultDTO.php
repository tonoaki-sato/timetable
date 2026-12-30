<?php

namespace App\DTOs\Backup;

use Carbon\CarbonImmutable;

/**
 * DBバックアップ処理の実行結果DTO
 */
readonly class DatabaseBackupResultDTO
{
    public function __construct(
        public string $connectionName,
        public string $database,
        public string $dailyFilePath,
        public string $dailyChecksumPath,
        public ?string $monthlyFilePath,
        public ?string $monthlyChecksumPath,
        public int $fileSizeBytes,
        public string $sha256,
        public bool $encrypted,
        public int $prunedDailyCount,
        public int $prunedMonthlyCount,
        public float $durationSeconds,
        public CarbonImmutable $executedAt,
    ) {}
}
