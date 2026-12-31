<?php

namespace App\Repositories\Eloquent;

use App\Models\FeatureSetting;
use App\Repositories\Contracts\FeatureSettingRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class FeatureSettingRepository implements FeatureSettingRepositoryInterface
{
    /**
     * 機能キーによる設定取得（存在しない場合は初期作成）
     *
     * @param  array<string, mixed>  $defaultAttributes
     */
    #[Override]
    public function getOrCreate(string $featureKey, array $defaultAttributes = []): FeatureSetting
    {
        return FeatureSetting::firstOrCreate(
            ['feature_key' => $featureKey],
            array_merge([
                'name' => $featureKey,
                'is_enabled' => true,
            ], $defaultAttributes)
        );
    }

    /**
     * 機能キーによる設定更新
     *
     * @param  array<string, mixed>  $attributes
     */
    #[Override]
    public function updateByKey(string $featureKey, array $attributes): FeatureSetting
    {
        $setting = $this->getOrCreate($featureKey);
        $setting->update($attributes);

        return $setting->fresh();
    }

    /**
     * 全機能設定一覧の取得
     *
     * @return Collection<int, FeatureSetting>
     */
    #[Override]
    public function getAll(): Collection
    {
        return FeatureSetting::orderBy('name', 'asc')->get();
    }

    /**
     * 受付終了日時（closed_at）を過ぎた有効な機能設定を無効化し、件数を返す
     */
    #[Override]
    public function disableExpiredEnabledFeatures(CarbonInterface $now): int
    {
        $expired = FeatureSetting::query()
            ->where('is_enabled', true)
            ->whereNotNull('closed_at')
            ->where('closed_at', '<', $now)
            ->get();

        $count = 0;
        foreach ($expired as $setting) {
            $setting->update(['is_enabled' => false]);
            $count++;
        }

        return $count;
    }
}
