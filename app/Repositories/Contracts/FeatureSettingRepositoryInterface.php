<?php

namespace App\Repositories\Contracts;

use App\Models\FeatureSetting;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

interface FeatureSettingRepositoryInterface
{
    /**
     * 機能キーによる設定取得（存在しない場合は初期作成）
     *
     * @param  array<string, mixed>  $defaultAttributes
     */
    public function getOrCreate(string $featureKey, array $defaultAttributes = []): FeatureSetting;

    /**
     * 機能キーによる設定更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateByKey(string $featureKey, array $attributes): FeatureSetting;

    /**
     * 全機能設定一覧の取得
     *
     * @return Collection<int, FeatureSetting>
     */
    public function getAll(): Collection;

    /**
     * 受付終了日時（closed_at）を過ぎた有効な機能設定を無効化し、件数を返す
     */
    public function disableExpiredEnabledFeatures(CarbonInterface $now): int;
}
