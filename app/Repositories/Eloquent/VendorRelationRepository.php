<?php

namespace App\Repositories\Eloquent;

use App\Models\VendorRelation;
use App\Repositories\Contracts\VendorRelationRepositoryInterface;
use Override;

class VendorRelationRepository implements VendorRelationRepositoryInterface
{
    #[Override]
    public function upsertPair(int $vendorId, int $relatedVendorId, array $attributes): VendorRelation
    {
        return VendorRelation::updateOrCreate(
            [
                'vendor_id' => $vendorId,
                'related_vendor_id' => $relatedVendorId,
            ],
            $attributes
        )->load('relatedVendor');
    }

    #[Override]
    public function delete(VendorRelation $relation): bool
    {
        return (bool) $relation->delete();
    }
}
