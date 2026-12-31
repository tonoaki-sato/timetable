<?php

namespace App\Console\Commands;

use App\DTOs\Security\SecurityCheckItemDTO;
use App\Services\Security\ProductionSecurityAuditService;
use Illuminate\Console\Command;

class CheckProductionSecurityCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'security:check-production
        {--json : JSON形式で診断結果を出力する}
        {--strict : WARN項目が存在する場合も終了コード1を返す}
        {--allow-local-env-perms : ローカル開発用に .env 0644 を WARN として許容する}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '本番セキュリティ設定・パーミッション・Webセルフ登録状態を自動診断する';

    /**
     * Execute the console command.
     */
    public function handle(ProductionSecurityAuditService $auditService): int
    {
        $items = $auditService->audit(
            allowLocalEnvPermissions: (bool) $this->option('allow-local-env-perms'),
        );

        $failCount = 0;
        $warnCount = 0;
        $passCount = 0;

        foreach ($items as $item) {
            if ($item->status === 'fail') {
                $failCount++;
            } elseif ($item->status === 'warn') {
                $warnCount++;
            } else {
                $passCount++;
            }
        }

        if ((bool) $this->option('json')) {
            $payload = [
                'summary' => [
                    'pass' => $passCount,
                    'warn' => $warnCount,
                    'fail' => $failCount,
                ],
                'items' => array_map(
                    static fn (SecurityCheckItemDTO $item): array => $item->toArray(),
                    $items,
                ),
            ];
            $this->line((string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        } else {
            $rows = array_map(
                static fn (SecurityCheckItemDTO $item): array => [
                    strtoupper($item->status),
                    $item->code,
                    $item->label,
                    $item->actual,
                    $item->expected,
                ],
                $items,
            );
            $this->table(['Status', 'Code', 'Check', 'Actual', 'Expected'], $rows);

            foreach ($items as $item) {
                if ($item->status !== 'pass') {
                    $prefix = $item->status === 'fail' ? '[FAIL]' : '[WARN]';
                    $this->line("{$prefix} {$item->code}: {$item->remediation}");
                }
            }

            $this->newLine();
            $this->info("サマリー: PASS={$passCount} / WARN={$warnCount} / FAIL={$failCount}");
        }

        $shouldFail = $failCount > 0 || ((bool) $this->option('strict') && $warnCount > 0);

        return $shouldFail ? self::FAILURE : self::SUCCESS;
    }
}
