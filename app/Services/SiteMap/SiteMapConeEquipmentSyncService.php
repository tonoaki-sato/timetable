<?php

namespace App\Services\SiteMap;

use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use App\Models\SiteMap;
use App\Services\EquipmentRequirementAggregationService;
use Illuminate\Support\Facades\DB;

class SiteMapConeEquipmentSyncService
{
    public function __construct(
        protected SiteMapConeEquipmentAggregationService $coneMapAggregationService,
        protected EquipmentRequirementAggregationService $requirementAggregationService,
    ) {}

    /**
     * 同一開催年次の全カラーコーン配置図の合計値とブース・設備マスターの開催日ピーク最大値を合算し、
     * festival_edition_equipments.required_quantity へ自動反映する（stock_quantity / bring_in_quantity / notes は保持）。
     *
     * @param  list<int>  $extraEquipmentIds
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
    public function syncRequiredQuantitiesForEdition(
        FestivalEdition $edition,
        ?int $userId = null,
        array $extraEquipmentIds = []
    ): array {
        return DB::transaction(function () use ($edition, $userId, $extraEquipmentIds): array {
            $summary = $this->coneMapAggregationService->getEditionTotalSummary($edition);
            $totalByEquipmentId = $summary['total_by_equipment_id'];
            $boothPeakByEquipmentId = $this->requirementAggregationService->calculateBoothPeakByEquipmentId($edition);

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
                array_keys($totalByEquipmentId),
                array_map(static fn (mixed $id): int => (int) $id, $extraEquipmentIds)
            ))));

            foreach ($managedIds as $eqId) {
                $autoRequiredQty = (int) ($boothPeakByEquipmentId[$eqId] ?? 0)
                    + (int) ($totalByEquipmentId[$eqId] ?? 0);

                $existing = FestivalEditionEquipment::query()
                    ->where('festival_edition_id', $edition->id)
                    ->where('equipment_id', $eqId)
                    ->first();

                if ($existing instanceof FestivalEditionEquipment) {
                    $existing->update([
                        'required_quantity' => $autoRequiredQty,
                        'updated_by' => $userId ?? $existing->updated_by,
                    ]);
                } elseif ($autoRequiredQty > 0) {
                    FestivalEditionEquipment::create([
                        'festival_edition_id' => $edition->id,
                        'equipment_id' => $eqId,
                        'required_quantity' => $autoRequiredQty,
                        'updated_by' => $userId,
                    ]);
                }
            }

            return $summary;
        });
    }
}
