<?php

namespace App\Repositories\Eloquent;

use App\Models\GozaFeeMaster;
use App\Models\GozaPricingSetting;
use App\Models\GozaRentalItem;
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
        return GozaRentalItem::query()
            ->with(['bundledRentalItem'])
            ->withCount('applicationEquipments')
            ->ordered()
            ->get();
    }

    #[Override]
    public function createRentalItem(array $data): GozaRentalItem
    {
        return GozaRentalItem::create($data)->load(['bundledRentalItem']);
    }

    #[Override]
    public function updateRentalItem(GozaRentalItem $rentalItem, array $data): GozaRentalItem
    {
        $rentalItem->update($data);

        return $rentalItem->fresh(['bundledRentalItem']);
    }

    #[Override]
    public function deleteRentalItem(GozaRentalItem $rentalItem): bool
    {
        return (bool) $rentalItem->delete();
    }

    #[Override]
    public function getAllPricingSettings(): Collection
    {
        return GozaPricingSetting::query()
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function updatePricingSetting(GozaPricingSetting $setting, array $data): GozaPricingSetting
    {
        $setting->update($data);

        return $setting->fresh();
    }
}
