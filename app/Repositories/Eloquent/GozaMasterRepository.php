<?php

namespace App\Repositories\Eloquent;

use App\Models\GozaFeeMaster;
use App\Models\GozaItem;
use App\Repositories\Contracts\GozaMasterRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class GozaMasterRepository implements GozaMasterRepositoryInterface
{
    #[Override]
    public function getAllFeeMasters(): Collection
    {
        return GozaFeeMaster::query()
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function updateFeeMaster(GozaFeeMaster $feeMaster, array $data): GozaFeeMaster
    {
        $feeMaster->update($data);

        return $feeMaster->fresh();
    }

    #[Override]
    public function getAllRentalItems(): Collection
    {
        return GozaItem::query()
            ->with(['bundledRentalItem'])
            ->withCount(['applicationEquipments', 'dayItemSales'])
            ->ordered()
            ->get();
    }

    #[Override]
    public function createRentalItem(array $data): GozaItem
    {
        return GozaItem::create($data)->load(['bundledRentalItem']);
    }

    #[Override]
    public function updateRentalItem(GozaItem $rentalItem, array $data): GozaItem
    {
        $rentalItem->update($data);

        return $rentalItem->fresh(['bundledRentalItem']);
    }

    #[Override]
    public function deleteRentalItem(GozaItem $rentalItem): bool
    {
        return (bool) $rentalItem->delete();
    }
}
