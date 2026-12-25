<?php

namespace App\Services\SiteMap;

use App\Enums\SiteMapType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\SiteMap;
use App\Models\SiteMapBarricade;
use App\Models\SiteMapCone;
use App\Models\SiteMapConeBar;
use App\Repositories\Contracts\SiteMapRepositoryInterface;

class SiteMapConeEquipmentAggregationService
{
    public function __construct(
        protected SiteMapRepositoryInterface $siteMapRepository,
    ) {}

    /**
     * 指定開催年次の全カラーコーン配置図の機材別合計値・図面別内訳を集計（読取専用）
     *
     * @return array{
     *     total_by_equipment_id: array<int, int>,
     *     total_by_code: array<string, int>,
     *     by_site_map: list<array{
     *         site_map: SiteMap,
     *         site_map_id: int,
     *         title: string,
     *         counts_by_equipment_id: array<int, int>,
     *         counts_by_code: array<string, int>
     *     }>
     * }
     */
    public function getEditionTotalSummary(FestivalEdition $edition): array
    {
        $coneMaps = $this->siteMapRepository->getForEditionAndType($edition, SiteMapType::Cone);
        $equipmentCodeById = Equipment::query()
            ->whereNotNull('code')
            ->pluck('code', 'id')
            ->all();

        $totalByEquipmentId = [];
        $totalByCode = [];
        foreach (Equipment::systemCalculationCodes() as $sysCode) {
            $totalByCode[$sysCode] = 0;
        }
        $bySiteMap = [];

        if ($coneMaps->isEmpty()) {
            return [
                'total_by_equipment_id' => [],
                'total_by_code' => $totalByCode,
                'by_site_map' => [],
            ];
        }

        $mapIds = $coneMaps->pluck('id')->all();

        $coneCounts = SiteMapCone::query()
            ->whereIn('site_map_id', $mapIds)
            ->selectRaw('site_map_id, equipment_id, COUNT(*) as cnt')
            ->groupBy('site_map_id', 'equipment_id')
            ->get();

        $weightCounts = SiteMapCone::query()
            ->whereIn('site_map_id', $mapIds)
            ->whereNotNull('weight_equipment_id')
            ->selectRaw('site_map_id, weight_equipment_id as equipment_id, COUNT(*) as cnt')
            ->groupBy('site_map_id', 'weight_equipment_id')
            ->get();

        $barCounts = SiteMapConeBar::query()
            ->whereIn('site_map_id', $mapIds)
            ->selectRaw('site_map_id, equipment_id, COUNT(*) as cnt')
            ->groupBy('site_map_id', 'equipment_id')
            ->get();

        $barricadeCounts = SiteMapBarricade::query()
            ->whereIn('site_map_id', $mapIds)
            ->selectRaw('site_map_id, equipment_id, COUNT(*) as cnt')
            ->groupBy('site_map_id', 'equipment_id')
            ->get();

        $countsByMap = [];
        foreach ([$coneCounts, $weightCounts, $barCounts, $barricadeCounts] as $rows) {
            foreach ($rows as $row) {
                $mapId = (int) $row->site_map_id;
                $eqId = (int) $row->equipment_id;
                $cnt = (int) $row->cnt;
                if ($eqId <= 0 || $cnt <= 0) {
                    continue;
                }
                $countsByMap[$mapId][$eqId] = ($countsByMap[$mapId][$eqId] ?? 0) + $cnt;
            }
        }

        foreach ($coneMaps as $coneMap) {
            $mapEquipCounts = $countsByMap[$coneMap->id] ?? [];
            $countsByCode = [];
            foreach (Equipment::systemCalculationCodes() as $sysCode) {
                $countsByCode[$sysCode] = 0;
            }

            foreach ($mapEquipCounts as $eqId => $qty) {
                $totalByEquipmentId[$eqId] = ($totalByEquipmentId[$eqId] ?? 0) + $qty;

                $code = $equipmentCodeById[$eqId] ?? null;
                if (is_string($code) && $code !== '') {
                    $countsByCode[$code] = ($countsByCode[$code] ?? 0) + $qty;
                    $totalByCode[$code] = ($totalByCode[$code] ?? 0) + $qty;
                }
            }

            $bySiteMap[] = [
                'site_map' => $coneMap,
                'site_map_id' => (int) $coneMap->id,
                'title' => (string) $coneMap->title,
                'counts_by_equipment_id' => $mapEquipCounts,
                'counts_by_code' => $countsByCode,
            ];
        }

        return [
            'total_by_equipment_id' => $totalByEquipmentId,
            'total_by_code' => $totalByCode,
            'by_site_map' => $bySiteMap,
        ];
    }
}
