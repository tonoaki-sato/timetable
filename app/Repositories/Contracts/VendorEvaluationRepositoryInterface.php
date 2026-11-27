<?php

namespace App\Repositories\Contracts;

use App\Models\VendorEvaluation;

interface VendorEvaluationRepositoryInterface
{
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
