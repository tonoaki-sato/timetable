<?php

namespace App\Actions\Backup;

use App\DTOs\Backup\DatabaseBackupResultDTO;
use App\DTOs\Backup\DatabaseConnectionConfigDTO;
use App\Services\Backup\BackupCryptoService;
use App\Services\Backup\BackupRetentionService;
use App\Services\Backup\MysqlDumpService;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * DBバックアップの排他制御・ダンプ・圧縮・任意暗号化・月次複製・世代削除を統括する Action
 */
class BackupDatabaseAction
{
    public function __construct(
        protected MysqlDumpService $mysqlDumpService,
        protected BackupCryptoService $backupCryptoService,
        protected BackupRetentionService $backupRetentionService,
    ) {}

    /**
     * バックアップを1回実行し、結果DTOを返す
     */
    public function execute(
        ?string $connectionName = null,
        ?string $storagePath = null,
        bool $forceMonthly = false,
        bool $prune = true,
        ?CarbonImmutable $now = null,
    ): DatabaseBackupResultDTO {
        $startedAt = microtime(true);
        $executedAt = $now ?? CarbonImmutable::now();

        $resolvedConnectionName = $this->resolveConnectionName($connectionName);
        /** @var array<string, mixed> $rawConnectionConfig */
        $rawConnectionConfig = (array) config("database.connections.{$resolvedConnectionName}", []);
        if ($rawConnectionConfig === []) {
            throw new RuntimeException("DB接続 '{$resolvedConnectionName}' の設定が見つかりません。");
        }

        $connection = DatabaseConnectionConfigDTO::fromConfig($resolvedConnectionName, $rawConnectionConfig);

        $dirPermission = (int) config('backup.permissions.directory', 0700);
        $filePermission = (int) config('backup.permissions.file', 0600);
        $baseDir = rtrim($storagePath !== null && trim($storagePath) !== ''
            ? trim($storagePath)
            : (string) config('backup.storage_path', storage_path('app/private/backups/db')), '/\\');

        $dailyDir = $baseDir.DIRECTORY_SEPARATOR.'daily';
        $monthlyDir = $baseDir.DIRECTORY_SEPARATOR.'monthly';
        $tmpDir = $baseDir.DIRECTORY_SEPARATOR.'.tmp';

        $this->ensurePrivateDirectory($baseDir, $dirPermission);
        $this->ensurePrivateDirectory($dailyDir, $dirPermission);
        $this->ensurePrivateDirectory($monthlyDir, $dirPermission);
        $this->ensurePrivateDirectory($tmpDir, $dirPermission);

        $lockFilePath = $baseDir.DIRECTORY_SEPARATOR.'.backup.lock';
        $lockHandle = $this->acquireExclusiveLock($lockFilePath, $filePermission);

        $dbPrefix = $connection->sanitizedDatabaseName();
        $timestamp = $executedAt->format('Ymd_His');
        $uniqueToken = bin2hex(random_bytes(4));
        $workPrefix = $tmpDir.DIRECTORY_SEPARATOR."{$dbPrefix}_{$timestamp}_{$uniqueToken}";

        $tmpSqlPath = "{$workPrefix}.sql";
        $tmpGzPath = "{$workPrefix}.sql.gz";
        $tmpEncPath = "{$workPrefix}.sql.gz.enc";
        $tmpMonthlyPath = null;
        $tmpMonthlyChecksumPath = null;

        $passphrase = (string) (config('backup.encryption.passphrase') ?? '');
        $shouldEncrypt = $passphrase !== '';
        $compressionLevel = (int) config('backup.compression.level', 6);
        $binaryOverride = config('backup.mysqldump.binary');
        $binaryOverride = is_string($binaryOverride) && trim($binaryOverride) !== '' ? trim($binaryOverride) : null;
        $timeoutSeconds = (int) config('backup.mysqldump.timeout', 300);

        try {
            $this->mysqlDumpService->dumpToFile($connection, $tmpSqlPath, $binaryOverride, $timeoutSeconds);

            $this->backupCryptoService->compressGzip($tmpSqlPath, $tmpGzPath, $compressionLevel, $filePermission);
            $this->backupCryptoService->verifyGzipFile($tmpGzPath);

            if ($shouldEncrypt) {
                $this->backupCryptoService->encryptFile($tmpGzPath, $tmpEncPath, $passphrase, $filePermission);
                $artifactSourcePath = $tmpEncPath;
                $fileName = "{$dbPrefix}_{$timestamp}.sql.gz.enc";
            } else {
                $artifactSourcePath = $tmpGzPath;
                $fileName = "{$dbPrefix}_{$timestamp}.sql.gz";
            }

            $dailyFilePath = $dailyDir.DIRECTORY_SEPARATOR.$fileName;
            $dailyChecksumPath = $dailyFilePath.'.sha256';

            if (! @rename($artifactSourcePath, $dailyFilePath)) {
                throw new RuntimeException("バックアップファイルの配置に失敗しました: {$dailyFilePath}");
            }
            @chmod($dailyFilePath, $filePermission);

            $sha256 = $this->backupCryptoService->writeChecksumFile($dailyFilePath, $dailyChecksumPath, $filePermission);
            $fileSizeBytes = (int) (filesize($dailyFilePath) ?: 0);

            $monthlyFilePath = null;
            $monthlyChecksumPath = null;

            if ($this->backupRetentionService->shouldCreateMonthlyBackup($monthlyDir, $dbPrefix, $executedAt, $forceMonthly)) {
                $targetMonthlyFile = $monthlyDir.DIRECTORY_SEPARATOR.$fileName;
                $targetMonthlyChecksum = $targetMonthlyFile.'.sha256';
                $tmpMonthlyPath = $targetMonthlyFile.'.tmp.'.$uniqueToken;
                $tmpMonthlyChecksumPath = $targetMonthlyChecksum.'.tmp.'.$uniqueToken;

                if (! @copy($dailyFilePath, $tmpMonthlyPath)) {
                    throw new RuntimeException("月次バックアップのコピーに失敗しました: {$targetMonthlyFile}");
                }
                @chmod($tmpMonthlyPath, $filePermission);
                if (! @rename($tmpMonthlyPath, $targetMonthlyFile)) {
                    throw new RuntimeException("月次バックアップの配置に失敗しました: {$targetMonthlyFile}");
                }
                $tmpMonthlyPath = null;
                @chmod($targetMonthlyFile, $filePermission);

                if (! @copy($dailyChecksumPath, $tmpMonthlyChecksumPath)) {
                    throw new RuntimeException("月次チェックサムファイルのコピーに失敗しました: {$targetMonthlyChecksum}");
                }
                @chmod($tmpMonthlyChecksumPath, $filePermission);
                if (! @rename($tmpMonthlyChecksumPath, $targetMonthlyChecksum)) {
                    throw new RuntimeException("月次チェックサムファイルの配置に失敗しました: {$targetMonthlyChecksum}");
                }
                $tmpMonthlyChecksumPath = null;
                @chmod($targetMonthlyChecksum, $filePermission);

                $monthlyFilePath = $targetMonthlyFile;
                $monthlyChecksumPath = $targetMonthlyChecksum;
            }

            $prunedDailyCount = 0;
            $prunedMonthlyCount = 0;

            if ($prune) {
                $dailyRetentionDays = (int) config('backup.retention.daily_days', 30);
                $monthlyRetentionMonths = (int) config('backup.retention.monthly_months', 12);

                $prunedDailyCount = $this->backupRetentionService->pruneDaily(
                    $dailyDir,
                    $dailyRetentionDays,
                    $executedAt,
                    $dailyFilePath,
                );
                $prunedMonthlyCount = $this->backupRetentionService->pruneMonthly(
                    $monthlyDir,
                    $monthlyRetentionMonths,
                    $executedAt,
                    $monthlyFilePath,
                );
            }

            return new DatabaseBackupResultDTO(
                connectionName: $resolvedConnectionName,
                database: $connection->database,
                dailyFilePath: $dailyFilePath,
                dailyChecksumPath: $dailyChecksumPath,
                monthlyFilePath: $monthlyFilePath,
                monthlyChecksumPath: $monthlyChecksumPath,
                fileSizeBytes: $fileSizeBytes,
                sha256: $sha256,
                encrypted: $shouldEncrypt,
                prunedDailyCount: $prunedDailyCount,
                prunedMonthlyCount: $prunedMonthlyCount,
                durationSeconds: round(microtime(true) - $startedAt, 3),
                executedAt: $executedAt,
            );
        } finally {
            foreach ([$tmpSqlPath, $tmpGzPath, $tmpEncPath, $tmpMonthlyPath, $tmpMonthlyChecksumPath] as $cleanupPath) {
                if ($cleanupPath !== null && is_file($cleanupPath)) {
                    @unlink($cleanupPath);
                }
            }

            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    /**
     * 対象DB接続名を解決する
     */
    protected function resolveConnectionName(?string $connectionName): string
    {
        if ($connectionName !== null && trim($connectionName) !== '') {
            return trim($connectionName);
        }

        $configured = config('backup.connection');
        if (is_string($configured) && trim($configured) !== '') {
            return trim($configured);
        }

        return (string) config('database.default');
    }

    /**
     * 非公開ディレクトリを作成し、パーミッションを 0700 等へ制限する
     */
    protected function ensurePrivateDirectory(string $directoryPath, int $permission): void
    {
        if (! is_dir($directoryPath) && ! @mkdir($directoryPath, $permission, true) && ! is_dir($directoryPath)) {
            throw new RuntimeException("バックアップディレクトリを作成できませんでした: {$directoryPath}");
        }

        if (! @chmod($directoryPath, $permission)) {
            throw new RuntimeException("バックアップディレクトリの権限設定に失敗しました: {$directoryPath}");
        }
    }

    /**
     * 排他ロックファイル（flock LOCK_EX | LOCK_NB）を取得して多重起動を防止する
     *
     * @return resource
     */
    protected function acquireExclusiveLock(string $lockFilePath, int $filePermission)
    {
        $handle = @fopen($lockFilePath, 'c+');
        if ($handle === false) {
            throw new RuntimeException("ロックファイルを開けませんでした: {$lockFilePath}");
        }

        @chmod($lockFilePath, $filePermission);

        if (! flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            throw new RuntimeException('別の DB バックアップ処理が既に実行中のため中断しました。');
        }

        return $handle;
    }
}
