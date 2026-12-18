<?php

namespace App\Repositories\Eloquent;

use App\Models\ConeMapBar;
use App\Models\ConeMapBarricade;
use App\Models\ConeMapCone;
use App\Models\SiteMap;
use App\Repositories\Contracts\ConeMapRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class ConeMapRepository implements ConeMapRepositoryInterface
{
    #[Override]
    public function getCones(SiteMap $siteMap): Collection
    {
        return ConeMapCone::query()
            ->where('site_map_id', $siteMap->id)
            ->with(['equipment', 'weightEquipment'])
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function findConesByIds(SiteMap $siteMap, array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        return ConeMapCone::query()
            ->where('site_map_id', $siteMap->id)
            ->whereIn('id', $ids)
            ->get();
    }

    #[Override]
    public function findConeById(SiteMap $siteMap, int $id): ?ConeMapCone
    {
        return ConeMapCone::query()
            ->where('site_map_id', $siteMap->id)
            ->find($id);
    }

    #[Override]
    public function saveCone(ConeMapCone $cone): ConeMapCone
    {
        $cone->save();

        return $cone->fresh(['equipment', 'weightEquipment']) ?? $cone;
    }

    #[Override]
    public function deleteCone(ConeMapCone $cone): bool
    {
        return (bool) $cone->delete();
    }

    #[Override]
    public function getBars(SiteMap $siteMap): Collection
    {
        return ConeMapBar::query()
            ->where('site_map_id', $siteMap->id)
            ->with('equipment')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function findBarById(SiteMap $siteMap, int $id): ?ConeMapBar
    {
        return ConeMapBar::query()
            ->where('site_map_id', $siteMap->id)
            ->find($id);
    }

    #[Override]
    public function getBarsForCone(ConeMapCone $cone): Collection
    {
        return ConeMapBar::query()
            ->where(function ($query) use ($cone): void {
                $query->where('start_cone_id', $cone->id)
                    ->orWhere('end_cone_id', $cone->id);
            })
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function saveBar(ConeMapBar $bar): ConeMapBar
    {
        $bar->save();

        return $bar->fresh('equipment') ?? $bar;
    }

    #[Override]
    public function deleteBar(ConeMapBar $bar): bool
    {
        return (bool) $bar->delete();
    }

    #[Override]
    public function deleteBarsForCone(ConeMapCone $cone): int
    {
        return ConeMapBar::query()
            ->where('start_cone_id', $cone->id)
            ->orWhere('end_cone_id', $cone->id)
            ->delete();
    }

    #[Override]
    public function getBarricades(SiteMap $siteMap): Collection
    {
        return ConeMapBarricade::query()
            ->where('site_map_id', $siteMap->id)
            ->with('equipment')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function findBarricadesByIds(SiteMap $siteMap, array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        return ConeMapBarricade::query()
            ->where('site_map_id', $siteMap->id)
            ->whereIn('id', $ids)
            ->get();
    }

    #[Override]
    public function findBarricadeById(SiteMap $siteMap, int $id): ?ConeMapBarricade
    {
        return ConeMapBarricade::query()
            ->where('site_map_id', $siteMap->id)
            ->find($id);
    }

    #[Override]
    public function saveBarricade(ConeMapBarricade $barricade): ConeMapBarricade
    {
        $barricade->save();

        return $barricade->fresh('equipment') ?? $barricade;
    }

    #[Override]
    public function deleteBarricade(ConeMapBarricade $barricade): bool
    {
        return (bool) $barricade->delete();
    }

    #[Override]
    public function clearAll(SiteMap $siteMap): void
    {
        ConeMapBar::query()->where('site_map_id', $siteMap->id)->delete();
        ConeMapBarricade::query()->where('site_map_id', $siteMap->id)->delete();
        ConeMapCone::query()->where('site_map_id', $siteMap->id)->delete();
    }
}
