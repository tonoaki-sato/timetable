<?php

namespace App\Repositories\Eloquent;

use App\DTOs\BoothFacilityFilterDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\ParticipationDay;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\BoothFacilityMasterRepositoryInterface;
use App\Support\TableQueryOptions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Override;

class BoothFacilityMasterRepository implements BoothFacilityMasterRepositoryInterface
{
    /**
     * @var list<string>
     */
    private const array DEFAULT_RELATIONS = [
        'area',
        'vendor',
        'festivalEdition',
        'gozaBoothAssignment.gozaApplication.vendor',
        'gozaBoothAssignment.gozaApplication.equipments.rentalItem.equipment',
        'equipments.equipment',
    ];

    #[Override]
    public function getSummaryAggregates(int $festivalEditionId, ?int $siteMapId = null): array
    {
        $categoryRows = BoothFacilityMaster::where('festival_edition_id', $festivalEditionId)
            ->selectRaw('category, COUNT(*) as aggregate_count')
            ->groupBy('category')
            ->get();

        $dayRows = BoothFacilityMaster::where('festival_edition_id', $festivalEditionId)
            ->selectRaw('participation_days, COUNT(*) as aggregate_count')
            ->groupBy('participation_days')
            ->get();

        $areaTypeRows = BoothFacilityMaster::where('festival_edition_id', $festivalEditionId)
            ->selectRaw('area_id, booth_type, COUNT(*) as aggregate_count')
            ->groupBy('area_id', 'booth_type')
            ->get();

        $totalBooths = 0;
        $totalFacilities = 0;
        $totalMasters = 0;
        $categories = [];

        foreach ($categoryRows as $row) {
            $catValue = $row->category instanceof \BackedEnum ? $row->category->value : (string) $row->category;
            $cnt = (int) $row->aggregate_count;
            $totalMasters += $cnt;
            $categories[$catValue] = ($categories[$catValue] ?? 0) + $cnt;

            $catEnum = BoothFacilityCategory::tryFrom($catValue);
            if ($catEnum?->isFacility()) {
                $totalFacilities += $cnt;
            } else {
                $totalBooths += $cnt;
            }
        }

        $participationDays = [
            ParticipationDay::Both->value => 0,
            ParticipationDay::Day1->value => 0,
            ParticipationDay::Day2->value => 0,
        ];
        foreach ($dayRows as $row) {
            $dayValue = $row->participation_days instanceof \BackedEnum
                ? $row->participation_days->value
                : (string) $row->participation_days;
            if ($dayValue === '') {
                $dayValue = ParticipationDay::Both->value;
            }
            $participationDays[$dayValue] = ($participationDays[$dayValue] ?? 0) + (int) $row->aggregate_count;
        }

        $areaTotals = [];
        $areaBoothTypes = [];

        foreach ($areaTypeRows as $row) {
            if ($row->area_id === null) {
                continue;
            }
            $areaId = (int) $row->area_id;
            $cnt = (int) $row->aggregate_count;
            $areaTotals[$areaId] = ($areaTotals[$areaId] ?? 0) + $cnt;

            if ($row->booth_type !== null && $row->booth_type !== '') {
                $bt = (string) $row->booth_type;
                $areaBoothTypes[$areaId][$bt] = ($areaBoothTypes[$areaId][$bt] ?? 0) + $cnt;
            }
        }

        $placedCount = BoothFacilityMaster::where('festival_edition_id', $festivalEditionId)
            ->whereHas('siteMapPlacements', function (Builder $pq) use ($siteMapId): void {
                if ($siteMapId !== null) {
                    $pq->where('site_map_id', $siteMapId);
                }
            })
            ->count();

        return [
            'total_booths' => $totalBooths,
            'total_facilities' => $totalFacilities,
            'total_masters' => $totalMasters,
            'placed_count' => $placedCount,
            'unplaced_count' => max(0, $totalMasters - $placedCount),
            'categories' => $categories,
            'participation_days' => $participationDays,
            'area_totals' => $areaTotals,
            'area_booth_types' => $areaBoothTypes,
        ];
    }

    #[Override]
    public function paginate(
        FestivalEdition $edition,
        BoothFacilityFilterDTO $filter,
        ?int $siteMapId = null,
    ): LengthAwarePaginator {
        $relations = array_merge(self::DEFAULT_RELATIONS, [
            'siteMapPlacements' => function ($pq) use ($siteMapId): void {
                if ($siteMapId !== null) {
                    $pq->where('site_map_id', $siteMapId);
                }
                $pq->select(['id', 'booth_facility_master_id', 'site_map_id', 'shape', 'pos_x', 'pos_y']);
            },
        ]);

        $query = BoothFacilityMaster::with($relations)
            ->leftJoin('areas', 'areas.id', '=', 'booth_facility_masters.area_id')
            ->where('booth_facility_masters.festival_edition_id', $edition->id)
            ->select('booth_facility_masters.*');

        if ($filter->group === 'booth') {
            $query->whereIn('booth_facility_masters.category', BoothFacilityCategory::boothValues());
        } elseif ($filter->group === 'facility') {
            $query->whereIn('booth_facility_masters.category', BoothFacilityCategory::facilityValues());
        }

        if ($filter->areaId !== null) {
            $query->where('booth_facility_masters.area_id', $filter->areaId);
        }

        if ($filter->category !== null && $filter->category !== '') {
            $query->where('booth_facility_masters.category', $filter->category);
        }

        if ($filter->participationDays !== null && $filter->participationDays !== '') {
            $query->where('booth_facility_masters.participation_days', $filter->participationDays);
        }

        if ($filter->placementStatus !== null) {
            $scopePlacement = function (Builder $pq) use ($siteMapId): void {
                if ($siteMapId !== null) {
                    $pq->where('site_map_id', $siteMapId);
                }
            };

            if ($filter->placementStatus === 'placed') {
                $query->whereHas('siteMapPlacements', $scopePlacement);
            } elseif ($filter->placementStatus === 'unplaced') {
                $query->whereDoesntHave('siteMapPlacements', $scopePlacement);
            }
        }

        if ($filter->search !== null && $filter->search !== '') {
            $search = '%'.trim($filter->search).'%';
            $query->where(function (Builder $q) use ($search): void {
                $q->where('booth_facility_masters.code', 'like', $search)
                    ->orWhere('booth_facility_masters.name', 'like', $search)
                    ->orWhere('booth_facility_masters.location_description', 'like', $search)
                    ->orWhere('booth_facility_masters.notes', 'like', $search)
                    ->orWhereHas('vendor', function (Builder $sq) use ($search): void {
                        $sq->where('name', 'like', $search)
                            ->orWhere('contact_person', 'like', $search);
                    });
            });
        }

        $resolved = TableQueryOptions::resolveSort(
            $filter->sort,
            $filter->direction,
            ['default', 'code', 'area_id', 'name', 'category', 'participation_days', 'booth_type'],
            'default',
            'asc',
        );

        if ($resolved['sort'] === 'default') {
            $query->orderByRaw('COALESCE(areas.display_order, 999999) ASC')
                ->orderBy('booth_facility_masters.code', 'asc');
        } elseif ($resolved['sort'] === 'area_id') {
            $dir = $resolved['direction'] === 'desc' ? 'DESC' : 'ASC';
            $nullOrder = $resolved['direction'] === 'desc' ? -1 : 999999;
            $query->orderByRaw("COALESCE(areas.display_order, {$nullOrder}) {$dir}")
                ->orderBy('booth_facility_masters.code', 'asc');
        } else {
            $query->orderBy('booth_facility_masters.'.$resolved['sort'], $resolved['direction'])
                ->orderBy('booth_facility_masters.code', 'asc');
        }

        return $query->paginate($filter->perPage)->withQueryString();
    }

    #[Override]
    public function getForFestivalEdition(int $festivalEditionId, ?int $dayNumber = null): Collection
    {
        return BoothFacilityMaster::query()
            ->with(array_merge(self::DEFAULT_RELATIONS, ['vendor.relations', 'vendor.inverseRelations']))
            ->leftJoin('areas', 'areas.id', '=', 'booth_facility_masters.area_id')
            ->where('booth_facility_masters.festival_edition_id', $festivalEditionId)
            ->when($dayNumber !== null, fn (Builder $q) => $q->forParticipationDayNumber($dayNumber))
            ->select('booth_facility_masters.*')
            ->orderByRaw('COALESCE(areas.display_order, 999999) ASC')
            ->orderBy('booth_facility_masters.code', 'asc')
            ->get();
    }

    #[Override]
    public function findWithRelations(int $id): ?BoothFacilityMaster
    {
        return BoothFacilityMaster::with(self::DEFAULT_RELATIONS)->find($id);
    }

    #[Override]
    public function create(FestivalEdition $edition, array $data): BoothFacilityMaster
    {
        $data['festival_edition_id'] = $edition->id;

        return BoothFacilityMaster::create($data)->fresh(self::DEFAULT_RELATIONS);
    }

    #[Override]
    public function update(BoothFacilityMaster $master, array $data): BoothFacilityMaster
    {
        $master->update($data);

        return $master->fresh(self::DEFAULT_RELATIONS);
    }

    #[Override]
    public function delete(BoothFacilityMaster $master): void
    {
        $master->delete();
    }

    #[Override]
    public function searchQuick(string $keyword, ?int $festivalEditionId = null, int $limit = 5): Collection
    {
        $kw = '%'.trim($keyword).'%';

        return BoothFacilityMaster::query()
            ->with(['area', 'vendor', 'festivalEdition'])
            ->when($festivalEditionId !== null, fn (Builder $q) => $q->where('festival_edition_id', $festivalEditionId))
            ->where(function (Builder $q) use ($kw): void {
                $q->where('code', 'like', $kw)
                    ->orWhere('name', 'like', $kw)
                    ->orWhere('location_description', 'like', $kw)
                    ->orWhere('notes', 'like', $kw)
                    ->orWhereHas('vendor', function (Builder $vq) use ($kw): void {
                        $vq->where('name', 'like', $kw);
                    });
            })
            ->orderBy('code')
            ->limit($limit)
            ->get();
    }
}
