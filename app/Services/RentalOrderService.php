<?php

namespace App\Services;

use App\DTOs\EquipmentRequirementItemDTO;
use App\DTOs\RentalOrderTotalsDTO;
use App\Enums\EquipmentType;
use App\Enums\RentalLineType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;
use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Repositories\Contracts\RentalOrderRepositoryInterface;
use App\Services\Rental\RentalOrderCalculator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RentalOrderService
{
    public function __construct(
        protected RentalOrderRepositoryInterface $rentalOrderRepository,
        protected EquipmentRepositoryInterface $equipmentRepository,
        protected RentalOrderCalculator $calculator,
        protected EquipmentRequirementAggregationService $requirementAggregationService,
    ) {}

    /**
     * 開催回次レンタル数量・料金画面の表示データを構築
     *
     * @return array<string, mixed>
     */
    public function getIndexViewData(FestivalEdition $edition): array
    {
        $order = $this->rentalOrderRepository->findByEdition($edition);
        $lines = $order?->lines ?? collect();

        $equipmentLines = $lines
            ->filter(static fn (RentalOrderLine $line): bool => $line->isEquipment())
            ->values();
        $expenseLines = $lines
            ->filter(static fn (RentalOrderLine $line): bool => ! $line->isEquipment())
            ->values();

        $totals = $this->calculator->calculateTotals($order);
        $rentalEquipments = $this->equipmentRepository->getRentalOrdered();

        $registeredEquipmentIds = $equipmentLines
            ->pluck('equipment_id')
            ->filter()
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $availableEquipments = $rentalEquipments
            ->reject(static fn (Equipment $eq): bool => in_array($eq->id, $registeredEquipmentIds, true))
            ->values();

        $priceDriftCount = $equipmentLines
            ->filter(static fn (RentalOrderLine $line): bool => $line->hasMasterPriceDrift())
            ->count();

        $aggregated = $this->requirementAggregationService->aggregateForEdition($edition);
        $requiredQtyByEquipmentId = [];
        /** @var EquipmentRequirementItemDTO $reqItem */
        foreach ($aggregated['rental_items'] as $reqItem) {
            $requiredQtyByEquipmentId[$reqItem->equipmentId] = $reqItem->totalRequiredQuantity;
        }

        $existingDiffCount = $equipmentLines
            ->filter(static fn (RentalOrderLine $line): bool => $line->equipment_id !== null
                && (int) $line->quantity !== ($requiredQtyByEquipmentId[$line->equipment_id] ?? 0))
            ->count();

        $missingRequiredCount = 0;
        foreach ($requiredQtyByEquipmentId as $eqId => $reqQty) {
            if ($reqQty > 0 && ! in_array($eqId, $registeredEquipmentIds, true)) {
                $missingRequiredCount++;
            }
        }

        return [
            'edition' => $edition,
            'order' => $order,
            'equipmentLines' => $equipmentLines,
            'expenseLines' => $expenseLines,
            'totals' => $totals,
            'availableEquipments' => $availableEquipments,
            'missingMasterCount' => $availableEquipments->count(),
            'priceDriftCount' => $priceDriftCount,
            'requiredQtyByEquipmentId' => $requiredQtyByEquipmentId,
            'requirementDiffCount' => $existingDiffCount + $missingRequiredCount,
            'missingRequiredCount' => $missingRequiredCount,
            'sourceEditions' => $this->rentalOrderRepository->getCloneSourceEditions($edition->id),
        ];
    }

    public function calculateTotals(?RentalOrder $order): RentalOrderTotalsDTO
    {
        return $this->calculator->calculateTotals($order);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function updateOrder(FestivalEdition $edition, array $validated, ?int $userId = null): RentalOrder
    {
        $order = $this->rentalOrderRepository->firstOrCreateForEdition($edition, $userId);

        $this->rentalOrderRepository->updateOrder($order, [
            'vendor_name' => (string) $validated['vendor_name'],
            'tax_rate' => round((float) $validated['tax_rate'], 1),
            'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                ? trim((string) $validated['notes'])
                : null,
            'updated_by' => $userId,
        ]);

        return $order->fresh() ?? $order;
    }

    public function initializeMissingMasterLines(FestivalEdition $edition, ?int $userId = null): int
    {
        return DB::transaction(function () use ($edition, $userId): int {
            $order = $this->rentalOrderRepository->firstOrCreateForEdition($edition, $userId);
            $existingIds = $order->lines()
                ->where('line_type', RentalLineType::Equipment->value)
                ->whereNotNull('equipment_id')
                ->pluck('equipment_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $rentalEquipments = $this->equipmentRepository->getRentalOrdered();
            $maxOrder = $this->rentalOrderRepository->getMaxLineDisplayOrder($order, RentalLineType::Equipment->value);
            $added = 0;

            foreach ($rentalEquipments as $eq) {
                if (in_array($eq->id, $existingIds, true)) {
                    continue;
                }

                $maxOrder += 10;
                $this->rentalOrderRepository->createLine($order, [
                    'line_type' => RentalLineType::Equipment->value,
                    'equipment_id' => $eq->id,
                    'name' => $eq->name,
                    'unit' => $eq->unit ?: '個',
                    'quantity' => 0,
                    'unit_price' => (int) ($eq->latestRentalPrice?->unit_price ?? 0),
                    'notes' => null,
                    'display_order' => $maxOrder,
                ]);
                $added++;
            }

            if ($added > 0) {
                $this->rentalOrderRepository->updateOrder($order, ['updated_by' => $userId]);
            }

            return $added;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function storeLine(FestivalEdition $edition, array $validated, ?int $userId = null): RentalOrderLine
    {
        return DB::transaction(function () use ($edition, $validated, $userId): RentalOrderLine {
            $order = $this->rentalOrderRepository->firstOrCreateForEdition($edition, $userId);
            $lineType = RentalLineType::from((string) $validated['line_type']);

            $equipmentId = null;
            $name = trim((string) ($validated['name'] ?? ''));
            $unit = trim((string) ($validated['unit'] ?? ''));
            $unitPrice = isset($validated['unit_price']) && $validated['unit_price'] !== null && $validated['unit_price'] !== ''
                ? (int) $validated['unit_price']
                : null;

            $quantity = max(0, (int) ($validated['quantity'] ?? 0));
            $rate = null;

            if ($lineType === RentalLineType::Equipment) {
                $rawEquipId = isset($validated['equipment_id']) && $validated['equipment_id'] !== ''
                    ? (int) $validated['equipment_id']
                    : null;

                if ($rawEquipId !== null) {
                    $equipment = $this->equipmentRepository->findByIdWithLatestRentalPrice($rawEquipId);
                    if ($equipment === null || $equipment->type !== EquipmentType::Rental->value) {
                        throw ValidationException::withMessages([
                            'equipment_id' => ['選択された資機材はレンタル区分ではありません。'],
                        ]);
                    }

                    $exists = $order->lines()->where('equipment_id', $equipment->id)->exists();
                    if ($exists) {
                        throw ValidationException::withMessages([
                            'equipment_id' => ["「{$equipment->name}」は既にこの開催回次の明細に登録されています。"],
                        ]);
                    }

                    $equipmentId = $equipment->id;
                    if ($name === '') {
                        $name = $equipment->name;
                    }
                    if ($unit === '') {
                        $unit = $equipment->unit ?: '個';
                    }
                    if ($unitPrice === null) {
                        $unitPrice = (int) ($equipment->latestRentalPrice?->unit_price ?? 0);
                    }
                } else {
                    $unitPrice ??= 0;
                }

                $unitPrice = max(0, $unitPrice);
            } elseif ($lineType === RentalLineType::Expense) {
                $unitPrice = abs((int) ($unitPrice ?? 0));
            } elseif ($lineType === RentalLineType::Overhead) {
                $quantity = 1;
                $unitPrice = 0;
                $rate = round((float) ($validated['rate'] ?? 0), 2);
            } else {
                $unitPrice = -abs((int) ($unitPrice ?? 0));
            }

            if ($unit === '') {
                $unit = $lineType === RentalLineType::Equipment ? '個' : '式';
            }

            $maxOrder = $this->rentalOrderRepository->getMaxLineDisplayOrder(
                $order,
                $lineType === RentalLineType::Equipment
                    ? RentalLineType::Equipment->value
                    : [
                        RentalLineType::Expense->value,
                        RentalLineType::Overhead->value,
                        RentalLineType::Discount->value,
                    ]
            );

            $line = $this->rentalOrderRepository->createLine($order, [
                'line_type' => $lineType->value,
                'equipment_id' => $equipmentId,
                'name' => $name,
                'unit' => $unit,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'rate' => $rate,
                'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                    ? trim((string) $validated['notes'])
                    : null,
                'display_order' => $maxOrder + 10,
            ]);

            $this->rentalOrderRepository->updateOrder($order, ['updated_by' => $userId]);

            return $line;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function updateLine(RentalOrderLine $line, array $validated, ?int $userId = null): RentalOrderLine
    {
        return DB::transaction(function () use ($line, $validated, $userId): RentalOrderLine {
            $lineType = isset($validated['line_type'])
                ? RentalLineType::from((string) $validated['line_type'])
                : $line->line_type_enum;

            if ($line->isEquipment() && $lineType !== RentalLineType::Equipment) {
                throw ValidationException::withMessages([
                    'line_type' => ['資機材行の種別は変更できません。'],
                ]);
            }

            if (! $line->isEquipment() && $lineType === RentalLineType::Equipment) {
                throw ValidationException::withMessages([
                    'line_type' => ['労務費等・定率経費・値引き行を資機材種別へ変更できません。'],
                ]);
            }

            if ($lineType === RentalLineType::Overhead) {
                $unit = trim((string) ($validated['unit'] ?? ''));
                $this->rentalOrderRepository->updateLine($line, [
                    'line_type' => $lineType->value,
                    'name' => trim((string) $validated['name']),
                    'unit' => $unit !== '' ? $unit : '式',
                    'quantity' => 1,
                    'unit_price' => 0,
                    'rate' => round((float) ($validated['rate'] ?? 0), 2),
                    'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                        ? trim((string) $validated['notes'])
                        : null,
                ]);
            } else {
                $rawPrice = (int) ($validated['unit_price'] ?? 0);
                $unitPrice = match ($lineType) {
                    RentalLineType::Equipment, RentalLineType::Expense => abs($rawPrice),
                    RentalLineType::Discount => -abs($rawPrice),
                };

                $this->rentalOrderRepository->updateLine($line, [
                    'line_type' => $lineType->value,
                    'name' => trim((string) $validated['name']),
                    'unit' => trim((string) $validated['unit']),
                    'quantity' => max(0, (int) $validated['quantity']),
                    'unit_price' => $unitPrice,
                    'rate' => null,
                    'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                        ? trim((string) $validated['notes'])
                        : null,
                ]);
            }

            if ($line->rentalOrder !== null) {
                $this->rentalOrderRepository->updateOrder($line->rentalOrder, ['updated_by' => $userId]);
            }

            return $line->fresh() ?? $line;
        });
    }

    public function deleteLine(RentalOrderLine $line, ?int $userId = null): bool
    {
        return DB::transaction(function () use ($line, $userId): bool {
            $order = $line->rentalOrder;
            $deleted = $this->rentalOrderRepository->deleteLine($line);

            if ($deleted && $order !== null) {
                $this->rentalOrderRepository->updateOrder($order, ['updated_by' => $userId]);
            }

            return $deleted;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $linesInput
     */
    public function bulkSaveEquipmentLines(FestivalEdition $edition, array $linesInput, ?int $userId = null): int
    {
        return DB::transaction(function () use ($edition, $linesInput, $userId): int {
            $order = $this->rentalOrderRepository->firstOrCreateForEdition($edition, $userId);
            /** @var Collection<int, RentalOrderLine> $existingLines */
            $existingLines = $order->lines()
                ->where('line_type', RentalLineType::Equipment->value)
                ->get()
                ->keyBy('id');

            $updatedCount = 0;
            foreach ($linesInput as $row) {
                $lineId = (int) ($row['id'] ?? 0);
                /** @var RentalOrderLine|null $line */
                $line = $existingLines->get($lineId);
                if ($line === null) {
                    continue;
                }

                $this->rentalOrderRepository->updateLine($line, [
                    'quantity' => max(0, (int) ($row['quantity'] ?? 0)),
                    'unit_price' => max(0, (int) ($row['unit_price'] ?? 0)),
                    'notes' => isset($row['notes']) && trim((string) $row['notes']) !== ''
                        ? trim((string) $row['notes'])
                        : null,
                ]);
                $updatedCount++;
            }

            if ($updatedCount > 0) {
                $this->rentalOrderRepository->updateOrder($order, ['updated_by' => $userId]);
            }

            return $updatedCount;
        });
    }

    public function applyCurrentMasterPrices(FestivalEdition $edition, ?int $userId = null): int
    {
        return DB::transaction(function () use ($edition, $userId): int {
            $order = $this->rentalOrderRepository->findByEdition($edition);
            if ($order === null) {
                return 0;
            }

            $updated = 0;
            foreach ($order->lines as $line) {
                if (! $line->isEquipment() || $line->equipment_id === null) {
                    continue;
                }

                $latestPrice = $line->equipment?->latestRentalPrice;
                if ($latestPrice === null) {
                    continue;
                }

                if ((int) $line->unit_price !== (int) $latestPrice->unit_price) {
                    $this->rentalOrderRepository->updateLine($line, [
                        'unit_price' => (int) $latestPrice->unit_price,
                    ]);
                    $updated++;
                }
            }

            if ($updated > 0) {
                $this->rentalOrderRepository->updateOrder($order, ['updated_by' => $userId]);
            }

            return $updated;
        });
    }

    /**
     * 年次資機材必要数・在庫管理のレンタル必要数から数量を完全同期（案A）
     * - 既存のマスター紐付き資機材行: 必要数（0含む）で quantity を更新（単価・備考・品名・単位は保持）
     * - 未登録かつ必要数 > 0 のレンタル品目: 現行マスター単価で新規行追加
     * - スポット追加品目（equipment_id = null）: 変更しない
     *
     * @return array{added: int, updated: int}
     */
    public function syncFromRequirements(FestivalEdition $edition, ?int $userId = null): array
    {
        $aggregated = $this->requirementAggregationService->aggregateForEdition($edition);
        $rentalItemsByEquipId = [];
        /** @var EquipmentRequirementItemDTO $item */
        foreach ($aggregated['rental_items'] as $item) {
            $rentalItemsByEquipId[$item->equipmentId] = $item;
        }

        return DB::transaction(function () use ($edition, $rentalItemsByEquipId, $userId): array {
            $order = $this->rentalOrderRepository->firstOrCreateForEdition($edition, $userId);
            /** @var Collection<int, RentalOrderLine> $existingByEquipId */
            $existingByEquipId = $order->lines()
                ->where('line_type', RentalLineType::Equipment->value)
                ->whereNotNull('equipment_id')
                ->get()
                ->keyBy('equipment_id');

            $updated = 0;
            foreach ($existingByEquipId as $eqId => $line) {
                /** @var EquipmentRequirementItemDTO|null $reqItem */
                $reqItem = $rentalItemsByEquipId[(int) $eqId] ?? null;
                $requiredQty = max(0, (int) ($reqItem?->totalRequiredQuantity ?? 0));

                if ((int) $line->quantity !== $requiredQty) {
                    $this->rentalOrderRepository->updateLine($line, [
                        'quantity' => $requiredQty,
                    ]);
                    $updated++;
                }
            }

            $maxOrder = $this->rentalOrderRepository->getMaxLineDisplayOrder($order, RentalLineType::Equipment->value);
            $added = 0;
            foreach ($rentalItemsByEquipId as $eqId => $reqItem) {
                if ($existingByEquipId->has($eqId)) {
                    continue;
                }

                $requiredQty = max(0, (int) $reqItem->totalRequiredQuantity);
                if ($requiredQty <= 0) {
                    continue;
                }

                $maxOrder += 10;
                $this->rentalOrderRepository->createLine($order, [
                    'line_type' => RentalLineType::Equipment->value,
                    'equipment_id' => $eqId,
                    'name' => $reqItem->name,
                    'unit' => $reqItem->unit !== '' ? $reqItem->unit : '個',
                    'quantity' => $requiredQty,
                    'unit_price' => max(0, (int) ($reqItem->latestRentalUnitPrice ?? 0)),
                    'notes' => null,
                    'display_order' => $maxOrder,
                ]);
                $added++;
            }

            if ($added > 0 || $updated > 0) {
                $this->rentalOrderRepository->updateOrder($order, ['updated_by' => $userId]);
            }

            return [
                'added' => $added,
                'updated' => $updated,
            ];
        });
    }

    /**
     * 明細行の表示順を一括更新
     *
     * @param  array<int, int|string>  $orderedLineIds
     */
    public function reorderLines(FestivalEdition $edition, string $group, array $orderedLineIds, ?int $userId = null): int
    {
        return DB::transaction(function () use ($edition, $group, $orderedLineIds, $userId): int {
            $order = $this->rentalOrderRepository->findByEdition($edition);
            if ($order === null) {
                return 0;
            }

            $updated = $this->rentalOrderRepository->reorderLines($order, $orderedLineIds, $group);
            if ($updated > 0) {
                $this->rentalOrderRepository->updateOrder($order, ['updated_by' => $userId]);
            }

            return $updated;
        });
    }
}
