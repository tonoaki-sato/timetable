<?php

namespace App\Services;

use App\DTOs\SiteMap\SiteMapEditorDataDTO;
use App\Enums\SiteMapShape;
use App\Models\BoothFacilityMaster;
use App\Models\SiteBaseMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Repositories\Contracts\AreaRepositoryInterface;
use App\Repositories\Contracts\BoothFacilityMasterRepositoryInterface;
use App\Repositories\Contracts\SiteBaseMapRepositoryInterface;
use App\Repositories\Contracts\SiteMapPlacementRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class SiteMapEditorService
{
    public function __construct(
        protected SiteBaseMapRepositoryInterface $siteBaseMapRepository,
        protected SiteMapPlacementRepositoryInterface $placementRepository,
        protected BoothFacilityMasterRepositoryInterface $masterRepository,
        protected AreaRepositoryInterface $areaRepository,
    ) {}

    /**
     * 運行情報で使用する現行の白地図マスターを解決
     */
    public function getActiveBaseMap(Timetable $timetable): SiteBaseMap
    {
        return $this->siteBaseMapRepository->resolveForTimetable($timetable);
    }

    /**
     * 会場図面エディタ描画用の初期化データを一括構築
     */
    public function getEditorData(Timetable $timetable): SiteMapEditorDataDTO
    {
        $siteBaseMap = $this->getActiveBaseMap($timetable);
        $availableBaseMaps = $this->siteBaseMapRepository->getActiveOrdered();
        $placements = $this->placementRepository->getForTimetableAndBaseMap($timetable, $siteBaseMap);
        $masters = $this->masterRepository->getForTimetable($timetable);
        $areas = $this->areaRepository->getForTimetable($timetable);

        $shapesMeta = SiteMapShape::allMetadataByKey();
        $serializedPlacements = $placements
            ->map(static fn (SiteMapPlacement $placement): array => $placement->presenter()->toApiArray())
            ->values()
            ->all();

        $mastersMeta = $masters
            ->map(static fn (BoothFacilityMaster $master): array => $master->presenter()->toEditorMeta($timetable))
            ->values()
            ->all();

        return new SiteMapEditorDataDTO(
            siteBaseMap: $siteBaseMap,
            availableBaseMaps: $availableBaseMaps,
            shapesMeta: $shapesMeta,
            placements: $placements,
            serializedPlacements: $serializedPlacements,
            masters: $masters,
            areas: $areas,
            mastersMeta: $mastersMeta,
        );
    }

    /**
     * 指定IDの白地図へタイムテーブルの現行白地図を切り替え
     */
    public function switchTimetableBaseMapById(Timetable $timetable, int $baseMapId): SiteBaseMap
    {
        $baseMap = $this->siteBaseMapRepository->findById($baseMapId);
        if ($baseMap === null || ! $baseMap->is_active) {
            throw (new ModelNotFoundException)->setModel(SiteBaseMap::class, [$baseMapId]);
        }

        return $this->switchTimetableBaseMap($timetable, $baseMap);
    }

    /**
     * タイムテーブルが使用する白地図マスターを切り替え
     */
    public function switchTimetableBaseMap(Timetable $timetable, SiteBaseMap $baseMap): SiteBaseMap
    {
        $timetable->update(['site_base_map_id' => $baseMap->id]);

        return $baseMap;
    }
}
