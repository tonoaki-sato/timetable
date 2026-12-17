<?php

namespace App\Repositories\Eloquent;

use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class SiteMapPlacementRepository implements SiteMapPlacementRepositoryInterface
{
    /**
     * @var list<string>
     */
    private const array PLACEMENT_RELATIONS = [
        'siteMap',
        'boothFacilityMaster.area',
        'boothFacilityMaster.vendor',
        'boothFacilityMaster.festivalEdition',
        'boothFacilityMaster.gozaBoothAssignment.gozaApplication.equipments.rentalItem.equipment',
    ];

    #[Override]
    public function getForSiteMap(SiteMap $siteMap): Collection
    {
        $sorted = SiteMapPlacement::query()
            ->where('site_map_id', $siteMap->id)
            ->with(self::PLACEMENT_RELATIONS)
            ->orderBy('id', 'asc')
            ->get()
            ->sortBy(static fn (SiteMapPlacement $p): array => [$p->presenter()->zIndex(), $p->id]);

        return new Collection($sorted->all());
    }

    #[Override]
    public function findByIds(SiteMap $siteMap, array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        return SiteMapPlacement::query()
            ->where('site_map_id', $siteMap->id)
            ->whereIn('id', $ids)
            ->get();
    }

    #[Override]
    public function findForSiteMap(SiteMap $siteMap, int $placementId): ?SiteMapPlacement
    {
        return SiteMapPlacement::query()
            ->where('site_map_id', $siteMap->id)
            ->find($placementId);
    }

    #[Override]
    public function findForSiteMapAndMaster(SiteMap $siteMap, int $masterId): ?SiteMapPlacement
    {
        return SiteMapPlacement::query()
            ->where('site_map_id', $siteMap->id)
            ->where('booth_facility_master_id', $masterId)
            ->first();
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
    public function clearForSiteMap(SiteMap $siteMap): bool
    {
        SiteMapPlacement::query()
            ->where('site_map_id', $siteMap->id)
            ->delete();

        return true;
    }

    #[Override]
    public function existsForSiteMapAndMaster(int $siteMapId, int $masterId): bool
    {
        return SiteMapPlacement::query()
            ->where('site_map_id', $siteMapId)
            ->where('booth_facility_master_id', $masterId)
            ->exists();
    }
}
