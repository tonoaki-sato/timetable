<?php

namespace App\Console\Commands;

use App\Support\SensitiveTokenMasker;
use Illuminate\Console\Command;
use Symfony\Component\Console\Output\ConsoleOutputInterface;

class SanitizeLogFileCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'security:sanitize-log
        {input : マスク対象のログファイルパス}
        {--output= : 出力先パス（省略時は標準出力）}
        {--mask-emails : メールアドレスも合わせてマスクする}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'アクセスログ・アプリログ内の /my/shift/* トークンや機微情報をマスクする';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $inputPath = (string) $this->argument('input');
        $outputOption = $this->option('output');
        $outputPath = is_string($outputOption) && trim($outputOption) !== '' ? trim($outputOption) : null;
        $maskEmails = (bool) $this->option('mask-emails');

        if (! is_file($inputPath) || ! is_readable($inputPath)) {
            $this->writeErrorMessage("[security:sanitize-log ERROR] 入力ファイルが存在しないか読み取れません: {$inputPath}");

            return self::FAILURE;
        }

        $inputHandle = fopen($inputPath, 'rb');
        if ($inputHandle === false) {
            $this->writeErrorMessage("[security:sanitize-log ERROR] 入力ファイルを開けませんでした: {$inputPath}");

            return self::FAILURE;
        }

        $outputHandle = null;
        if ($outputPath !== null) {
            $outputDir = dirname($outputPath);
            if (! is_dir($outputDir)) {
                @mkdir($outputDir, 0700, true);
            }

            $outputHandle = fopen($outputPath, 'wb');
            if ($outputHandle === false) {
                fclose($inputHandle);
                $this->writeErrorMessage("[security:sanitize-log ERROR] 出力ファイルを作成できませんでした: {$outputPath}");

                return self::FAILURE;
            }
        }

        $totalLines = 0;
        $maskedLines = 0;

        try {
            while (($line = fgets($inputHandle)) !== false) {
                $totalLines++;
                $sanitized = SensitiveTokenMasker::maskString($line, $maskEmails);
                if ($sanitized !== $line) {
                    $maskedLines++;
                }

                if ($outputHandle !== null) {
                    fwrite($outputHandle, $sanitized);
                } else {
                    $this->output->write($sanitized);
                }
            }
        } finally {
            fclose($inputHandle);
            if ($outputHandle !== null) {
                fclose($outputHandle);
            }
        }

        if ($outputPath !== null) {
            @chmod($outputPath, 0600);
            $this->info("ログのマスク処理が完了しました: {$outputPath}");
            $this->line("総行数: {$totalLines} / マスク行数: {$maskedLines}");
        }

        return self::SUCCESS;
    }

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
