<?php

namespace App\Console\Commands;

use App\Actions\Backup\BackupDatabaseAction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Throwable;

class BackupDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup
        {--connection= : 対象DB接続名（省略時は設定値またはデフォルト接続）}
        {--path= : 保存先ベースディレクトリ（省略時は config(backup.storage_path)）}
        {--monthly : 日付に関わらず月次バックアップも作成する}
        {--no-prune : 古い世代の自動削除をスキップする}
        {--silent-on-success : 正常終了時に標準出力へ何も出力しない（さくら CRON 用）}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '本番 MySQL/MariaDB データベースの圧縮・任意暗号化・世代管理バックアップを実行する';

    /**
     * Execute the console command.
     */
    public function handle(BackupDatabaseAction $backupDatabaseAction): int
    {
        $connectionOption = $this->option('connection');
        $pathOption = $this->option('path');
        $forceMonthly = (bool) $this->option('monthly');
        $prune = ! (bool) $this->option('no-prune');
        $silentOnSuccess = (bool) $this->option('silent-on-success');
        $logChannel = (string) config('backup.logging.channel', 'backup');

        try {
            $result = $backupDatabaseAction->execute(
                connectionName: is_string($connectionOption) && $connectionOption !== '' ? $connectionOption : null,
                storagePath: is_string($pathOption) && $pathOption !== '' ? $pathOption : null,
                forceMonthly: $forceMonthly,
                prune: $prune,
            );

            Log::channel($logChannel)->info('DB backup completed successfully.', [
                'connection' => $result->connectionName,
                'database' => $result->database,
                'daily_file' => $result->dailyFilePath,
                'monthly_file' => $result->monthlyFilePath,
                'size_bytes' => $result->fileSizeBytes,
                'sha256' => $result->sha256,
                'encrypted' => $result->encrypted,
                'pruned_daily' => $result->prunedDailyCount,
                'pruned_monthly' => $result->prunedMonthlyCount,
                'duration_seconds' => $result->durationSeconds,
            ]);

            if (! $silentOnSuccess) {
                $this->info('DBバックアップが完了しました。');
                $this->line("日次ファイル: {$result->dailyFilePath}");
                if ($result->monthlyFilePath !== null) {
                    $this->line("月次ファイル: {$result->monthlyFilePath}");
                }
                $this->line(sprintf(
                    'サイズ: %d bytes / 暗号化: %s / SHA-256: %s / 削除(日次:%d, 月次:%d) / 所要時間: %.3fs',
                    $result->fileSizeBytes,
                    $result->encrypted ? '有効' : '無効',
                    $result->sha256,
                    $result->prunedDailyCount,
                    $result->prunedMonthlyCount,
                    $result->durationSeconds,
                ));
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            Log::channel($logChannel)->error('DB backup failed.', [
                'error' => $e->getMessage(),
                'exception' => $e::class,
            ]);

            $this->writeErrorMessage("[db:backup ERROR] {$e->getMessage()}");

            return self::FAILURE;
        }
    }

    /**
     * 異常時メッセージを標準エラー出力へ書き出す（非コンソール出力テスト時は通常出力へフォールバック）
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
