<?php

namespace App\Services\Backup;

use Carbon\CarbonImmutable;

/**
 * バックアップファイルの月次作成判定および世代ローテーション管理サービス
 */
class BackupRetentionService
{
    private const string BACKUP_FILENAME_PATTERN = '/^(.+)_(\d{8})_(\d{6})\.sql\.gz(?:\.enc)?$/';

    /**
     * 当月の月次バックアップを作成すべきか判定する
     * （毎月1日・--monthly 指定・または当月分が未作成の取りこぼし補完時に true）
     */
    public function shouldCreateMonthlyBackup(
        string $monthlyDirectory,
        string $databasePrefix,
        CarbonImmutable $now,
        bool $forceMonthly = false,
    ): bool {
        if ($forceMonthly) {
            return true;
        }

        if (! is_dir($monthlyDirectory)) {
            return true;
        }

        $targetYearMonth = $now->format('Ym');
        $entries = @scandir($monthlyDirectory);
        if ($entries === false) {
            return true;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            if (preg_match(self::BACKUP_FILENAME_PATTERN, $entry, $matches) !== 1) {
                continue;
            }

            if ($matches[1] !== $databasePrefix) {
                continue;
            }

            if (str_starts_with($matches[2], $targetYearMonth)) {
                return false;
            }
        }

        return true;
    }

    /**
     * 日次バックアップから保持日数を超過した古い世代を削除する（最新1世代は必ず保護）
     */
    public function pruneDaily(
        string $dailyDirectory,
        int $retentionDays,
        CarbonImmutable $now,
        ?string $protectFilePath = null,
    ): int {
        if ($retentionDays <= 0) {
            return 0;
        }

        $cutoff = $now->subDays($retentionDays);

        return $this->pruneOlderThan($dailyDirectory, $cutoff, $protectFilePath);
    }

    /**
     * 月次バックアップから保持月数を超過した古い世代を削除する（最新1世代は必ず保護）
     */
    public function pruneMonthly(
        string $monthlyDirectory,
        int $retentionMonths,
        CarbonImmutable $now,
        ?string $protectFilePath = null,
    ): int {
        if ($retentionMonths <= 0) {
            return 0;
        }

        $cutoff = $now->subMonths($retentionMonths);

        return $this->pruneOlderThan($monthlyDirectory, $cutoff, $protectFilePath);
    }

    /**
     * 指定日時より古いバックアップ本体および対応する .sha256 をペアで削除する
     */
    protected function pruneOlderThan(
        string $directory,
        CarbonImmutable $cutoff,
        ?string $protectFilePath,
    ): int {
        if (! is_dir($directory)) {
            return 0;
        }

        $entries = @scandir($directory);
        if ($entries === false) {
            return 0;
        }

        $candidates = [];
        $timezone = $cutoff->getTimezone();

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $fullPath = $directory.DIRECTORY_SEPARATOR.$entry;
            if (! is_file($fullPath)) {
                continue;
            }

            if (preg_match(self::BACKUP_FILENAME_PATTERN, $entry, $matches) !== 1) {
                continue;
            }

            $timestamp = CarbonImmutable::createFromFormat('!YmdHis', $matches[2].$matches[3], $timezone);
            if ($timestamp === false || $timestamp->format('YmdHis') !== $matches[2].$matches[3]) {
                continue;
            }

            $candidates[] = [
                'path' => $fullPath,
                'timestamp' => $timestamp,
            ];
        }

        usort(
            $candidates,
            static fn (array $a, array $b): int => $b['timestamp']->getTimestamp() <=> $a['timestamp']->getTimestamp()
                ?: strcmp($b['path'], $a['path'])
        );

        $protectedRealPath = $protectFilePath !== null ? (realpath($protectFilePath) ?: $protectFilePath) : null;
        $prunedCount = 0;

        foreach ($candidates as $index => $candidate) {
            // 安全弁: 最新1世代は期限超過であっても絶対に削除しない
            if ($index === 0) {
                continue;
            }

            $candidateRealPath = realpath($candidate['path']) ?: $candidate['path'];
            if ($protectedRealPath !== null && $candidateRealPath === $protectedRealPath) {
                continue;
            }

            if ($candidate['timestamp']->lessThan($cutoff)) {
                if (@unlink($candidate['path'])) {
                    $prunedCount++;
                    $checksumPath = $candidate['path'].'.sha256';
                    if (is_file($checksumPath)) {
                        @unlink($checksumPath);
                    }
                }
            }
        }

        return $prunedCount;
    }
}
