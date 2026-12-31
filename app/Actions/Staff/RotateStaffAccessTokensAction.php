<?php

namespace App\Actions\Staff;

use App\DTOs\Staff\TokenRotationResultDTO;
use App\Enums\PdfReportKey;
use App\Models\Staff;
use App\Repositories\Contracts\EditionPdfSnapshotRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RotateStaffAccessTokensAction
{
    public function __construct(
        protected StaffRepositoryInterface $staffRepository,
        protected EditionPdfSnapshotRepositoryInterface $snapshotRepository,
    ) {}

    /**
     * 対象スタッフの access_token を一括ローテーションする（トークン本体は返却・記録しない）
     *
     * @param  list<int>|null  $staffIds
     */
    public function execute(
        bool $onlyActive = false,
        ?array $staffIds = null,
        bool $dryRun = false,
        bool $silentReissue = false,
    ): TokenRotationResultDTO {
        $executedAt = CarbonImmutable::now();
        $targets = $this->staffRepository->getForTokenRotation($onlyActive, $staffIds);
        $targetIds = $targets
            ->map(static fn (Staff $staff): int => (int) $staff->id)
            ->values()
            ->all();

        $snapshotCount = $this->snapshotRepository->countByReportKey(PdfReportKey::StaffCards);

        if ($dryRun || $targets->isEmpty()) {
            return new TokenRotationResultDTO(
                targetedCount: $targets->count(),
                rotatedCount: 0,
                skippedCount: $targets->count(),
                dryRun: $dryRun,
                silentReissue: $silentReissue,
                rotatedStaffIds: $targetIds,
                existingStaffCardsSnapshotCount: $snapshotCount,
                executedAt: $executedAt,
            );
        }

        $rotatedIds = [];
        $usedTokens = [];

        DB::transaction(function () use ($targets, $silentReissue, $executedAt, &$rotatedIds, &$usedTokens): void {
            foreach ($targets as $staff) {
                $oldToken = (string) $staff->access_token;
                $newToken = $this->generateUniqueToken($oldToken, $usedTokens);
                $usedTokens[$newToken] = true;

                $attributes = [
                    'access_token' => $newToken,
                    'token_reissued_at' => $executedAt,
                ];

                if (! $silentReissue) {
                    $attributes['reissue_count'] = ((int) $staff->reissue_count) + 1;
                }

                $this->staffRepository->update($staff, $attributes);
                $rotatedIds[] = (int) $staff->id;
            }
        });

        return new TokenRotationResultDTO(
            targetedCount: $targets->count(),
            rotatedCount: count($rotatedIds),
            skippedCount: max(0, $targets->count() - count($rotatedIds)),
            dryRun: false,
            silentReissue: $silentReissue,
            rotatedStaffIds: $rotatedIds,
            existingStaffCardsSnapshotCount: $snapshotCount,
            executedAt: $executedAt,
        );
    }

    /**
     * 旧トークン・バッチ内生成済みトークン・DB内既存トークンと重複しないランダムトークンを生成
     *
     * @param  array<string, true>  $usedTokens
     */
    private function generateUniqueToken(string $oldToken, array $usedTokens): string
    {
        do {
            $candidate = Str::random(32);
        } while (
            $candidate === $oldToken
            || isset($usedTokens[$candidate])
            || $this->staffRepository->existsByAccessToken($candidate)
        );

        return $candidate;
    }
}
