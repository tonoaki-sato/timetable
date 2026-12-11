<?php

namespace App\Repositories\Eloquent;

use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use App\Repositories\Contracts\FestivalEditionEquipmentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class FestivalEditionEquipmentRepository implements FestivalEditionEquipmentRepositoryInterface
{
    #[Override]
    public function getMapByEquipmentId(FestivalEdition $edition): Collection
    {
        return FestivalEditionEquipment::query()
            ->where('festival_edition_id', $edition->id)
            ->get()
            ->keyBy('equipment_id');
    }

    #[Override]
    public function upsertForEdition(FestivalEdition $edition, int $equipmentId, array $attributes): FestivalEditionEquipment
    {
        return FestivalEditionEquipment::query()->updateOrCreate(
            [
                'festival_edition_id' => $edition->id,
                'equipment_id' => $equipmentId,
            ],
            $attributes
        );
    }

    #[Override]
    public function getCloneSourceEditions(int $excludeEditionId): Collection
    {
        return FestivalEdition::query()
            ->where('id', '!=', $excludeEditionId)
            ->whereHas('editionEquipments')
            ->orderedDesc()
            ->get();
    }
}
