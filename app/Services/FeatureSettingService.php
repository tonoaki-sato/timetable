<?php

namespace App\Services;

use App\Models\FeatureSetting;
use App\Repositories\Contracts\FeatureSettingRepositoryInterface;
use App\Support\NavigationCache;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DomainException;

class FeatureSettingService
{
    public function __construct(
        protected FeatureSettingRepositoryInterface $featureSettingRepository,
        protected NavigationCache $navigationCache,
    ) {}

    /**
     * 機能設定の取得（存在しない場合は作成）
     *
     * @param  array<string, mixed>  $defaultAttributes
     */
    public function getFeature(string $featureKey, array $defaultAttributes = []): FeatureSetting
    {
        if ($defaultAttributes !== []) {
            return $this->featureSettingRepository->getOrCreate($featureKey, $defaultAttributes);
        }

        return $this->navigationCache->getFeatureSetting(
            $featureKey,
            fn (): FeatureSetting => $this->featureSettingRepository->getOrCreate($featureKey)
        );
    }

    /**
     * 指定した機能が現在利用可能（オープン）かどうかを判定
     */
    public function isFeatureOpen(string $featureKey, ?CarbonInterface $now = null): bool
    {
        $feature = $this->getFeature($featureKey);

        return $feature->isOpen($now);
    }

    /**
     * 機能の利用可能状態・ステータスラベル・案内メッセージのセットを取得
     *
     * @return array{
     *     isOpen: bool,
     *     status: string,
     *     label: string,
     *     message: string,
     *     feature: FeatureSetting
     * }
     */
    public function getFeatureStatus(string $featureKey, ?CarbonInterface $now = null): array
    {
        $feature = $this->getFeature($featureKey);

        return [
            'isOpen' => $feature->isOpen($now),
            'status' => $feature->getStatus($now),
            'label' => $feature->presenter()->statusLabel($now),
            'message' => $feature->presenter()->closedMessage($now),
            'feature' => $feature,
        ];
    }

    /**
     * 機能設定の更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updateFeature(string $featureKey, array $data): FeatureSetting
    {
        return $this->featureSettingRepository->updateByKey($featureKey, $data);
    }

    /**
     * 機能の即時有効/無効切り替え（トグル）
     *
     * @throws DomainException
     */
    public function toggleFeature(string $featureKey): FeatureSetting
    {
        $feature = $this->getFeature($featureKey);

        if (! $feature->is_enabled && $featureKey === FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION) {
            $now = Carbon::now('Asia/Tokyo');
            $closedAt = $feature->closed_at?->timezone('Asia/Tokyo');

            if ($closedAt === null || $closedAt->lte($now)) {
                throw new DomainException('スタッフセルフ登録を開始するには、受付設定から終了日時（未来の日時）を指定してください。');
            }

            $maxWindowDays = max(1, (int) config('security.self_registration.max_window_days', 30));
            $windowStart = $feature->opened_at?->timezone('Asia/Tokyo') ?? $now;
            if ($closedAt->gt($windowStart->copy()->addDays($maxWindowDays))) {
                throw new DomainException("スタッフセルフ登録の受付終了日時は開始日時から {$maxWindowDays} 日以内に設定してください。");
            }
        }

        return $this->featureSettingRepository->updateByKey($featureKey, [
            'is_enabled' => ! $feature->is_enabled,
        ]);
    }

    /**
     * 受付終了日時（closed_at）を過ぎた有効な機能設定を自動停止する
     */
    public function closeExpiredFeatures(?CarbonInterface $now = null): int
    {
        return $this->featureSettingRepository->disableExpiredEnabledFeatures(
            $now ?? Carbon::now('Asia/Tokyo')
        );
    }
}
