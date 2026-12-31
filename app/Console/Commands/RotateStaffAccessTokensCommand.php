<?php

namespace App\Console\Commands;

use App\Actions\Staff\RotateStaffAccessTokensAction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RotateStaffAccessTokensCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'staff:rotate-tokens
        {--dry-run : DBを変更せず対象件数とスタッフIDのみ表示する}
        {--only-active : 稼働中スタッフのみを対象にする}
        {--staff-id=* : 特定のスタッフIDのみを対象にする（複数指定可）}
        {--silent-reissue : reissue_count を加算しない（初回本番切替向け）}
        {--force : 確認プロンプトをスキップする}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'スタッフの access_token を一括ローテーションする（新旧トークンは画面・ログへ出力しない）';

    /**
     * Execute the console command.
     */
    public function handle(RotateStaffAccessTokensAction $rotateAction): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $onlyActive = (bool) $this->option('only-active');
        $silentReissue = (bool) $this->option('silent-reissue');
        $rawStaffIds = (array) $this->option('staff-id');

        $staffIds = [];
        foreach ($rawStaffIds as $rawId) {
            if (! is_numeric($rawId) || (int) $rawId <= 0) {
                $this->error("不正な --staff-id が指定されました: {$rawId}");

                return self::FAILURE;
            }
            $staffIds[] = (int) $rawId;
        }
        $staffIds = array_values(array_unique($staffIds));

        if (! $dryRun && ! (bool) $this->option('force')) {
            $envLabel = app()->isProduction() ? '【本番環境】' : '【検証/開発環境】';
            $message = "{$envLabel} 対象スタッフの access_token を再発行します。既存のマイシフトURL・配布済みQRコードは即座に無効化されます。続行しますか？";
            if (! $this->confirm($message)) {
                $this->warn('処理をキャンセルしました。');

                return self::SUCCESS;
            }
        }

        $result = $rotateAction->execute(
            onlyActive: $onlyActive,
            staffIds: $staffIds !== [] ? $staffIds : null,
            dryRun: $dryRun,
            silentReissue: $silentReissue,
        );

        if ($result->dryRun) {
            $this->info("[DRY-RUN] ローテーション対象: {$result->targetedCount} 件（DBは変更されていません）");
            if ($result->rotatedStaffIds !== []) {
                $this->line('対象スタッフID: '.implode(', ', $result->rotatedStaffIds));
            }
        } else {
            Log::info('Staff access tokens rotated.', [
                'targeted_count' => $result->targetedCount,
                'rotated_count' => $result->rotatedCount,
                'staff_ids' => $result->rotatedStaffIds,
                'only_active' => $onlyActive,
                'silent_reissue' => $silentReissue,
                'existing_staff_cards_snapshots' => $result->existingStaffCardsSnapshotCount,
            ]);

            $this->info("トークンの一括ローテーションが完了しました（更新: {$result->rotatedCount} / 対象: {$result->targetedCount} 件）。");
            $this->line('モード: '.($result->silentReissue ? 'サイレント切替（reissue_count 据え置き）' : '通常再発行（reissue_count 加算）'));
        }

        if ($result->existingStaffCardsSnapshotCount > 0) {
            $this->warn(
                "注意: 確定PDFスナップショットに staff_cards（QR付き名札）が {$result->existingStaffCardsSnapshotCount} 件存在します。"
                .' 旧QRコードが無効化されているため、再生成・差し替えを行ってください。'
            );
        }

        return self::SUCCESS;
    }
}
