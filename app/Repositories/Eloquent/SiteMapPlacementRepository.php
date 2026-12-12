<?php

namespace App\Repositories\Eloquent;

use App\Models\SiteBaseMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class SiteMapPlacementRepository implements SiteMapPlacementRepositoryInterface
{
    /**
     * @var list<string>
     */
    private const array PLACEMENT_RELATIONS = [
        'siteBaseMap',
        'boothFacilityMaster.area',
        'boothFacilityMaster.vendor',
        'boothFacilityMaster.gozaBoothAssignment.gozaApplication.equipments.rentalItem.equipment',
    ];

    #[Override]
    public function getForTimetableAndBaseMap(Timetable $timetable, SiteBaseMap $siteBaseMap): Collection
    {
        $sorted = SiteMapPlacement::query()
            ->join('booth_facility_masters', 'booth_facility_masters.id', '=', 'site_map_placements.booth_facility_master_id')
            ->where('booth_facility_masters.timetable_id', $timetable->id)
            ->where('site_map_placements.site_base_map_id', $siteBaseMap->id)
            ->select('site_map_placements.*')
            ->with(self::PLACEMENT_RELATIONS)
            ->orderBy('site_map_placements.id', 'asc')
            ->get()
            ->sortBy(static fn (SiteMapPlacement $p): array => [$p->presenter()->zIndex(), $p->id]);

        return new Collection($sorted->all());
    }

    #[Override]
    public function findByIds(Timetable $timetable, SiteBaseMap $siteBaseMap, array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        return SiteMapPlacement::query()
            ->join('booth_facility_masters', 'booth_facility_masters.id', '=', 'site_map_placements.booth_facility_master_id')
            ->where('booth_facility_masters.timetable_id', $timetable->id)
            ->where('site_map_placements.site_base_map_id', $siteBaseMap->id)
            ->whereIn('site_map_placements.id', $ids)
            ->select('site_map_placements.*')
            ->get();
    }

    #[Override]
    public function save(SiteMapPlacement $placement, bool $withRelations = true): SiteMapPlacement
    {
        $placement->save();

        if (! $withRelations) {
            return $placement;
        }

        return $placement->load(self::PLACEMENT_RELATIONS);
    }

    #[Override]
    public function delete(SiteMapPlacement $placement): bool
    {
        return (bool) $placement->delete();
    }

    #[Override]
    public function clear(Timetable $timetable, SiteBaseMap $siteBaseMap): bool
    {
        SiteMapPlacement::query()
            ->where('site_base_map_id', $siteBaseMap->id)
            ->whereHas('boothFacilityMaster', static fn ($q) => $q->where('timetable_id', $timetable->id))
            ->delete();

        return true;
    }

    #[Override]
    public function countUsingBaseMap(SiteBaseMap $siteBaseMap): int
    {
        return $siteBaseMap->placements()->count();
    }

    #[Override]
    public function existsForBaseMapAndMaster(int $siteBaseMapId, int $masterId): bool
    {
        return SiteMapPlacement::query()
            ->where('site_base_map_id', $siteBaseMapId)
            ->where('booth_facility_master_id', $masterId)
            ->exists();
    }
}
