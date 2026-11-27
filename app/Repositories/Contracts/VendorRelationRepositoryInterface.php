<?php

namespace App\Repositories\Contracts;

use App\Models\VendorRelation;

interface VendorRelationRepositoryInterface
{
    /**
     * 出店者間の相性・配置関係を作成または更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function upsertPair(int $vendorId, int $relatedVendorId, array $attributes): VendorRelation;

    /**
     * 相性・配置関係を削除
     */
    public function delete(VendorRelation $relation): bool;
}
