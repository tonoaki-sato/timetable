<?php

namespace App\Console\Commands;

use App\Services\FeatureSettingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CloseExpiredFeatureSettingsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'feature:close-expired
        {--silent-on-success : 正常終了時に出力を抑止（CRON用）}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '受付終了日時（closed_at）を過ぎた有効な機能設定を自動的に無効化する';

    /**
     * Execute the console command.
     */
    public function handle(FeatureSettingService $featureSettingService): int
    {
        $closedCount = $featureSettingService->closeExpiredFeatures();

        if ($closedCount > 0) {
            Log::info('Expired feature settings closed automatically.', [
                'closed_count' => $closedCount,
            ]);
        }

        if (! (bool) $this->option('silent-on-success')) {
            $this->info("期限切れ機能設定の自動停止処理が完了しました（停止件数: {$closedCount}）。");
        }

        return self::SUCCESS;
    }
}
