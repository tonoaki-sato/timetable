<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use App\Repositories\Contracts\FestivalEditionEquipmentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class FestivalEditionEquipmentService
{
    public function __construct(
        protected FestivalEditionEquipmentRepositoryInterface $editionEquipmentRepository,
        protected EquipmentRequirementAggregationService $aggregationService,
    ) {}

    /**
     * コピー元の候補となる他開催回次一覧を取得
     *
     * @return Collection<int, FestivalEdition>
     */
    public function getCloneSourceEditions(int $excludeEditionId): Collection
    {
        return $this->editionEquipmentRepository->getCloneSourceEditions($excludeEditionId);
    }

    /**
     * 開催年次別の必要数量・在庫数・持込数・メモを一括保存
     *
     * @param  array<int, array{equipment_id: int|string, required_quantity?: int|string|null, stock_quantity?: int|string|null, bring_in_quantity?: int|string|null, notes?: string|null}>  $items
     */
    public function bulkSave(FestivalEdition $edition, array $items, ?int $userId = null): int
    {
        return DB::transaction(function () use ($edition, $items, $userId): int {
            $equipmentIds = array_values(array_unique(array_map(
                static fn (array $row): int => (int) $row['equipment_id'],
                $items
            )));
            $equipmentsById = Equipment::query()
                ->whereIn('id', $equipmentIds)
                ->get()
                ->keyBy('id');

            $existingMap = $this->editionEquipmentRepository->getMapByEquipmentId($edition);
            $savedCount = 0;

            foreach ($items as $row) {
                $equipmentId = (int) $row['equipment_id'];
                /** @var Equipment|null $equipment */
                $equipment = $equipmentsById->get($equipmentId);
                if ($equipment === null) {
                    continue;
                }

                $requiredQty = $this->normalizeNullableInt($row['required_quantity'] ?? null);
                $stockQty = $equipment->isCommittee()
                    ? $this->normalizeNullableInt($row['stock_quantity'] ?? null)
                    : null;
                $bringInQty = $equipment->isPersonal()
                    ? $this->normalizeNullableInt($row['bring_in_quantity'] ?? null)
                    : null;
                $notes = isset($row['notes']) && trim((string) $row['notes']) !== ''
                    ? trim((string) $row['notes'])
                    : null;

                if ($requiredQty === null && $stockQty === null && $bringInQty === null && $notes === null) {
                    /** @var FestivalEditionEquipment|null $existing */
                    $existing = $existingMap->get($equipmentId);
                    if ($existing !== null) {
                        $existing->delete();
                        $savedCount++;
                    }

                    continue;
                }

                $this->editionEquipmentRepository->upsertForEdition($edition, $equipmentId, [
                    'required_quantity' => $requiredQty,
                    'stock_quantity' => $stockQty,
                    'bring_in_quantity' => $bringInQty,
                    'notes' => $notes,
                    'updated_by' => $userId,
                ]);
                $savedCount++;
            }

            return $savedCount;
        });
    }

    /**
     * 自動算定値（ござ市＋現場配置＋配置図＋消火器）を年次必要数量へ一括反映
     */
    public function syncAutoRequirements(FestivalEdition $edition, ?int $userId = null): int
    {
        $aggregated = $this->aggregationService->aggregateForEdition($edition);
        $allItems = array_merge(
            $aggregated['committee_items'],
            $aggregated['rental_items'],
            $aggregated['personal_items']
        );

        return DB::transaction(function () use ($edition, $allItems, $userId): int {
            $existingMap = $this->editionEquipmentRepository->getMapByEquipmentId($edition);
            $updatedCount = 0;

            foreach ($allItems as $item) {
                $existing = $existingMap->get($item->equipmentId);
                if ($item->autoRequiredQuantity <= 0 && $existing === null) {
                    continue;
                }

                if ($existing !== null && $existing->required_quantity === $item->autoRequiredQuantity) {
                    continue;
                }

                $this->editionEquipmentRepository->upsertForEdition($edition, $item->equipmentId, [
                    'required_quantity' => $item->autoRequiredQuantity,
                    'stock_quantity' => $existing?->stock_quantity,
                    'bring_in_quantity' => $existing?->bring_in_quantity,
                    'notes' => $existing?->notes,
                    'updated_by' => $userId,
                ]);
                $updatedCount++;
            }

            return $updatedCount;
        });
    }

    /**
     * 過去開催回次から年次機材数量・在庫数・持込数をコピー
     */
    public function cloneFromEdition(
        FestivalEdition $targetEdition,
        FestivalEdition $sourceEdition,
        bool $overwrite = false,
        ?int $userId = null
    ): int {
        return DB::transaction(function () use ($targetEdition, $sourceEdition, $overwrite, $userId): int {
            $sourceRecords = $this->editionEquipmentRepository->getMapByEquipmentId($sourceEdition);
            $targetExisting = $this->editionEquipmentRepository->getMapByEquipmentId($targetEdition);
            $copiedCount = 0;

            foreach ($sourceRecords as $equipmentId => $sourceRecord) {
                if (! $overwrite && $targetExisting->has($equipmentId)) {
                    continue;
                }

                $this->editionEquipmentRepository->upsertForEdition($targetEdition, (int) $equipmentId, [
                    'required_quantity' => $sourceRecord->required_quantity,
                    'stock_quantity' => $sourceRecord->stock_quantity,
                    'bring_in_quantity' => $sourceRecord->bring_in_quantity,
                    'notes' => $sourceRecord->notes,
                    'updated_by' => $userId,
                ]);
                $copiedCount++;
            }

            return $copiedCount;
        });
    }

    protected function normalizeNullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return max(0, (int) $value);
    }
}
