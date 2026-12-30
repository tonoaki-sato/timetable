<?php

namespace Tests\Feature;

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class BackupDatabaseCommandTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = sys_get_temp_dir().'/backup_cmd_test_'.bin2hex(random_bytes(6));
        mkdir($this->tempDir, 0700, true);

        config()->set('database.connections.mysql_test_backup', [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => '3306',
            'database' => 'aramashi_timetable',
            'username' => 'aramashi',
            'password' => 'secret-pass',
            'unix_socket' => '',
            'charset' => 'utf8mb4',
        ]);
        config()->set('backup.connection', 'mysql_test_backup');
        config()->set('backup.storage_path', $this->tempDir);
        config()->set('backup.encryption.passphrase', null);
        config()->set('backup.mysqldump.binary', '/usr/local/bin/mysqldump');
        config()->set('backup.logging.channel', 'null');
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);

        parent::tearDown();
    }

    public function test_db_backup_creates_unencrypted_daily_and_monthly_archives_with_strict_permissions(): void
    {
        $this->fakeMysqldumpSuccess();

        $this->artisan('db:backup')
            ->assertSuccessful()
            ->expectsOutputToContain('DBバックアップが完了しました。');

        $dailyFiles = glob($this->tempDir.'/daily/*.sql.gz') ?: [];
        $monthlyFiles = glob($this->tempDir.'/monthly/*.sql.gz') ?: [];

        $this->assertCount(1, $dailyFiles);
        $this->assertCount(1, $monthlyFiles);
        $this->assertFileExists($dailyFiles[0].'.sha256');
        $this->assertFileExists($monthlyFiles[0].'.sha256');

        $this->assertSame(0700, fileperms($this->tempDir) & 0777);
        $this->assertSame(0700, fileperms($this->tempDir.'/daily') & 0777);
        $this->assertSame(0700, fileperms($this->tempDir.'/monthly') & 0777);
        $this->assertSame(0600, fileperms($dailyFiles[0]) & 0777);
        $this->assertSame(0600, fileperms($dailyFiles[0].'.sha256') & 0777);

        $this->artisan('db:backup-decrypt', [
            'file' => $dailyFiles[0],
            '--verify-only' => true,
        ])->assertSuccessful();
    }

    public function test_db_backup_creates_encrypted_archive_and_decrypt_command_restores_and_detects_tampering(): void
    {
        config()->set('backup.encryption.passphrase', 'BackupEncryptionKey#2026');
        $this->fakeMysqldumpSuccess();

        $this->artisan('db:backup', ['--silent-on-success' => true])
            ->assertSuccessful()
            ->doesntExpectOutput();

        $dailyFiles = glob($this->tempDir.'/daily/*.sql.gz.enc') ?: [];
        $this->assertCount(1, $dailyFiles);
        $encryptedFile = $dailyFiles[0];
        $this->assertSame(0600, fileperms($encryptedFile) & 0777);

        $this->artisan('db:backup-decrypt', [
            'file' => $encryptedFile,
            '--verify-only' => true,
        ])->assertSuccessful();

        $decryptedPath = $this->tempDir.'/restored.sql.gz';
        $this->artisan('db:backup-decrypt', [
            'file' => $encryptedFile,
            '--output' => $decryptedPath,
        ])->assertSuccessful();

        $this->assertFileExists($decryptedPath);
        $this->assertSame(0600, fileperms($decryptedPath) & 0777);
        $this->assertStringContainsString(
            '-- Dump completed',
            (string) gzdecode((string) file_get_contents($decryptedPath))
        );

        file_put_contents($encryptedFile, ((string) file_get_contents($encryptedFile)).'x');
        $this->artisan('db:backup-decrypt', [
            'file' => $encryptedFile,
            '--verify-only' => true,
        ])->assertFailed();
    }

    public function test_db_backup_failure_returns_nonzero_and_preserves_existing_backups(): void
    {
        $dailyDir = $this->tempDir.'/daily';
        mkdir($dailyDir, 0700, true);
        $existingBackup = $dailyDir.'/aramashi_timetable_20250101_033000.sql.gz';
        file_put_contents($existingBackup, 'existing-backup');

        Process::fake(function (PendingProcess $process) {
            /** @var list<string> $cmd */
            $cmd = $process->command;
            if (in_array('--help', $cmd, true)) {
                return Process::result(output: '');
            }

            return Process::result(errorOutput: 'connection refused', exitCode: 1);
        });

        $this->artisan('db:backup', ['--silent-on-success' => true])
            ->assertFailed()
            ->expectsOutputToContain('[db:backup ERROR]');

        $this->assertFileExists($existingBackup);
        $tmpFiles = glob($this->tempDir.'/.tmp/*') ?: [];
        $this->assertSame([], $tmpFiles);
    }

    public function test_db_backup_fails_when_lock_is_already_held(): void
    {
        $lockPath = $this->tempDir.'/.backup.lock';
        $lockHandle = fopen($lockPath, 'c+');
        $this->assertNotFalse($lockHandle);
        $this->assertTrue(flock($lockHandle, LOCK_EX | LOCK_NB));

        try {
            $this->artisan('db:backup')
                ->assertFailed()
                ->expectsOutputToContain('別の DB バックアップ処理が既に実行中');
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    private function fakeMysqldumpSuccess(): void
    {
        Process::fake(function (PendingProcess $process) {
            /** @var list<string> $cmd */
            $cmd = $process->command;
            if (in_array('--help', $cmd, true)) {
                return Process::result(output: "  --column-statistics\n  --set-gtid-purged=name\n");
            }

            foreach ($cmd as $arg) {
                if (str_starts_with($arg, '--result-file=')) {
                    $target = substr($arg, strlen('--result-file='));
                    file_put_contents(
                        $target,
                        "-- MySQL dump test\nCREATE TABLE `tasks` (`id` int);\n-- Dump completed on 2026-12-31  3:30:00\n"
                    );
                }
            }

            return Process::result();
        });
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
