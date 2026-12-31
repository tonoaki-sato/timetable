<?php

namespace App\Services\Rental;

use App\DTOs\RentalBreakdownColumnDTO;
use App\DTOs\RentalBreakdownMatrixDTO;
use App\DTOs\RentalBreakdownPdfPageDTO;
use App\DTOs\RentalBreakdownRowDTO;
use App\Enums\EquipmentType;
use App\Enums\RentalBreakdownAggregationMode;
use App\Enums\RentalBreakdownDisplayMode;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\RentalOrderLine;
use App\Models\Timetable;
use App\Repositories\Contracts\BoothFacilityMasterRepositoryInterface;
use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Repositories\Contracts\RentalBreakdownGroupRepositoryInterface;
use App\Repositories\Contracts\RentalOrderRepositoryInterface;
use Illuminate\Support\Collection;

class RentalBreakdownService
{
    public const int FIRST_PAGE_MAX_COLUMNS = 4;

    public const int CONTINUATION_PAGE_MAX_COLUMNS = 6;

    public function __construct(
        protected RentalOrderRepositoryInterface $rentalOrderRepository,
        protected RentalBreakdownGroupRepositoryInterface $groupRepository,
        protected BoothFacilityMasterRepositoryInterface $masterRepository,
        protected EquipmentRepositoryInterface $equipmentRepository,
        protected RentalOrderCalculator $calculator,
    ) {}

    public function buildMatrix(FestivalEdition $edition, bool $includeZeroColumns = true): RentalBreakdownMatrixDTO
    {
        $order = $this->rentalOrderRepository->findByEdition($edition);
        $totals = $this->calculator->calculateTotals($order);
        $orderLines = $order?->lines ?? collect();

        $orderEquipmentLines = $orderLines
            ->filter(static fn (RentalOrderLine $line): bool => $line->isEquipment())
            ->values();
        $laborExpenseLines = $orderLines
            ->filter(static fn (RentalOrderLine $line): bool => $line->isExpense())
            ->values();
        $overheadLines = $orderLines
            ->filter(static fn (RentalOrderLine $line): bool => $line->isOverhead())
            ->values();
        $discountLines = $orderLines
            ->filter(static fn (RentalOrderLine $line): bool => $line->isDiscount())
            ->values();

        $groups = $this->groupRepository->getForEdition($edition->id);
        $hasConfiguredGroups = $groups->isNotEmpty();
        $editionMasters = $this->masterRepository->getForFestivalEdition($edition->id);
        $gozaMasters = $editionMasters->filter(
            static fn (BoothFacilityMaster $m): bool => $m->categoryEnum()?->isGozaCategory() ?? false
        )->values();
        $timetables = $edition->timetables()->orderBy('target_date')->orderBy('id')->get();
        $rentalEquipments = $this->equipmentRepository->getRentalOrdered();
        $taxRateTenths = (int) round($totals->taxRate * 10);

        $assignedMasterIds = [];
        $hasAnyAutoGozaGroup = false;
        foreach ($groups as $group) {
            if ($group->auto_include_goza) {
                $hasAnyAutoGozaGroup = true;
            }
            foreach ($group->boothFacilityMasters as $assignedMaster) {
                $assignedMasterIds[(int) $assignedMaster->id] = true;
            }
        }

        // 各表示グループから内訳列（detail column）の数量マップを構築
        $detailColumnMeta = [];
        $detailQuantitiesByKey = [];
        $groupMetas = [];

        foreach ($groups as $group) {
            if (! $group->is_visible) {
                continue;
            }

            $groupKey = 'group_'.$group->id;
            $targetMasters = $group->auto_include_goza ? $gozaMasters : $group->boothFacilityMasters;
            $displayMode = $group->display_mode_enum;
            $aggMode = $group->aggregation_mode_enum;
            $detailKeys = [];

            if ($displayMode === RentalBreakdownDisplayMode::Aggregate) {
                $quantities = $aggMode === RentalBreakdownAggregationMode::PeakDay
                    ? $this->aggregatePeakByDay($targetMasters, $timetables)
                    : $this->aggregateSum($targetMasters);

                if (! $includeZeroColumns && array_sum($quantities) <= 0) {
                    continue;
                }

                $colKey = 'group_agg_'.$group->id;
                $sourceSummary = $group->auto_include_goza
                    ? "ござ市自動対象（{$targetMasters->count()}件・{$aggMode->shortLabel()}）"
                    : "合算（{$targetMasters->count()}件・{$aggMode->shortLabel()}）";

                $detailColumnMeta[$colKey] = [
                    'key' => $colKey,
                    'group_id' => (int) $group->id,
                    'group_key' => $groupKey,
                    'booth_master_id' => null,
                    'column_kind' => 'aggregate',
                    'header_top' => trim((string) ($group->sub_label ?? '')),
                    'header_bottom' => (string) $group->name,
                    'source_summary' => $sourceSummary,
                ];
                $detailQuantitiesByKey[$colKey] = $quantities;
                $detailKeys[] = $colKey;
            } else {
                foreach ($targetMasters as $master) {
                    $quantities = $this->extractRentalQuantitiesForMaster($master);
                    if (! $includeZeroColumns && array_sum($quantities) <= 0) {
                        continue;
                    }

                    $colKey = 'master_'.$group->id.'_'.$master->id;
                    $labels = RentalBreakdownGroupManager::resolveMasterHeaderLabels($master);

                    $detailColumnMeta[$colKey] = [
                        'key' => $colKey,
                        'group_id' => (int) $group->id,
                        'group_key' => $groupKey,
                        'booth_master_id' => (int) $master->id,
                        'column_kind' => 'booth',
                        'header_top' => $labels['top'],
                        'header_bottom' => $labels['bottom'],
                        'source_summary' => $master->presenter()->displayName().'（'.($master->area?->name ?? 'エリア未設定').'）',
                    ];
                    $detailQuantitiesByKey[$colKey] = $quantities;
                    $detailKeys[] = $colKey;
                }
            }

            if ($detailKeys === []) {
                continue;
            }

            $showSummary = $displayMode === RentalBreakdownDisplayMode::Expand && (bool) $group->show_summary_column;
            $columnKeys = $showSummary ? array_merge([$groupKey], $detailKeys) : $detailKeys;

            $groupMetas[] = [
                'id' => (int) $group->id,
                'key' => $groupKey,
                'sub_label' => trim((string) ($group->sub_label ?? '')),
                'name' => (string) $group->name,
                'display_mode' => $displayMode->value,
                'aggregation_mode' => $aggMode->value,
                'show_summary_column' => $showSummary,
                'column_keys' => $columnKeys,
                'detail_column_keys' => $detailKeys,
                'equipment_subtotal' => 0,
                'total_incl_tax' => 0,
            ];
        }

        // 資機材行の構築（発注明細優先＋内訳側のみ存在するレンタル資機材を末尾補完）
        $orderedEquipmentIds = [];
        $baseRows = [];

        foreach ($orderEquipmentLines as $line) {
            $eqId = $line->equipment_id !== null ? (int) $line->equipment_id : null;
            if ($eqId !== null) {
                $orderedEquipmentIds[$eqId] = true;
            }

            $baseRows[] = [
                'row_key' => $eqId !== null ? 'eq_'.$eqId : 'line_'.$line->id,
                'equipment_id' => $eqId,
                'rental_order_line_id' => (int) $line->id,
                'name' => (string) $line->name,
                'specification' => (string) ($line->equipment?->specification ?? ''),
                'unit' => (string) ($line->unit ?: '個'),
                'unit_price' => (int) $line->unit_price,
                'order_quantity' => (int) $line->quantity,
                'order_amount' => (int) $line->subtotal,
                'is_unregistered_in_order' => false,
            ];
        }

        $usedEquipmentIdsInBreakdown = [];
        foreach ($detailQuantitiesByKey as $qtyMap) {
            foreach ($qtyMap as $eqId => $qty) {
                if ($qty > 0 && ! isset($orderedEquipmentIds[$eqId])) {
                    $usedEquipmentIdsInBreakdown[$eqId] = true;
                }
            }
        }

        foreach ($rentalEquipments as $eq) {
            if (! isset($usedEquipmentIdsInBreakdown[(int) $eq->id])) {
                continue;
            }

            $baseRows[] = [
                'row_key' => 'eq_'.$eq->id,
                'equipment_id' => (int) $eq->id,
                'rental_order_line_id' => null,
                'name' => (string) $eq->name,
                'specification' => (string) ($eq->specification ?? ''),
                'unit' => (string) ($eq->unit ?: '個'),
                'unit_price' => (int) ($eq->latestRentalPrice?->unit_price ?? 0),
                'order_quantity' => 0,
                'order_amount' => 0,
                'is_unregistered_in_order' => true,
            ];
        }

        // 列別小計および各行セル構築
        $columnSubtotals = [];
        $equipmentRows = [];
        $discrepancyRows = [];
        $breakdownEquipmentSubtotal = 0;

        foreach ($baseRows as $base) {
            $eqId = $base['equipment_id'];
            $unitPrice = $base['unit_price'];
            $cells = [];
            $rowBreakdownQty = 0;
            $rowBreakdownAmount = 0;

            foreach ($detailColumnMeta as $colKey => $meta) {
                $qty = $eqId !== null ? (int) ($detailQuantitiesByKey[$colKey][$eqId] ?? 0) : 0;
                $amount = $qty * $unitPrice;
                $cells[$colKey] = ['quantity' => $qty, 'amount' => $amount];
                $columnSubtotals[$colKey] = ($columnSubtotals[$colKey] ?? 0) + $amount;
                $rowBreakdownQty += $qty;
                $rowBreakdownAmount += $amount;
            }

            foreach ($groupMetas as $gMeta) {
                if (! $gMeta['show_summary_column']) {
                    continue;
                }
                $sumQty = 0;
                $sumAmount = 0;
                foreach ($gMeta['detail_column_keys'] as $dk) {
                    $sumQty += $cells[$dk]['quantity'] ?? 0;
                    $sumAmount += $cells[$dk]['amount'] ?? 0;
                }
                $gKey = $gMeta['key'];
                $cells[$gKey] = ['quantity' => $sumQty, 'amount' => $sumAmount];
                $columnSubtotals[$gKey] = ($columnSubtotals[$gKey] ?? 0) + $sumAmount;
            }

            $breakdownEquipmentSubtotal += $rowBreakdownAmount;
            $diff = $base['order_quantity'] - $rowBreakdownQty;

            $rowDto = new RentalBreakdownRowDTO(
                rowKey: $base['row_key'],
                equipmentId: $eqId,
                rentalOrderLineId: $base['rental_order_line_id'],
                name: $base['name'],
                specification: $base['specification'],
                unit: $base['unit'],
                unitPrice: $unitPrice,
                orderQuantity: $base['order_quantity'],
                orderAmount: $base['order_amount'],
                breakdownTotalQuantity: $rowBreakdownQty,
                breakdownTotalAmount: $rowBreakdownAmount,
                quantityDiff: $diff,
                isUnregisteredInOrder: $base['is_unregistered_in_order'],
                cells: $cells,
            );

            $equipmentRows[] = $rowDto;
            if ($rowDto->hasDiscrepancy()) {
                $discrepancyRows[] = $rowDto;
            }
        }

        // 列DTOリスト確定
        $allColumns = [];
        foreach ($groupMetas as &$gMeta) {
            $groupSubtotal = 0;
            foreach ($gMeta['detail_column_keys'] as $dk) {
                $groupSubtotal += (int) ($columnSubtotals[$dk] ?? 0);
            }
            $groupTax = self::calculateTax($groupSubtotal, $taxRateTenths);
            $gMeta['equipment_subtotal'] = $groupSubtotal;
            $gMeta['total_incl_tax'] = $groupSubtotal + $groupTax;

            if ($gMeta['show_summary_column']) {
                $allColumns[] = new RentalBreakdownColumnDTO(
                    key: $gMeta['key'],
                    groupId: $gMeta['id'],
                    groupKey: $gMeta['key'],
                    boothMasterId: null,
                    columnKind: 'group_summary',
                    headerTop: $gMeta['sub_label'],
                    headerBottom: $gMeta['name'],
                    sourceSummary: 'グループ計（'.count($gMeta['detail_column_keys']).'列合算）',
                    equipmentSubtotal: $groupSubtotal,
                    laborExpenseSubtotal: 0,
                    rentalTotal: $groupSubtotal,
                    overheadSubtotal: 0,
                    discountSubtotal: 0,
                    subtotalExclTax: $groupSubtotal,
                    taxAmount: $groupTax,
                    totalInclTax: $groupSubtotal + $groupTax,
                );
            }

            foreach ($gMeta['detail_column_keys'] as $dk) {
                $meta = $detailColumnMeta[$dk];
                $subtotal = (int) ($columnSubtotals[$dk] ?? 0);
                $tax = self::calculateTax($subtotal, $taxRateTenths);

                $allColumns[] = new RentalBreakdownColumnDTO(
                    key: $dk,
                    groupId: $meta['group_id'],
                    groupKey: $meta['group_key'],
                    boothMasterId: $meta['booth_master_id'],
                    columnKind: $meta['column_kind'],
                    headerTop: $meta['header_top'],
                    headerBottom: $meta['header_bottom'],
                    sourceSummary: $meta['source_summary'],
                    equipmentSubtotal: $subtotal,
                    laborExpenseSubtotal: 0,
                    rentalTotal: $subtotal,
                    overheadSubtotal: 0,
                    discountSubtotal: 0,
                    subtotalExclTax: $subtotal,
                    taxAmount: $tax,
                    totalInclTax: $subtotal + $tax,
                );
            }
        }
        unset($gMeta);

        $unassignedMasters = $this->detectUnassignedMasters($editionMasters, $assignedMasterIds, $hasAnyAutoGozaGroup);

        $vendorName = ($order?->vendor_name !== null && $order->vendor_name !== '')
            ? $order->vendor_name
            : (string) config('festival.default_rental_vendor', '');

        return new RentalBreakdownMatrixDTO(
            edition: $edition,
            order: $order,
            vendorName: $vendorName,
            totals: $totals,
            groups: $groupMetas,
            columns: $allColumns,
            equipmentRows: $equipmentRows,
            laborExpenseLines: $laborExpenseLines,
            overheadLines: $overheadLines,
            discountLines: $discountLines,
            breakdownEquipmentSubtotal: $breakdownEquipmentSubtotal,
            discrepancyRows: $discrepancyRows,
            unassignedMasters: $unassignedMasters,
            hasConfiguredGroups: $hasConfiguredGroups,
            includeZeroColumns: $includeZeroColumns,
            generatedAt: now()->format('Y年m月d日 H:i'),
        );
    }

    /**
     * A4横PDF用にグループ単位を極力維持しながら複数ページへ分割する
     *
     * @return list<RentalBreakdownPdfPageDTO>
     */
    public function buildPdfPages(RentalBreakdownMatrixDTO $matrix): array
    {
        if ($matrix->columns === []) {
            return [
                new RentalBreakdownPdfPageDTO(
                    pageNumber: 1,
                    totalPages: 1,
                    isFirstPage: true,
                    groupSummaryLabel: '全体合計',
                    columns: [],
                ),
            ];
        }

        $columnsByKey = [];
        foreach ($matrix->columns as $col) {
            $columnsByKey[$col->key] = $col;
        }

        $rawPages = [];
        $currentCols = [];
        $currentLabels = [];

        $maxForPage = static fn (int $pageIdx): int => $pageIdx === 0
            ? self::FIRST_PAGE_MAX_COLUMNS
            : self::CONTINUATION_PAGE_MAX_COLUMNS;

        $flushPage = static function () use (&$rawPages, &$currentCols, &$currentLabels): void {
            if ($currentCols === []) {
                return;
            }
            $rawPages[] = [
                'columns' => $currentCols,
                'label' => implode(' ／ ', array_values(array_unique($currentLabels))),
            ];
            $currentCols = [];
            $currentLabels = [];
        };

        foreach ($matrix->groups as $group) {
            $groupCols = [];
            foreach ($group['column_keys'] as $ck) {
                if (isset($columnsByKey[$ck])) {
                    $groupCols[] = $columnsByKey[$ck];
                }
            }
            if ($groupCols === []) {
                continue;
            }

            $groupLabel = trim($group['sub_label'].' '.$group['name']);
            $currentLimit = $maxForPage(count($rawPages));

            if ($currentCols !== [] && (count($currentCols) + count($groupCols)) > $currentLimit) {
                $flushPage();
                $currentLimit = $maxForPage(count($rawPages));
            }

            if (count($groupCols) <= $currentLimit) {
                foreach ($groupCols as $gc) {
                    $currentCols[] = $gc;
                }
                $currentLabels[] = $groupLabel;

                continue;
            }

            $offset = 0;
            $chunkIndex = 0;
            while ($offset < count($groupCols)) {
                $limit = $maxForPage(count($rawPages));
                $chunk = array_slice($groupCols, $offset, $limit);
                foreach ($chunk as $gc) {
                    $currentCols[] = $gc;
                }
                $currentLabels[] = $chunkIndex === 0 ? $groupLabel : $groupLabel.'（続き）';
                $offset += count($chunk);
                $chunkIndex++;
                $flushPage();
            }
        }

        $flushPage();

        $totalPages = count($rawPages);
        $pages = [];
        foreach ($rawPages as $index => $pageData) {
            $pages[] = new RentalBreakdownPdfPageDTO(
                pageNumber: $index + 1,
                totalPages: $totalPages,
                isFirstPage: $index === 0,
                groupSummaryLabel: $pageData['label'],
                columns: $pageData['columns'],
            );
        }

        return $pages;
    }

    /**
     * @param  Collection<int, BoothFacilityMaster>  $masters
     * @return array<int, int>
     */
    protected function aggregateSum(Collection $masters): array
    {
        $totals = [];
        foreach ($masters as $master) {
            foreach ($this->extractRentalQuantitiesForMaster($master) as $eqId => $qty) {
                $totals[$eqId] = ($totals[$eqId] ?? 0) + $qty;
            }
        }

        return $totals;
    }

    /**
     * @param  Collection<int, BoothFacilityMaster>  $masters
     * @param  Collection<int, Timetable>  $timetables
     * @return array<int, int>
     */
    protected function aggregatePeakByDay(Collection $masters, Collection $timetables): array
    {
        if ($masters->isEmpty()) {
            return [];
        }

        if ($timetables->isEmpty()) {
            return $this->aggregateSum($masters);
        }

        $peaks = [];
        foreach ($timetables->values() as $dayIndex => $tt) {
            /** @var Timetable $tt */
            $dayNumber = $dayIndex + 1;
            $daySums = [];

            foreach ($masters as $master) {
                if (! $master->participationDayEnum()->appliesToDayNumber($dayNumber)) {
                    continue;
                }

                foreach ($this->extractRentalQuantitiesForMaster($master) as $eqId => $qty) {
                    $daySums[$eqId] = ($daySums[$eqId] ?? 0) + $qty;
                }
            }

            foreach ($daySums as $eqId => $qty) {
                if ($qty > ($peaks[$eqId] ?? 0)) {
                    $peaks[$eqId] = $qty;
                }
            }
        }

        return $peaks;
    }

    /**
     * @return array<int, int>
     */
    protected function extractRentalQuantitiesForMaster(BoothFacilityMaster $master): array
    {
        $quantities = [];
        foreach ($master->equipments as $eqRow) {
            $equipment = $eqRow->equipment;
            $qty = (int) $eqRow->quantity;
            if ($equipment === null || $equipment->type !== EquipmentType::Rental->value || $qty <= 0) {
                continue;
            }

            $eqId = (int) $eqRow->equipment_id;
            $quantities[$eqId] = ($quantities[$eqId] ?? 0) + $qty;
        }

        return $quantities;
    }

    /**
     * @param  Collection<int, BoothFacilityMaster>  $editionMasters
     * @param  array<int, true>  $assignedMasterIds
     * @return list<array{id: int, name: string, area_name: string, category_label: string, rental_qty_sum: int}>
     */
    protected function detectUnassignedMasters(
        Collection $editionMasters,
        array $assignedMasterIds,
        bool $hasAnyAutoGozaGroup,
    ): array {
        $unassigned = [];

        foreach ($editionMasters as $master) {
            if (isset($assignedMasterIds[(int) $master->id])) {
                continue;
            }

            if ($hasAnyAutoGozaGroup && ($master->categoryEnum()?->isGozaCategory() ?? false)) {
                continue;
            }

            $qtySum = RentalBreakdownGroupManager::calculateMasterRentalQtySum($master);
            if ($qtySum <= 0) {
                continue;
            }

            $unassigned[] = [
                'id' => (int) $master->id,
                'name' => $master->presenter()->displayName(),
                'area_name' => $master->area?->name ?? 'エリア未設定',
                'category_label' => $master->presenter()->categoryLabel(),
                'rental_qty_sum' => $qtySum,
            ];
        }

        return $unassigned;
    }

    protected static function calculateTax(int $subtotalExclTax, int $taxRateTenths): int
    {
        if ($subtotalExclTax <= 0 || $taxRateTenths <= 0) {
            return 0;
        }

        return intdiv($subtotalExclTax * $taxRateTenths, 1000);
    }
}
