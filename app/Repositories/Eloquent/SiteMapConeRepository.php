<?php

namespace App\Repositories\Eloquent;

use App\Models\SiteMap;
use App\Models\SiteMapBarricade;
use App\Models\SiteMapCone;
use App\Models\SiteMapConeBar;
use App\Repositories\Contracts\SiteMapConeRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class SiteMapConeRepository implements SiteMapConeRepositoryInterface
{
    #[Override]
    public function getCones(SiteMap $siteMap): Collection
    {
        return SiteMapCone::query()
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

        return SiteMapCone::query()
            ->where('site_map_id', $siteMap->id)
            ->whereIn('id', $ids)
            ->get();
    }

    #[Override]
    public function findConeById(SiteMap $siteMap, int $id): ?SiteMapCone
    {
        return SiteMapCone::query()
            ->where('site_map_id', $siteMap->id)
            ->find($id);
    }

    #[Override]
    public function saveCone(SiteMapCone $cone): SiteMapCone
    {
        $cone->save();

        return $cone->fresh(['equipment', 'weightEquipment']) ?? $cone;
    }

    #[Override]
    public function deleteCone(SiteMapCone $cone): bool
    {
        return (bool) $cone->delete();
    }

    #[Override]
    public function getBars(SiteMap $siteMap): Collection
    {
        return SiteMapConeBar::query()
            ->where('site_map_id', $siteMap->id)
            ->with('equipment')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function getBarsForCone(SiteMapCone $cone): Collection
    {
        return SiteMapConeBar::query()
            ->where(function ($query) use ($cone): void {
                $query->where('start_cone_id', $cone->id)
                    ->orWhere('end_cone_id', $cone->id);
            })
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function saveBar(SiteMapConeBar $bar): SiteMapConeBar
    {
        $bar->save();

        return $bar->fresh('equipment') ?? $bar;
    }

    #[Override]
    public function deleteBar(SiteMapConeBar $bar): bool
    {
        return (bool) $bar->delete();
    }

    #[Override]
    public function deleteBarsForCone(SiteMapCone $cone): int
    {
        return SiteMapConeBar::query()
            ->where('start_cone_id', $cone->id)
            ->orWhere('end_cone_id', $cone->id)
            ->delete();
    }

    #[Override]
    public function getBarricades(SiteMap $siteMap): Collection
    {
        return SiteMapBarricade::query()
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

        return SiteMapBarricade::query()
            ->where('site_map_id', $siteMap->id)
            ->whereIn('id', $ids)
            ->get();
    }

    #[Override]
    public function findBarricadeById(SiteMap $siteMap, int $id): ?SiteMapBarricade
    {
        return SiteMapBarricade::query()
            ->where('site_map_id', $siteMap->id)
            ->find($id);
    }

    #[Override]
    public function saveBarricade(SiteMapBarricade $barricade): SiteMapBarricade
    {
        $barricade->save();

        return $barricade->fresh('equipment') ?? $barricade;
    }

    #[Override]
    public function deleteBarricade(SiteMapBarricade $barricade): bool
    {
        return (bool) $barricade->delete();
    }

    #[Override]
    public function clearAll(SiteMap $siteMap): void
    {
        SiteMapConeBar::query()->where('site_map_id', $siteMap->id)->delete();
        SiteMapBarricade::query()->where('site_map_id', $siteMap->id)->delete();
        SiteMapCone::query()->where('site_map_id', $siteMap->id)->delete();
    }
}
