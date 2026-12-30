<?php

namespace Tests\Unit\Services\Backup;

use App\Services\Backup\BackupRetentionService;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class BackupRetentionServiceTest extends TestCase
{
    private string $tempDir;

    private BackupRetentionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = sys_get_temp_dir().'/backup_retention_test_'.bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0700, true);
        $this->service = new BackupRetentionService;
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);

        parent::tearDown();
    }

    public function test_prune_daily_respects_30_day_boundary_and_removes_checksum_pairs(): void
    {
        $now = CarbonImmutable::create(2026, 12, 31, 3, 30, 0, 'Asia/Tokyo');
        $dailyDir = $this->tempDir.'/daily';
        mkdir($dailyDir, 0700, true);

        $latest = $this->touchBackupPair($dailyDir, 'appdb_20261231_033000.sql.gz.enc');
        $exactBoundary = $this->touchBackupPair($dailyDir, 'appdb_20261201_033000.sql.gz.enc');
        $expired = $this->touchBackupPair($dailyDir, 'appdb_20261130_033000.sql.gz.enc');
        $olderExpired = $this->touchBackupPair($dailyDir, 'appdb_20261101_033000.sql.gz');
        $unrelated = $dailyDir.'/README.txt';
        file_put_contents($unrelated, 'keep me');

        $prunedCount = $this->service->pruneDaily($dailyDir, 30, $now, $latest);

        $this->assertSame(2, $prunedCount);
        $this->assertFileExists($latest);
        $this->assertFileExists($latest.'.sha256');
        $this->assertFileExists($exactBoundary);
        $this->assertFileExists($exactBoundary.'.sha256');
        $this->assertFileDoesNotExist($expired);
        $this->assertFileDoesNotExist($expired.'.sha256');
        $this->assertFileDoesNotExist($olderExpired);
        $this->assertFileDoesNotExist($olderExpired.'.sha256');
        $this->assertFileExists($unrelated);
    }

    public function test_prune_always_protects_latest_backup_even_when_all_are_expired(): void
    {
        $now = CarbonImmutable::create(2026, 12, 31, 3, 30, 0, 'Asia/Tokyo');
        $dailyDir = $this->tempDir.'/daily';
        mkdir($dailyDir, 0700, true);

        $newestExpired = $this->touchBackupPair($dailyDir, 'appdb_20250601_033000.sql.gz');
        $oldestExpired = $this->touchBackupPair($dailyDir, 'appdb_20250501_033000.sql.gz');

        $prunedCount = $this->service->pruneDaily($dailyDir, 30, $now);

        $this->assertSame(1, $prunedCount);
        $this->assertFileExists($newestExpired);
        $this->assertFileExists($newestExpired.'.sha256');
        $this->assertFileDoesNotExist($oldestExpired);
        $this->assertFileDoesNotExist($oldestExpired.'.sha256');
    }

    public function test_prune_monthly_respects_12_month_boundary(): void
    {
        $now = CarbonImmutable::create(2026, 12, 31, 3, 30, 0, 'Asia/Tokyo');
        $monthlyDir = $this->tempDir.'/monthly';
        mkdir($monthlyDir, 0700, true);

        $current = $this->touchBackupPair($monthlyDir, 'appdb_20261201_033000.sql.gz');
        $exactBoundary = $this->touchBackupPair($monthlyDir, 'appdb_20251231_033000.sql.gz');
        $expired = $this->touchBackupPair($monthlyDir, 'appdb_20251201_033000.sql.gz');

        $prunedCount = $this->service->pruneMonthly($monthlyDir, 12, $now, $current);

        $this->assertSame(1, $prunedCount);
        $this->assertFileExists($current);
        $this->assertFileExists($exactBoundary);
        $this->assertFileDoesNotExist($expired);
        $this->assertFileDoesNotExist($expired.'.sha256');
    }

    public function test_should_create_monthly_backup_handles_force_and_missing_month_backfill(): void
    {
        $monthlyDir = $this->tempDir.'/monthly';
        mkdir($monthlyDir, 0700, true);

        $day2 = CarbonImmutable::create(2026, 12, 2, 3, 30, 0, 'Asia/Tokyo');

        $this->assertTrue($this->service->shouldCreateMonthlyBackup($monthlyDir, 'appdb', $day2));

        $this->touchBackupPair($monthlyDir, 'appdb_20261201_033000.sql.gz.enc');

        $this->assertFalse($this->service->shouldCreateMonthlyBackup($monthlyDir, 'appdb', $day2));
        $this->assertTrue($this->service->shouldCreateMonthlyBackup($monthlyDir, 'appdb', $day2, true));
        $this->assertTrue($this->service->shouldCreateMonthlyBackup($monthlyDir, 'otherdb', $day2));
    }

    private function touchBackupPair(string $directory, string $filename): string
    {
        $path = $directory.'/'.$filename;
        file_put_contents($path, 'dummy');
        file_put_contents($path.'.sha256', str_repeat('a', 64).'  '.$filename."\n");

        return $path;
    }

    private function removeDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        $items = scandir($directory) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $directory.'/'.$item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($directory);
    }
}
