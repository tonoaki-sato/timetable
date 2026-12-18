<?php

namespace App\Repositories\Eloquent;

use App\DTOs\SiteMap\SiteMapFilterDTO;
use App\Enums\SiteMapType;
use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Repositories\Contracts\SiteMapRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class SiteMapRepository implements SiteMapRepositoryInterface
{
    #[Override]
    public function listFiltered(SiteMapFilterDTO $filter): Collection
    {
        return SiteMap::query()
            ->with(['festivalEdition', 'siteBaseMap', 'createdBy', 'updatedBy'])
            ->withCount([
                'placements',
                'coneMapCones',
                'coneMapBars',
                'coneMapBarricades',
                'coneMapCallouts',
                'logisticsRoutes',
                'logisticsPoints',
                'logisticsCallouts',
            ])
            ->when(
                $filter->festivalEditionId !== null,
                static fn ($q) => $q->where('festival_edition_id', $filter->festivalEditionId)
            )
            ->when(
                $filter->mapType !== null,
                static fn ($q) => $q->where('map_type', $filter->mapType)
            )
            ->orderByDesc('festival_edition_id')
            ->orderBy('map_type')
            ->orderByDesc('id')
            ->get();
    }

    #[Override]
    public function findWithRelations(int $id): ?SiteMap
    {
        return SiteMap::query()
            ->with(['festivalEdition', 'siteBaseMap', 'createdBy', 'updatedBy'])
            ->find($id);
    }

    #[Override]
    public function create(array $data): SiteMap
    {
        return SiteMap::create($data)->fresh(['festivalEdition', 'siteBaseMap']);
    }

    #[Override]
    public function update(SiteMap $siteMap, array $data): SiteMap
    {
        $siteMap->fill($data);
        $siteMap->save();

        return $siteMap->fresh(['festivalEdition', 'siteBaseMap']);
    }

    #[Override]
    public function delete(SiteMap $siteMap): bool
    {
        return (bool) $siteMap->delete();
    }

    #[Override]
    public function findLatestForEditionAndType(int $festivalEditionId, SiteMapType $type): ?SiteMap
    {
        return SiteMap::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->where('map_type', $type->value)
            ->orderByDesc('id')
            ->first();
    }

    #[Override]
    public function getForEditionAndType(FestivalEdition $edition, SiteMapType $type): Collection
    {
        return SiteMap::query()
            ->with('siteBaseMap')
            ->where('festival_edition_id', $edition->id)
            ->where('map_type', $type->value)
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function countUsingBaseMap(SiteBaseMap $siteBaseMap): int
    {
        return SiteMap::query()
            ->where('site_base_map_id', $siteBaseMap->id)
            ->count();
    }
}
