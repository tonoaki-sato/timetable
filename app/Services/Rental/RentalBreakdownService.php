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
    public const float PDF_PRINTABLE_WIDTH_MM = 283.0;

    public const float PDF_CELL_BOX_OVERHEAD_MM = 1.6;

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
        $visibleKeysByGroup = [];

        foreach ($groups as $group) {
            if (! $group->is_visible) {
                continue;
            }

            $groupKey = 'group_'.$group->id;
            $targetMasters = $group->auto_include_goza ? $gozaMasters : $group->boothFacilityMasters;
            $displayMode = $group->display_mode_enum;
            $aggMode = $group->aggregation_mode_enum;
            $calcDetailKeys = [];
            $visibleDetailKeys = [];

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
                $calcDetailKeys[] = $colKey;
                $visibleDetailKeys[] = $colKey;
            } else {
                foreach ($targetMasters as $master) {
                    $quantities = $this->extractRentalQuantitiesForMaster($master);
                    $qtySum = array_sum($quantities);
                    $isItemVisible = (bool) ($master->pivot?->is_visible ?? true);
                    $colKey = 'master_'.$group->id.'_'.$master->id;

                    // 非表示アイテムでも数量がある場合は集計（グループ計・全体内訳計・差分）に必ず含める
                    if ($qtySum > 0 || ($isItemVisible && $includeZeroColumns)) {
                        $detailQuantitiesByKey[$colKey] = $quantities;
                        $calcDetailKeys[] = $colKey;
                    }

                    if (! $isItemVisible || (! $includeZeroColumns && $qtySum <= 0)) {
                        continue;
                    }

                    $labels = RentalBreakdownGroupManager::resolveMasterHeaderLabels($master);
                    $customTop = trim((string) ($master->pivot?->custom_header_top ?? ''));
                    $customBottom = trim((string) ($master->pivot?->custom_header_bottom ?? ''));

                    $detailColumnMeta[$colKey] = [
                        'key' => $colKey,
                        'group_id' => (int) $group->id,
                        'group_key' => $groupKey,
                        'booth_master_id' => (int) $master->id,
                        'column_kind' => 'booth',
                        'header_top' => $customTop !== '' ? $customTop : $labels['top'],
                        'header_bottom' => $customBottom !== '' ? $customBottom : $labels['bottom'],
                        'source_summary' => $master->presenter()->displayName().'（'.($master->area?->name ?? 'エリア未設定').'）',
                    ];
                    $visibleDetailKeys[] = $colKey;
                }
            }

            if ($calcDetailKeys === []) {
                continue;
            }

            $showSummary = $displayMode === RentalBreakdownDisplayMode::Expand && (bool) $group->show_summary_column;
            $columnKeys = $showSummary ? array_merge([$groupKey], $visibleDetailKeys) : $visibleDetailKeys;
            if ($columnKeys === []) {
                continue;
            }

            $visibleKeysByGroup[$groupKey] = $visibleDetailKeys;

            $groupMetas[] = [
                'id' => (int) $group->id,
                'key' => $groupKey,
                'sub_label' => trim((string) ($group->sub_label ?? '')),
                'name' => (string) $group->name,
                'display_mode' => $displayMode->value,
                'aggregation_mode' => $aggMode->value,
                'show_summary_column' => $showSummary,
                'column_keys' => $columnKeys,
                'detail_column_keys' => $calcDetailKeys,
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

            foreach ($detailQuantitiesByKey as $colKey => $qtyMap) {
                $qty = $eqId !== null ? (int) ($qtyMap[$eqId] ?? 0) : 0;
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

            foreach ($visibleKeysByGroup[$gMeta['key']] ?? [] as $dk) {
                if (! isset($detailColumnMeta[$dk])) {
                    continue;
                }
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
     * A4横PDF用に固定枠・内訳列それぞれの見出し・内容幅を動的算出し、283mmに収まる列数で連続詰めする
     *
     * @return list<RentalBreakdownPdfPageDTO>
     */
    public function buildPdfPages(RentalBreakdownMatrixDTO $matrix, string $densityClass = 'density-compact'): array
    {
        $fixed = $this->calculatePdfFixedColumnWidths($matrix, $densityClass);

        if ($matrix->columns === []) {
            return [
                new RentalBreakdownPdfPageDTO(
                    pageNumber: 1,
                    totalPages: 1,
                    isFirstPage: true,
                    groupSummaryLabel: '全体合計',
                    columns: [],
                    fixedWidths: $fixed['p1']['css'],
                    columnWidths: [],
                ),
            ];
        }

        $groupLabelByKey = [];
        foreach ($matrix->groups as $group) {
            $groupLabelByKey[$group['key']] = trim($group['sub_label'].' '.$group['name']);
        }

        $allColumns = array_values($matrix->columns);
        $allWidths = array_map(
            fn (RentalBreakdownColumnDTO $col): array => $this->calculatePdfDynamicColumnWidth($matrix, $col, $densityClass),
            $allColumns
        );

        $p1Budget = max(40.0, self::PDF_PRINTABLE_WIDTH_MM - $fixed['p1']['outer_total']);
        $pnBudget = max(40.0, self::PDF_PRINTABLE_WIDTH_MM - $fixed['pn']['outer_total']);

        $rawPages = [];
        $offset = 0;
        $totalColumnCount = count($allColumns);
        $seenGroupKeys = [];

        while ($offset < $totalColumnCount) {
            $isFirstPage = $rawPages === [];
            $budget = $isFirstPage ? $p1Budget : $pnBudget;
            $chunk = [];
            $chunkWidths = [];
            $usedMm = 0.0;

            while ($offset < $totalColumnCount) {
                $nextOuter = $allWidths[$offset]['outer_mm'];
                if ($chunk !== [] && ($usedMm + $nextOuter) > ($budget + 0.001)) {
                    break;
                }
                $chunk[] = $allColumns[$offset];
                $chunkWidths[] = $allWidths[$offset];
                $usedMm += $nextOuter;
                $offset++;
            }

            $pageGroupKeys = [];
            $pageLabels = [];
            foreach ($chunk as $col) {
                if (isset($pageGroupKeys[$col->groupKey])) {
                    continue;
                }
                $pageGroupKeys[$col->groupKey] = true;
                $baseLabel = $groupLabelByKey[$col->groupKey] ?? '';
                if ($baseLabel === '') {
                    continue;
                }
                $pageLabels[] = isset($seenGroupKeys[$col->groupKey])
                    ? $baseLabel.'（続き）'
                    : $baseLabel;
            }

            foreach (array_keys($pageGroupKeys) as $gKey) {
                $seenGroupKeys[$gKey] = true;
            }

            $rawPages[] = [
                'is_first' => $isFirstPage,
                'columns' => $chunk,
                'column_widths' => $chunkWidths,
                'fixed_widths' => $isFirstPage ? $fixed['p1']['css'] : $fixed['pn']['css'],
                'label' => $pageLabels !== [] ? implode(' ／ ', $pageLabels) : '内訳',
            ];
        }

        $totalPages = count($rawPages);
        $pages = [];
        foreach ($rawPages as $index => $pageData) {
            $pages[] = new RentalBreakdownPdfPageDTO(
                pageNumber: $index + 1,
                totalPages: $totalPages,
                isFirstPage: $pageData['is_first'],
                groupSummaryLabel: $pageData['label'],
                columns: $pageData['columns'],
                fixedWidths: $pageData['fixed_widths'],
                columnWidths: $pageData['column_widths'],
            );
        }

        return $pages;
    }

    /**
     * 固定枠（1p: 6列 / 2p以降: 3列）の必要幅を実データから動的算出する
     *
     * @return array{
     *   p1: array{outer_total: float, css: array{name: float, spec: float, qty: float, unit: float, price: float, amt: float}},
     *   pn: array{outer_total: float, css: array{name: float, unit: float, price: float}}
     * }
     */
    protected function calculatePdfFixedColumnWidths(RentalBreakdownMatrixDTO $matrix, string $densityClass): array
    {
        $charMm = self::pdfCharWidthMm($densityClass);
        $taxRate = $matrix->totals->taxRate;
        $taxLabelRate = number_format($taxRate, $taxRate == floor($taxRate) ? 0 : 1);

        $nameSamples = ['品　　名', '資機材費　計', '労務費等　計', 'レンタル費用計', '合計', "消費税{$taxLabelRate}%", '税込合計（請求額）'];
        $specSamples = ['規格・寸法'];
        $qtySamples = ['数量'];
        $unitSamples = ['単位'];
        $priceSamples = ['単価'];
        $amtSamples = [
            '金額',
            number_format($matrix->totals->equipmentSubtotal),
            number_format($matrix->totals->laborExpenseSubtotal),
            number_format($matrix->totals->overheadBaseSubtotal),
            number_format($matrix->totals->subtotalExclTax),
            number_format($matrix->totals->taxAmount),
            number_format($matrix->totals->totalInclTax),
        ];

        foreach ($matrix->activeEquipmentRows() as $row) {
            $nameSamples[] = $row->name;
            $specSamples[] = $row->specification;
            $qtySamples[] = number_format($row->orderQuantity);
            $unitSamples[] = $row->unit;
            $priceSamples[] = number_format($row->unitPrice);
            $amtSamples[] = number_format($row->orderAmount);
        }

        foreach ($matrix->laborExpenseLines as $exp) {
            $nameSamples[] = (string) $exp->name;
            $specSamples[] = (string) ($exp->notes ?? '');
            $qtySamples[] = number_format($exp->quantity);
            $unitSamples[] = (string) $exp->unit;
            $priceSamples[] = number_format($exp->unit_price);
            $amtSamples[] = number_format($matrix->totals->lineSubtotal($exp));
        }

        foreach ($matrix->overheadLines as $ov) {
            $rate = $ov->presenter()->formattedRate();
            $nameSamples[] = (string) $ov->name;
            $specSamples[] = "上記計の{$rate}%";
            $qtySamples[] = number_format($ov->quantity);
            $unitSamples[] = '-';
            $priceSamples[] = "{$rate}%";
            $amtSamples[] = number_format($matrix->totals->lineSubtotal($ov));
        }

        foreach ($matrix->discountLines as $disc) {
            $nameSamples[] = (string) $disc->name;
            $specSamples[] = (string) ($disc->notes ?? '');
            $qtySamples[] = number_format($disc->quantity);
            $unitSamples[] = '-';
            $priceSamples[] = number_format($disc->unit_price);
            $amtSamples[] = number_format($matrix->totals->lineSubtotal($disc));
        }

        $computeOuter = static function (array $samples, float $minMm, float $maxMm) use ($charMm): float {
            $maxUnits = 0.0;
            foreach ($samples as $sample) {
                $units = self::estimateVisualUnits((string) $sample);
                if ($units > $maxUnits) {
                    $maxUnits = $units;
                }
            }
            $rawMm = ceil(($maxUnits * $charMm + 2.4) * 2) / 2;

            return min($maxMm, max($minMm, $rawMm));
        };

        $nameOuter = $computeOuter($nameSamples, 22.0, 52.0);
        $specOuter = $computeOuter($specSamples, 14.0, 34.0);
        $qtyOuter = $computeOuter($qtySamples, 8.5, 15.0);
        $unitOuter = $computeOuter($unitSamples, 7.5, 12.0);
        $priceOuter = $computeOuter($priceSamples, 11.5, 20.0);
        $amtOuter = $computeOuter($amtSamples, 14.0, 24.0);

        $toCss = static fn (float $outer): float => round(max(4.0, $outer - self::PDF_CELL_BOX_OVERHEAD_MM), 1);

        return [
            'p1' => [
                'outer_total' => round($nameOuter + $specOuter + $qtyOuter + $unitOuter + $priceOuter + $amtOuter, 1),
                'css' => [
                    'name' => $toCss($nameOuter),
                    'spec' => $toCss($specOuter),
                    'qty' => $toCss($qtyOuter),
                    'unit' => $toCss($unitOuter),
                    'price' => $toCss($priceOuter),
                    'amt' => $toCss($amtOuter),
                ],
            ],
            'pn' => [
                'outer_total' => round($nameOuter + $unitOuter + $priceOuter, 1),
                'css' => [
                    'name' => $toCss($nameOuter),
                    'unit' => $toCss($unitOuter),
                    'price' => $toCss($priceOuter),
                ],
            ],
        ];
    }

    /**
     * 内訳1列（数量・金額ペア）の必要幅を見出し・最大数値から動的算出する
     *
     * @return array{outer_mm: float, qty_css_mm: float, amt_css_mm: float}
     */
    protected function calculatePdfDynamicColumnWidth(
        RentalBreakdownMatrixDTO $matrix,
        RentalBreakdownColumnDTO $col,
        string $densityClass,
    ): array {
        $charMm = self::pdfCharWidthMm($densityClass);

        $maxHeaderUnits = max(
            self::estimateVisualUnits($col->headerTop),
            self::estimateVisualUnits($col->headerBottom),
        );
        $headerOuterMm = ceil(($maxHeaderUnits * $charMm + 2.8) * 2) / 2;

        $maxQtyUnits = self::estimateVisualUnits('数量');
        $maxAmtUnits = max(
            self::estimateVisualUnits('金額'),
            self::estimateVisualUnits(number_format($col->equipmentSubtotal)),
            self::estimateVisualUnits(number_format($col->rentalTotal)),
            self::estimateVisualUnits(number_format($col->subtotalExclTax)),
            self::estimateVisualUnits(number_format($col->taxAmount)),
            self::estimateVisualUnits(number_format($col->totalInclTax)),
        );

        foreach ($matrix->activeEquipmentRows() as $row) {
            $cell = $row->cellFor($col->key);
            if ($cell['quantity'] > 0) {
                $maxQtyUnits = max($maxQtyUnits, self::estimateVisualUnits(number_format($cell['quantity'])));
            }
            $maxAmtUnits = max($maxAmtUnits, self::estimateVisualUnits(number_format($cell['amount'])));
        }

        $minQtyOuter = max(10.0, ceil(($maxQtyUnits * $charMm + 2.4) * 2) / 2);
        $minAmtOuter = max(16.0, ceil(($maxAmtUnits * $charMm + 2.4) * 2) / 2);

        $outerMm = min(68.0, max($headerOuterMm, $minQtyOuter + $minAmtOuter));
        $outerMm = ceil($outerMm * 2) / 2;

        $qtyOuter = max($minQtyOuter, min(14.0, round($outerMm * 0.34, 1)));
        if (($outerMm - $qtyOuter) < $minAmtOuter) {
            $qtyOuter = max(10.0, round($outerMm - $minAmtOuter, 1));
        }
        $amtOuter = round($outerMm - $qtyOuter, 1);

        return [
            'outer_mm' => round($outerMm, 1),
            'qty_css_mm' => round(max(4.0, $qtyOuter - self::PDF_CELL_BOX_OVERHEAD_MM), 1),
            'amt_css_mm' => round(max(6.0, $amtOuter - self::PDF_CELL_BOX_OVERHEAD_MM), 1),
        ];
    }

    protected static function pdfCharWidthMm(string $densityClass): float
    {
        return match ($densityClass) {
            'density-normal' => 2.20,
            'density-tight' => 1.80,
            default => 2.02,
        };
    }

    /**
     * 文字列の視覚幅（全角=1.0、半角=0.58）を見積もる
     */
    protected static function estimateVisualUnits(string $text): float
    {
        if ($text === '') {
            return 0.0;
        }

        $units = 0.0;
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($chars as $char) {
            $units += mb_strwidth($char, 'UTF-8') >= 2 ? 1.0 : 0.58;
        }

        return $units;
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
