<?php

namespace App\Services\Backup;

use App\DTOs\Backup\DatabaseConnectionConfigDTO;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * mysqldump 実行および安全な一時オプションファイル管理サービス
 */
class MysqlDumpService
{
    /**
     * mysqldump 実行ファイルのパスを解決する（さくら FreeBSD の /usr/local/bin を優先）
     */
    public function resolveBinary(?string $configuredBinary = null): string
    {
        if ($configuredBinary !== null && trim($configuredBinary) !== '') {
            return trim($configuredBinary);
        }

        $candidates = [
            '/usr/local/bin/mysqldump',
            '/usr/bin/mysqldump',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_executable($candidate)) {
                return $candidate;
            }
        }

        return 'mysqldump';
    }

    /**
     * 指定された接続設定で SQL ダンプをファイルへ出力する
     */
    public function dumpToFile(
        DatabaseConnectionConfigDTO $connection,
        string $outputSqlPath,
        ?string $binaryOverride = null,
        int $timeoutSeconds = 300,
    ): void {
        $binary = $this->resolveBinary($binaryOverride);
        $optionsFilePath = $outputSqlPath.'.my.cnf';

        $this->writeOptionsFile($optionsFilePath, $connection);

        try {
            $supportedFlags = $this->detectOptionalFlags($binary);
            $arguments = $this->buildArguments($binary, $optionsFilePath, $connection, $outputSqlPath, $supportedFlags);

            $result = Process::timeout($timeoutSeconds)->run($arguments);

            if (! $result->successful()) {
                $errorDetail = trim($result->errorOutput());
                if ($errorDetail === '') {
                    $errorDetail = trim($result->output());
                }
                if ($connection->password !== '') {
                    $errorDetail = str_replace($connection->password, '********', $errorDetail);
                }

                throw new RuntimeException(
                    "mysqldump が終了コード {$result->exitCode()} で失敗しました: {$errorDetail}"
                );
            }

            $this->validateDumpOutput($outputSqlPath);
        } finally {
            $this->securelyDeleteFile($optionsFilePath);
        }
    }

    /**
     * クライアントの --help 出力から環境依存オプションの対応有無を判定する
     *
     * @return array{column_statistics: bool, set_gtid_purged: bool}
     */
    protected function detectOptionalFlags(string $binary): array
    {
        $helpResult = Process::timeout(30)->run([$binary, '--help']);
        $helpOutput = $helpResult->output()."\n".$helpResult->errorOutput();

        return [
            'column_statistics' => str_contains($helpOutput, '--column-statistics'),
            'set_gtid_purged' => str_contains($helpOutput, '--set-gtid-purged'),
        ];
    }

    /**
     * mysqldump コマンド引数配列を構築する（--defaults-extra-file は先頭固定）
     *
     * @param  array{column_statistics: bool, set_gtid_purged: bool}  $supportedFlags
     * @return list<string>
     */
    protected function buildArguments(
        string $binary,
        string $optionsFilePath,
        DatabaseConnectionConfigDTO $connection,
        string $outputSqlPath,
        array $supportedFlags,
    ): array {
        $arguments = [
            $binary,
            "--defaults-extra-file={$optionsFilePath}",
            '--single-transaction',
            '--quick',
            '--no-tablespaces',
            '--hex-blob',
            "--default-character-set={$connection->charset}",
        ];

        if ($supportedFlags['column_statistics']) {
            $arguments[] = '--column-statistics=0';
        }

        if ($supportedFlags['set_gtid_purged']) {
            $arguments[] = '--set-gtid-purged=OFF';
        }

        $arguments[] = "--result-file={$outputSqlPath}";
        $arguments[] = $connection->database;

        return $arguments;
    }

    /**
     * 認証情報を記載した 0600 パーミッションの一時オプションファイルを作成する
     */
    protected function writeOptionsFile(string $optionsFilePath, DatabaseConnectionConfigDTO $connection): void
    {
        $filePermission = (int) config('backup.permissions.file', 0600);

        if (! @touch($optionsFilePath)) {
            throw new RuntimeException("一時オプションファイルを作成できませんでした: {$optionsFilePath}");
        }

        if (! @chmod($optionsFilePath, $filePermission)) {
            @unlink($optionsFilePath);
            throw new RuntimeException("一時オプションファイルの権限設定に失敗しました: {$optionsFilePath}");
        }

        $lines = [
            '[client]',
            'host='.$this->escapeIniValue($connection->host),
            'port='.$connection->port,
            'user='.$this->escapeIniValue($connection->username),
            'password='.$this->escapeIniValue($connection->password),
        ];

        if ($connection->unixSocket !== '') {
            $lines[] = 'socket='.$this->escapeIniValue($connection->unixSocket);
        }

        $content = implode("\n", $lines)."\n";

        $written = @file_put_contents($optionsFilePath, $content, LOCK_EX);
        if ($written === false) {
            $this->securelyDeleteFile($optionsFilePath);
            throw new RuntimeException("一時オプションファイルの書き込みに失敗しました: {$optionsFilePath}");
        }

        @chmod($optionsFilePath, $filePermission);
    }

    /**
     * MySQL オプションファイル（.cnf）向けに特殊文字をエスケープする
     */
    protected function escapeIniValue(string $value): string
    {
        $escaped = str_replace(
            ['\\', '"', "\r", "\n"],
            ['\\\\', '\\"', '\\r', '\\n'],
            $value,
        );

        return '"'.$escaped.'"';
    }

    /**
     * 出力された SQL ダンプが非空かつ完了マーカーを持つことを確認する
     */
    protected function validateDumpOutput(string $outputSqlPath): void
    {
        clearstatcache(true, $outputSqlPath);

        if (! is_file($outputSqlPath)) {
            throw new RuntimeException('mysqldump の出力ファイルが生成されませんでした。');
        }

        $fileSize = filesize($outputSqlPath);
        if ($fileSize === false || $fileSize <= 0) {
            throw new RuntimeException('mysqldump の出力ファイルが空（0バイト）です。');
        }

        $handle = @fopen($outputSqlPath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('mysqldump の出力ファイルを検証用に開けませんでした。');
        }

        try {
            $tailLength = min(4096, $fileSize);
            fseek($handle, -$tailLength, SEEK_END);
            $tail = fread($handle, $tailLength);
        } finally {
            fclose($handle);
        }

        if ($tail === false || ! str_contains($tail, '-- Dump completed')) {
            throw new RuntimeException('mysqldump の出力末尾に完了マーカー（-- Dump completed）が見つかりません。');
        }
    }

    /**
     * 一時ファイルをゼロ上書きした上で削除する
     */
    protected function securelyDeleteFile(string $filePath): void
    {
        if (! is_file($filePath)) {
            return;
        }

        $fileSize = filesize($filePath);
        if ($fileSize !== false && $fileSize > 0) {
            $handle = @fopen($filePath, 'r+b');
            if ($handle !== false) {
                $zeros = str_repeat("\0", min($fileSize, 4096));
                $remaining = $fileSize;
                while ($remaining > 0) {
                    $chunkLength = min($remaining, strlen($zeros));
                    fwrite($handle, $chunkLength === strlen($zeros) ? $zeros : substr($zeros, 0, $chunkLength));
                    $remaining -= $chunkLength;
                }
                fflush($handle);
                fclose($handle);
            }
        }

        @unlink($filePath);
    }
}
