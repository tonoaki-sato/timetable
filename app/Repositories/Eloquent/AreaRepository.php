<?php

namespace App\Repositories\Eloquent;

use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\AreaRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Override;

class AreaRepository implements AreaRepositoryInterface
{
    #[Override]
    public function getAllWithCountsAndLocation(): Collection
    {
        return Area::query()
            ->with(['location.type'])
            ->withCount(['boothFacilityMasters'])
            ->addSelect([
                'festival_editions_count' => BoothFacilityMaster::query()
                    ->selectRaw('COUNT(DISTINCT festival_edition_id)')
                    ->whereColumn('booth_facility_masters.area_id', 'areas.id'),
            ])
            ->ordered()
            ->get();
    }

    #[Override]
    public function getActiveOrdered(): Collection
    {
        return Area::active()->ordered()->get();
    }

    #[Override]
    public function getForFestivalEdition(FestivalEdition $edition, bool $withScopedMasters = false): Collection
    {
        $query = Area::query()
            ->where(function (Builder $q) use ($edition): void {
                $q->where('is_active', true)
                    ->orWhereExists(function ($sub) use ($edition): void {
                        $sub->selectRaw('1')
                            ->from('booth_facility_masters')
                            ->whereColumn('booth_facility_masters.area_id', 'areas.id')
                            ->where('booth_facility_masters.festival_edition_id', $edition->id);
                    });
            })
            ->ordered();

        if ($withScopedMasters) {
            $query->with([
                'location',
                'boothFacilityMasters' => function ($q) use ($edition): void {
                    $q->where('festival_edition_id', $edition->id)
                        ->with('vendor')
                        ->orderBy('code', 'asc');
                },
            ]);
        }

        return $query->get();
    }

    #[Override]
    public function findById(int $id): ?Area
    {
        return Area::find($id);
    }

    #[Override]
    public function getMaxDisplayOrder(): int
    {
        return (int) (Area::max('display_order') ?? 0);
    }

    #[Override]
    public function create(array $attributes): Area
    {
        return Area::create($attributes)->fresh(['location.type']);
    }

    #[Override]
    public function update(Area $area, array $attributes): Area
    {
        $area->update($attributes);

        return $area->fresh(['location.type']);
    }

    #[Override]
    public function delete(Area $area): bool
    {
        return (bool) $area->delete();
    }

    #[Override]
    public function countMasters(Area $area): int
    {
        return $area->boothFacilityMasters()->count();
    }

    #[Override]
    public function reorder(array $areaIds): void
    {
        $cleanIds = array_values(array_unique(array_map('intval', $areaIds)));
        if ($cleanIds === []) {
            return;
        }

        $cases = [];
        $order = 10;
        foreach ($cleanIds as $id) {
            $cases[] = "WHEN {$id} THEN {$order}";
            $order += 10;
        }
        $caseSql = 'CASE id '.implode(' ', $cases).' ELSE display_order END';

        DB::transaction(function () use ($cleanIds, $caseSql): void {
            Area::whereIn('id', $cleanIds)->update([
                'display_order' => DB::raw($caseSql),
            ]);
        });
    }
}
