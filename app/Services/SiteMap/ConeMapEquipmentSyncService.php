<?php

namespace App\Services\SiteMap;

use App\Enums\SiteMapType;
use App\Models\ConeMapBar;
use App\Models\ConeMapBarricade;
use App\Models\ConeMapCone;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use App\Models\SiteMap;
use App\Repositories\Contracts\SiteMapRepositoryInterface;
use Illuminate\Support\Facades\DB;

class ConeMapEquipmentSyncService
{
    public function __construct(
        protected SiteMapRepositoryInterface $siteMapRepository,
    ) {}

    /**
     * 同一開催年次の全カラーコーン配置図から機材ごとの最大値（ピーク数）を算出し、
     * festival_edition_equipments.required_quantity へ自動反映する（stock_quantity / bring_in_quantity / notes は保持）。
     *
     * @param  list<int>  $extraEquipmentIds
     * @return array{
     *     peak_by_equipment_id: array<int, int>,
     *     peak_by_code: array<string, int>,
     *     peak_site_map_by_equipment_id: array<int, SiteMap>,
     *     by_site_map: list<array{
     *         site_map_id: int,
     *         title: string,
     *         counts_by_equipment_id: array<int, int>,
     *         counts_by_code: array<string, int>
     *     }>
     * }
     */
    public function syncRequiredQuantitiesForEdition(
        FestivalEdition $edition,
        ?int $userId = null,
        array $extraEquipmentIds = []
    ): array {
        return DB::transaction(function () use ($edition, $userId, $extraEquipmentIds): array {
            $summary = $this->getEditionPeakSummary($edition);
            $peakByEquipmentId = $summary['peak_by_equipment_id'];

            $systemEquipmentIds = Equipment::query()
                ->whereIn('code', Equipment::systemCalculationCodes())
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $existingConeEquipments = FestivalEditionEquipment::query()
                ->where('festival_edition_id', $edition->id)
                ->whereHas('equipment', static fn ($q) => $q->whereIn('code', Equipment::systemCalculationCodes()))
                ->pluck('equipment_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $managedIds = array_values(array_unique(array_filter(array_merge(
                $systemEquipmentIds,
                $existingConeEquipments,
                array_keys($peakByEquipmentId),
                array_map(static fn (mixed $id): int => (int) $id, $extraEquipmentIds)
            ))));

            foreach ($managedIds as $eqId) {
                $peakQty = (int) ($peakByEquipmentId[$eqId] ?? 0);

                $existing = FestivalEditionEquipment::query()
                    ->where('festival_edition_id', $edition->id)
                    ->where('equipment_id', $eqId)
                    ->first();

                if ($existing instanceof FestivalEditionEquipment) {
                    $existing->update([
                        'required_quantity' => $peakQty,
                        'updated_by' => $userId ?? $existing->updated_by,
                    ]);
                } elseif ($peakQty > 0) {
                    FestivalEditionEquipment::create([
                        'festival_edition_id' => $edition->id,
                        'equipment_id' => $eqId,
                        'required_quantity' => $peakQty,
                        'updated_by' => $userId,
                    ]);
                }
            }

            return $summary;
        });
    }

    /**
     * 指定開催年次の全カラーコーン配置図の機材別ピーク最大値・図面別内訳を集計（読取専用）
     *
     * @return array{
     *     peak_by_equipment_id: array<int, int>,
     *     peak_by_code: array<string, int>,
     *     peak_site_map_by_equipment_id: array<int, SiteMap>,
     *     by_site_map: list<array{
     *         site_map_id: int,
     *         title: string,
     *         counts_by_equipment_id: array<int, int>,
     *         counts_by_code: array<string, int>
     *     }>
     * }
     */
    public function getEditionPeakSummary(FestivalEdition $edition): array
    {
        $coneMaps = $this->siteMapRepository->getForEditionAndType($edition, SiteMapType::Cone);
        $equipmentCodeById = Equipment::query()
            ->whereNotNull('code')
            ->pluck('code', 'id')
            ->all();

        $peakByEquipmentId = [];
        $peakByCode = [];
        foreach (Equipment::systemCalculationCodes() as $sysCode) {
            $peakByCode[$sysCode] = 0;
        }
        $peakSiteMapByEquipmentId = [];
        $bySiteMap = [];

        if ($coneMaps->isEmpty()) {
            return [
                'peak_by_equipment_id' => [],
                'peak_by_code' => $peakByCode,
                'peak_site_map_by_equipment_id' => [],
                'by_site_map' => [],
            ];
        }

        $mapIds = $coneMaps->pluck('id')->all();

        $coneCounts = ConeMapCone::query()
            ->whereIn('site_map_id', $mapIds)
            ->selectRaw('site_map_id, equipment_id, COUNT(*) as cnt')
            ->groupBy('site_map_id', 'equipment_id')
            ->get();

        $weightCounts = ConeMapCone::query()
            ->whereIn('site_map_id', $mapIds)
            ->whereNotNull('weight_equipment_id')
            ->selectRaw('site_map_id, weight_equipment_id as equipment_id, COUNT(*) as cnt')
            ->groupBy('site_map_id', 'weight_equipment_id')
            ->get();

        $barCounts = ConeMapBar::query()
            ->whereIn('site_map_id', $mapIds)
            ->selectRaw('site_map_id, equipment_id, COUNT(*) as cnt')
            ->groupBy('site_map_id', 'equipment_id')
            ->get();

        $barricadeCounts = ConeMapBarricade::query()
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
                if ($qty > ($peakByEquipmentId[$eqId] ?? 0)) {
                    $peakByEquipmentId[$eqId] = $qty;
                    $peakSiteMapByEquipmentId[$eqId] = $coneMap;
                }

                $code = $equipmentCodeById[$eqId] ?? null;
                if (is_string($code) && $code !== '') {
                    $countsByCode[$code] = ($countsByCode[$code] ?? 0) + $qty;
                    if ($qty > ($peakByCode[$code] ?? 0)) {
                        $peakByCode[$code] = $qty;
                    }
                }
            }

            $bySiteMap[] = [
                'site_map_id' => (int) $coneMap->id,
                'title' => (string) $coneMap->title,
                'counts_by_equipment_id' => $mapEquipCounts,
                'counts_by_code' => $countsByCode,
            ];
        }

        return [
            'peak_by_equipment_id' => $peakByEquipmentId,
            'peak_by_code' => $peakByCode,
            'peak_site_map_by_equipment_id' => $peakSiteMapByEquipmentId,
            'by_site_map' => $bySiteMap,
        ];
    }
}
