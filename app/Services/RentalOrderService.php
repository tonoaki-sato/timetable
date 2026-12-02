<?php

namespace App\Services;

use App\DTOs\RentalOrderTotalsDTO;
use App\Enums\EquipmentType;
use App\Enums\RentalLineType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\RentalOrder;
use App\Models\RentalOrderLine;
use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Repositories\Contracts\RentalOrderRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RentalOrderService
{
    public function __construct(
        protected RentalOrderRepositoryInterface $rentalOrderRepository,
        protected EquipmentRepositoryInterface $equipmentRepository,
        protected GozaEquipmentAggregationService $gozaAggregationService,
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

        $totals = $this->calculateTotals($order);
        $rentalEquipments = $this->equipmentRepository->getRentalOrdered();

        $registeredEquipmentIds = $equipmentLines
            ->pluck('equipment_id')
            ->filter()
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $availableEquipments = $rentalEquipments
            ->reject(static fn (Equipment $eq): bool => in_array($eq->id, $registeredEquipmentIds, true))
            ->values();

        $gozaAggregated = $this->gozaAggregationService->aggregateForEdition($edition);
        $gozaReferenceMap = [];
        foreach ($gozaAggregated['rental_items'] as $item) {
            $eqId = (int) $item['equipment_id'];
            $qty = (int) $item['total_physical_qty'];
            if ($qty <= 0) {
                continue;
            }
            $gozaReferenceMap[$eqId] = [
                'equipment_id' => $eqId,
                'name' => (string) $item['name'],
                'unit' => (string) ($item['stock_unit'] ?? '個'),
                'qty' => $qty,
                'fee' => (int) $item['total_fee'],
            ];
        }

        $gozaPendingSyncCount = 0;
        $linesByEquipId = $equipmentLines->whereNotNull('equipment_id')->keyBy('equipment_id');
        foreach ($gozaReferenceMap as $eqId => $ref) {
            /** @var RentalOrderLine|null $line */
            $line = $linesByEquipId->get($eqId);
            if ($line === null || (int) $line->goza_quantity !== (int) $ref['qty']) {
                $gozaPendingSyncCount++;
            }
        }
        foreach ($linesByEquipId as $eqId => $line) {
            if (! isset($gozaReferenceMap[$eqId]) && (int) $line->goza_quantity > 0) {
                $gozaPendingSyncCount++;
            }
        }

        $priceDriftCount = $equipmentLines
            ->filter(static fn (RentalOrderLine $line): bool => $line->hasMasterPriceDrift())
            ->count();

        return [
            'edition' => $edition,
            'order' => $order,
            'equipmentLines' => $equipmentLines,
            'expenseLines' => $expenseLines,
            'totals' => $totals,
            'rentalEquipments' => $rentalEquipments,
            'availableEquipments' => $availableEquipments,
            'missingMasterCount' => $availableEquipments->count(),
            'gozaReferenceMap' => $gozaReferenceMap,
            'gozaTotalQty' => (int) ($gozaAggregated['summary']['rental_total_physical_qty'] ?? 0),
            'gozaApprovedAppCount' => (int) ($gozaAggregated['summary']['approved_application_count'] ?? 0),
            'gozaPendingSyncCount' => $gozaPendingSyncCount,
            'priceDriftCount' => $priceDriftCount,
            'sourceEditions' => $this->rentalOrderRepository->getCloneSourceEditions($edition->id),
        ];
    }

    /**
     * 発注プランの税抜小計・消費税（円未満切り捨て）・税込合計を算出
     */
    public function calculateTotals(?RentalOrder $order): RentalOrderTotalsDTO
    {
        $lines = $order?->lines ?? collect();

        $equipmentLines = $lines->filter(static fn (RentalOrderLine $line): bool => $line->isEquipment());
        $expenseLines = $lines->filter(static fn (RentalOrderLine $line): bool => ! $line->isEquipment());

        $equipmentSubtotal = (int) $equipmentLines->sum(static fn (RentalOrderLine $line): int => $line->subtotal);
        $expenseSubtotal = (int) $expenseLines->sum(static fn (RentalOrderLine $line): int => $line->subtotal);
        $subtotalExclTax = max(0, $equipmentSubtotal + $expenseSubtotal);

        $taxRate = $order !== null ? (float) $order->tax_rate : 10.0;
        $taxAmount = (int) floor($subtotalExclTax * ($taxRate / 100));
        $totalInclTax = $subtotalExclTax + $taxAmount;

        $orderedEquipmentItemCount = $equipmentLines
            ->filter(static fn (RentalOrderLine $line): bool => $line->total_quantity > 0)
            ->count();
        $totalEquipmentQuantity = (int) $equipmentLines->sum(static fn (RentalOrderLine $line): int => $line->total_quantity);
        $gozaRentalCostEstimate = (int) $equipmentLines->sum(
            static fn (RentalOrderLine $line): int => (int) $line->goza_quantity * (int) $line->unit_price
        );

        return new RentalOrderTotalsDTO(
            equipmentSubtotal: $equipmentSubtotal,
            expenseSubtotal: $expenseSubtotal,
            subtotalExclTax: $subtotalExclTax,
            taxRate: $taxRate,
            taxAmount: $taxAmount,
            totalInclTax: $totalInclTax,
            orderedEquipmentItemCount: $orderedEquipmentItemCount,
            totalEquipmentQuantity: $totalEquipmentQuantity,
            expenseLineCount: $expenseLines->count(),
            gozaRentalCostEstimate: $gozaRentalCostEstimate,
        );
    }

    /**
     * 発注基本情報・ステータス・消費税率の更新
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateOrder(FestivalEdition $edition, array $validated, ?int $userId = null): RentalOrder
    {
        $order = $this->rentalOrderRepository->firstOrCreateForEdition($edition, $userId);

        $this->rentalOrderRepository->updateOrder($order, [
            'vendor_name' => (string) $validated['vendor_name'],
            'status' => (string) $validated['status'],
            'tax_rate' => round((float) $validated['tax_rate'], 1),
            'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                ? trim((string) $validated['notes'])
                : null,
            'updated_by' => $userId,
        ]);

        return $order->fresh() ?? $order;
    }

    /**
     * 資機材マスターのレンタル区分品目のうち未登録分を一括展開
     */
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
                    'goza_quantity' => 0,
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
     * 明細行（資機材／諸経費／値引き）の新規追加
     *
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
            $gozaQuantity = 0;

            if ($lineType === RentalLineType::Equipment) {
                $rawEquipId = isset($validated['equipment_id']) && $validated['equipment_id'] !== ''
                    ? (int) $validated['equipment_id']
                    : null;

                if ($rawEquipId !== null) {
                    /** @var Equipment|null $equipment */
                    $equipment = Equipment::with('latestRentalPrice')->find($rawEquipId);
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
                $gozaQuantity = max(0, (int) ($validated['goza_quantity'] ?? 0));
            } elseif ($lineType === RentalLineType::Expense) {
                $unitPrice = abs((int) ($unitPrice ?? 0));
            } else {
                // 値引き・調整行は常に負単価へ正規化
                $unitPrice = -abs((int) ($unitPrice ?? 0));
            }

            if ($unit === '') {
                $unit = $lineType === RentalLineType::Equipment ? '個' : '式';
            }

            $maxOrder = $this->rentalOrderRepository->getMaxLineDisplayOrder($order, $lineType->value);

            $line = $this->rentalOrderRepository->createLine($order, [
                'line_type' => $lineType->value,
                'equipment_id' => $equipmentId,
                'name' => $name,
                'unit' => $unit,
                'quantity' => max(0, (int) ($validated['quantity'] ?? 0)),
                'goza_quantity' => $gozaQuantity,
                'unit_price' => $unitPrice,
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
     * 明細行の個別更新
     *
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

            $rawPrice = (int) ($validated['unit_price'] ?? 0);
            $unitPrice = match ($lineType) {
                RentalLineType::Equipment, RentalLineType::Expense => abs($rawPrice),
                RentalLineType::Discount => -abs($rawPrice),
            };

            $gozaQty = $lineType === RentalLineType::Equipment
                ? max(0, (int) ($validated['goza_quantity'] ?? $line->goza_quantity))
                : 0;

            $this->rentalOrderRepository->updateLine($line, [
                'line_type' => $lineType->value,
                'name' => trim((string) $validated['name']),
                'unit' => trim((string) $validated['unit']),
                'quantity' => max(0, (int) $validated['quantity']),
                'goza_quantity' => $gozaQty,
                'unit_price' => $unitPrice,
                'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                    ? trim((string) $validated['notes'])
                    : null,
            ]);

            if ($line->rentalOrder !== null) {
                $this->rentalOrderRepository->updateOrder($line->rentalOrder, ['updated_by' => $userId]);
            }

            return $line->fresh() ?? $line;
        });
    }

    /**
     * 明細行の削除
     */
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
     * 資機材明細の数量・適用単価を一括保存
     *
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
                    'goza_quantity' => max(0, (int) ($row['goza_quantity'] ?? $line->goza_quantity)),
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

    /**
     * ござ市確定集計のレンタル必要数量を goza_quantity へ非破壊同期
     *
     * @return array{updated: int, created: int}
     */
    public function syncGozaQuantities(FestivalEdition $edition, ?int $userId = null): array
    {
        $aggregated = $this->gozaAggregationService->aggregateForEdition($edition);
        $neededByEquipmentId = [];
        foreach ($aggregated['rental_items'] as $item) {
            $eqId = (int) $item['equipment_id'];
            $neededByEquipmentId[$eqId] = max(0, (int) $item['total_physical_qty']);
        }

        return DB::transaction(function () use ($edition, $neededByEquipmentId, $userId): array {
            $order = $this->rentalOrderRepository->firstOrCreateForEdition($edition, $userId);
            $existingLines = $order->lines()
                ->where('line_type', RentalLineType::Equipment->value)
                ->whereNotNull('equipment_id')
                ->get()
                ->keyBy('equipment_id');

            $updated = 0;
            $created = 0;

            foreach ($existingLines as $eqId => $line) {
                $newGozaQty = $neededByEquipmentId[(int) $eqId] ?? 0;
                if ((int) $line->goza_quantity !== $newGozaQty) {
                    $this->rentalOrderRepository->updateLine($line, [
                        'goza_quantity' => $newGozaQty,
                    ]);
                    $updated++;
                }
            }

            $maxOrder = $this->rentalOrderRepository->getMaxLineDisplayOrder($order, RentalLineType::Equipment->value);
            foreach ($neededByEquipmentId as $eqId => $qty) {
                if ($qty <= 0 || $existingLines->has($eqId)) {
                    continue;
                }

                /** @var Equipment|null $equipment */
                $equipment = Equipment::with('latestRentalPrice')->find($eqId);
                if ($equipment === null || $equipment->type !== EquipmentType::Rental->value) {
                    continue;
                }

                $maxOrder += 10;
                $this->rentalOrderRepository->createLine($order, [
                    'line_type' => RentalLineType::Equipment->value,
                    'equipment_id' => $equipment->id,
                    'name' => $equipment->name,
                    'unit' => $equipment->unit ?: '個',
                    'quantity' => 0,
                    'goza_quantity' => $qty,
                    'unit_price' => (int) ($equipment->latestRentalPrice?->unit_price ?? 0),
                    'notes' => 'ござ市確定需要より自動追加',
                    'display_order' => $maxOrder,
                ]);
                $created++;
            }

            if ($updated > 0 || $created > 0) {
                $this->rentalOrderRepository->updateOrder($order, ['updated_by' => $userId]);
            }

            return [
                'updated' => $updated,
                'created' => $created,
            ];
        });
    }

    /**
     * 現行マスター単価を回次明細へ一括反映
     */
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
}
