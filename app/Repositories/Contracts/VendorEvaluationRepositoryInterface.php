<?php

namespace App\Repositories\Contracts;

use App\Models\VendorEvaluation;
use Illuminate\Database\Eloquent\Collection;

interface VendorEvaluationRepositoryInterface
{
    /**
     * 指定開催回の出店者評価一覧を vendor_id キーで取得
     *
     * @return Collection<int, VendorEvaluation>
     */
    public function getForEditionKeyedByVendor(int $festivalEditionId): Collection;

    /**
     * 開催回別の出店者評価を作成または更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function upsertForEdition(int $vendorId, int $festivalEditionId, array $attributes): VendorEvaluation;

    /**
     * 評価を削除
     */
    public function delete(VendorEvaluation $evaluation): bool;
}
