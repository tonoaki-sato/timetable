<?php

namespace App\Repositories\Eloquent;

use App\Models\BoothFacilityMaster;
use App\Models\ConeMapBar;
use App\Models\ConeMapBarricade;
use App\Models\ConeMapCallout;
use App\Models\ConeMapCone;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
use App\Repositories\Contracts\TimetableCloneRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Override;

class TimetableCloneRepository implements TimetableCloneRepositoryInterface
{
    #[Override]
    public function getLanesWithFixedStaff(int $timetableId): Collection
    {
        return TimetableLane::with(['fixedStaff', 'lane'])
            ->where('timetable_id', $timetableId)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function createTimetableLane(array $attributes, array $fixedStaffIds = []): TimetableLane
    {
        $lane = TimetableLane::create($attributes);

        if ($fixedStaffIds !== []) {
            $lane->fixedStaff()->sync($fixedStaffIds);
        }

        return $lane;
    }

    #[Override]
    public function updateTimetableLaneParent(TimetableLane $timetableLane, int $parentTimetableLaneId): void
    {
        $timetableLane->update([
            'parent_timetable_lane_id' => $parentTimetableLaneId,
        ]);
    }

    #[Override]
    public function getTasks(int $timetableId): Collection
    {
        return TimetableTask::query()
            ->where('timetable_id', $timetableId)
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function createTimetableTask(array $attributes): TimetableTask
    {
        return TimetableTask::create($attributes);
    }

    #[Override]
    public function getBoothFacilityMasters(int $timetableId): Collection
    {
        return BoothFacilityMaster::with(['equipments', 'gozaBoothAssignment'])
            ->where('timetable_id', $timetableId)
            ->orderBy('code')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function createBoothFacilityMaster(array $attributes): BoothFacilityMaster
    {
        return BoothFacilityMaster::create($attributes);
    }

    #[Override]
    public function updateTimetableBaseMap(Timetable $timetable, int $siteBaseMapId): void
    {
        $timetable->update([
            'site_base_map_id' => $siteBaseMapId,
        ]);
    }

    #[Override]
    public function getSiteMapPlacements(int $timetableId, ?int $siteBaseMapId = null): Collection
    {
        return SiteMapPlacement::query()
            ->join('booth_facility_masters', 'booth_facility_masters.id', '=', 'site_map_placements.booth_facility_master_id')
            ->where('booth_facility_masters.timetable_id', $timetableId)
            ->when($siteBaseMapId !== null, fn ($q) => $q->where('site_map_placements.site_base_map_id', $siteBaseMapId))
            ->select('site_map_placements.*')
            ->orderBy('site_map_placements.id')
            ->get();
    }

    #[Override]
    public function insertSiteMapPlacements(array $rows): void
    {
        $this->chunkInsert(SiteMapPlacement::class, $rows);
    }

    #[Override]
    public function getConeMapCones(int $timetableId): Collection
    {
        return ConeMapCone::query()
            ->where('timetable_id', $timetableId)
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function createConeMapCone(array $attributes): ConeMapCone
    {
        return ConeMapCone::create($attributes);
    }

    #[Override]
    public function getConeMapBars(int $timetableId): Collection
    {
        return ConeMapBar::query()
            ->where('timetable_id', $timetableId)
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function insertConeMapBars(array $rows): void
    {
        $this->chunkInsert(ConeMapBar::class, $rows);
    }

    #[Override]
    public function getConeMapBarricades(int $timetableId): Collection
    {
        return ConeMapBarricade::query()
            ->where('timetable_id', $timetableId)
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function createConeMapBarricade(array $attributes): ConeMapBarricade
    {
        return ConeMapBarricade::create($attributes);
    }

    #[Override]
    public function getConeMapCallouts(int $timetableId): Collection
    {
        return ConeMapCallout::query()
            ->where('timetable_id', $timetableId)
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function insertConeMapCallouts(array $rows): void
    {
        $this->chunkInsert(ConeMapCallout::class, $rows);
    }

    /**
     * チャンク単位でレコードを一括挿入
     *
     * @param  class-string<Model>  $modelClass
     * @param  array<int, array<string, mixed>>  $rows
     */
    protected function chunkInsert(string $modelClass, array $rows, int $chunkSize = 500): void
    {
        if ($rows === []) {
            return;
        }

        foreach (array_chunk($rows, $chunkSize) as $chunk) {
            $modelClass::insert($chunk);
        }
    }
}
