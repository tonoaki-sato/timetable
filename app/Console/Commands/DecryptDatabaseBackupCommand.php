<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupCryptoService;
use Illuminate\Console\Command;
use RuntimeException;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Throwable;

class DecryptDatabaseBackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup-decrypt
        {file : 検証・復号するバックアップファイルパス（.sql.gz.enc または .sql.gz）}
        {--output= : 復号後の出力先パス（省略時は .enc を除去した同ディレクトリパス）}
        {--verify-only : ファイルを書き出さず SHA-256 整合性と復号・gzip 展開可能性のみ検証する}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'DBバックアップファイルの SHA-256 整合性検証および復号を行う';

    /**
     * Execute the console command.
     */
    public function handle(BackupCryptoService $backupCryptoService): int
    {
        $inputFile = (string) $this->argument('file');
        $outputOption = $this->option('output');
        $verifyOnly = (bool) $this->option('verify-only');
        $filePermission = (int) config('backup.permissions.file', 0600);

        if (! is_file($inputFile)) {
            $this->writeErrorMessage("[db:backup-decrypt ERROR] 指定されたファイルが存在しません: {$inputFile}");

            return self::FAILURE;
        }

        try {
            $checksumFile = $inputFile.'.sha256';
            if (is_file($checksumFile)) {
                if (! $backupCryptoService->verifyChecksumFile($inputFile, $checksumFile)) {
                    throw new RuntimeException("SHA-256 チェックサムが一致しません: {$inputFile}");
                }
                $this->line('SHA-256 チェックサム: OK');
            } else {
                $this->warn("チェックサムファイルが見つかりません（スキップ）: {$checksumFile}");
            }

            $isEncrypted = str_ends_with($inputFile, '.enc');

            if (! $isEncrypted) {
                $backupCryptoService->verifyGzipFile($inputFile);
                $this->info("バックアップファイルの整合性検証が完了しました（非暗号化）: {$inputFile}");

                return self::SUCCESS;
            }

            $passphrase = (string) (config('backup.encryption.passphrase') ?? '');
            if ($passphrase === '') {
                throw new RuntimeException('DB_BACKUP_ENCRYPTION_KEY が設定されていないため復号できません。');
            }

            if ($verifyOnly) {
                $tempPath = tempnam(sys_get_temp_dir(), 'db_bak_verify_');
                if ($tempPath === false) {
                    throw new RuntimeException('検証用一時ファイルを作成できませんでした。');
                }

                try {
                    $backupCryptoService->decryptFile($inputFile, $tempPath, $passphrase, $filePermission);
                    $backupCryptoService->verifyGzipFile($tempPath);
                } finally {
                    if (is_file($tempPath)) {
                        @unlink($tempPath);
                    }
                }

                $this->info("暗号化バックアップの復号・gzip 整合性検証が完了しました: {$inputFile}");

                return self::SUCCESS;
            }

            $outputPath = is_string($outputOption) && trim($outputOption) !== ''
                ? trim($outputOption)
                : substr($inputFile, 0, -4);

            $backupCryptoService->decryptFile($inputFile, $outputPath, $passphrase, $filePermission);

            try {
                $backupCryptoService->verifyGzipFile($outputPath);
            } catch (Throwable $e) {
                @unlink($outputPath);
                throw $e;
            }

            $this->info("復号および gzip 検証が完了しました: {$outputPath}");

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->writeErrorMessage("[db:backup-decrypt ERROR] {$e->getMessage()}");

            return self::FAILURE;
        }
    }

    /**
     * 異常時メッセージを標準エラー出力へ書き出す
     */
    protected function writeErrorMessage(string $message): void
    {
        $output = $this->getOutput()->getOutput();
        if ($output instanceof ConsoleOutputInterface) {
            $output->getErrorOutput()->writeln($message);

            return;
        }

        $this->error($message);
    }
}
