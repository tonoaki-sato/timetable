<?php

namespace App\Services;

use App\DTOs\EquipmentRequirementItemDTO;
use App\DTOs\EquipmentRequirementSummaryDTO;
use App\Enums\EquipmentType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\Timetable;
use App\Repositories\Contracts\FestivalEditionEquipmentRepositoryInterface;

class EquipmentRequirementAggregationService
{
    public function __construct(
        protected GozaEquipmentAggregationService $gozaAggregationService,
        protected ConeMapService $coneMapService,
        protected FestivalEditionEquipmentRepositoryInterface $editionEquipmentRepository,
    ) {}

    /**
     * 指定開催回次の全資機材必要数を、ござ市確定申込・現場配置（非ござ市）・配置図・消火器算定および
     * 年次機材管理テーブル（festival_edition_equipments）から集計する。
     *
     * @return array{
     *   edition: ?FestivalEdition,
     *   committee_items: array<int, EquipmentRequirementItemDTO>,
     *   rental_items: array<int, EquipmentRequirementItemDTO>,
     *   personal_items: array<int, EquipmentRequirementItemDTO>,
     *   daily_breakdown: array<int, array{
     *     timetable_id: int,
     *     name: string,
     *     target_date: ?string,
     *     extinguisher_count: int,
     *     cone_counts: array<string, int>,
     *     booth_equipment_qty: int
     *   }>,
     *   summary: EquipmentRequirementSummaryDTO
     * }
     */
    public function aggregateForEdition(?FestivalEdition $edition): array
    {
        if ($edition === null) {
            return $this->emptyResult();
        }

        $equipments = Equipment::query()
            ->with(['storageLocation', 'ownerStaff', 'latestRentalPrice'])
            ->ordered()
            ->get();

        $editionEquipmentMap = $this->editionEquipmentRepository->getMapByEquipmentId($edition);

        $codeToEquipmentId = [];
        foreach ($equipments as $eq) {
            if ($eq->code !== null && $eq->code !== '') {
                $codeToEquipmentId[$eq->code] = $eq->id;
            }
        }

        // 1. ござ市確定申込分（全日程で継続貸出・単一回次集計）
        $gozaAgg = $this->gozaAggregationService->aggregateForEdition($edition);
        $gozaByEquipId = [];
        foreach (array_merge($gozaAgg['committee_items'], $gozaAgg['rental_items'], $gozaAgg['other_items']) as $row) {
            $eqId = (int) $row['equipment_id'];
            $qty = (int) $row['total_physical_qty'];
            if ($qty <= 0 && empty($row['breakdowns'])) {
                continue;
            }
            $gozaByEquipId[$eqId] = [
                'qty' => $qty,
                'breakdowns' => $row['breakdowns'] ?? [],
            ];
        }

        // 2. 対象開催回次の運行日一覧
        $timetables = $edition->timetables()->orderBy('target_date')->orderBy('id')->get();
        $timetableIds = $timetables->pluck('id')->all();

        // 3. 非ござ市ブース・現場設備（layout_item_equipments）を運行日ごとに集計
        $mapsByTimetableId = $timetableIds !== []
            ? LayoutMap::query()->whereIn('timetable_id', $timetableIds)->get()->keyBy('timetable_id')
            : collect();
        $mapIds = $mapsByTimetableId->pluck('id')->all();

        $layoutItemsByMapId = $mapIds !== []
            ? LayoutItem::query()
                ->whereIn('layout_map_id', $mapIds)
                ->whereNull('goza_application_id')
                ->whereHas('equipments')
                ->with(['equipments.equipment', 'area'])
                ->orderBy('display_order')
                ->orderBy('code')
                ->get()
                ->groupBy('layout_map_id')
            : collect();

        $boothByDayEquip = [];
        $boothTotalByDay = [];
        foreach ($timetables as $tt) {
            $map = $mapsByTimetableId->get($tt->id);
            $boothTotalByDay[$tt->id] = 0;
            if ($map === null) {
                continue;
            }
            foreach ($layoutItemsByMapId->get($map->id, collect()) as $layoutItem) {
                /** @var LayoutItem $layoutItem */
                $itemLabel = "[{$layoutItem->code}] ".$layoutItem->presenter()->displayName();
                foreach ($layoutItem->equipments as $le) {
                    $eqId = (int) $le->equipment_id;
                    $qty = (int) $le->quantity;
                    if ($qty <= 0) {
                        continue;
                    }
                    $boothByDayEquip[$tt->id][$eqId]['qty'] = ($boothByDayEquip[$tt->id][$eqId]['qty'] ?? 0) + $qty;
                    $boothByDayEquip[$tt->id][$eqId]['items'][] = [
                        'label' => $itemLabel,
                        'quantity' => $qty,
                        'unit' => $le->equipment?->unit ?: '個',
                        'notes' => $le->notes,
                    ];
                    $boothTotalByDay[$tt->id] += $qty;
                }
            }
        }

        // 4. カラーコーン配置図（運行日ごと・確定コード別）
        $coneSummary = $this->coneMapService->getEditionPlacementSummary($edition);
        $coneByDayEquip = [];
        foreach ($coneSummary['by_timetable'] as $ttId => $coneDay) {
            foreach ($coneDay['counts_by_code'] as $code => $qty) {
                $eqId = $codeToEquipmentId[$code] ?? null;
                if ($eqId === null || $qty <= 0) {
                    continue;
                }
                $coneByDayEquip[$ttId][$eqId] = ($coneByDayEquip[$ttId][$eqId] ?? 0) + (int) $qty;
            }
        }

        // 5. 消火器算定（運行日ごと・確定コード safety_extinguisher）
        $extinguisherEqId = $codeToEquipmentId[Equipment::CODE_SAFETY_EXTINGUISHER] ?? null;
        $extByDay = [];
        foreach ($gozaAgg['extinguisher_by_timetable'] as $extDay) {
            $extByDay[(int) $extDay['timetable_id']] = (int) $extDay['count'];
        }

        // 6. 資機材ごとの最終必要数・在庫/持込過不足算出
        $committeeItems = [];
        $rentalItems = [];
        $personalItems = [];

        $gozaSummaryUrl = route('goza.equipments.summary', ['festival_edition_id' => $edition->id]);

        foreach ($equipments as $equipment) {
            $eqId = $equipment->id;
            $unit = $equipment->unit ?: '個';
            $gozaQty = (int) ($gozaByEquipId[$eqId]['qty'] ?? 0);

            $peakTotal = 0;
            $peakBoothQty = 0;
            $peakCalcQty = 0;
            $peakTimetable = null;
            $peakDayNames = [];

            foreach ($timetables as $tt) {
                /** @var Timetable $tt */
                $bQty = (int) ($boothByDayEquip[$tt->id][$eqId]['qty'] ?? 0);
                $cConeQty = (int) ($coneByDayEquip[$tt->id][$eqId] ?? 0);
                $cExtQty = ($extinguisherEqId !== null && $eqId === $extinguisherEqId)
                    ? (int) ($extByDay[$tt->id] ?? 0)
                    : 0;
                $calcQty = $cConeQty + $cExtQty;
                $dayTotal = $bQty + $calcQty;

                if ($dayTotal > $peakTotal) {
                    $peakTotal = $dayTotal;
                    $peakBoothQty = $bQty;
                    $peakCalcQty = $calcQty;
                    $peakTimetable = $tt;
                    $peakDayNames = [$tt->name];
                } elseif ($dayTotal > 0 && $dayTotal === $peakTotal) {
                    $peakDayNames[] = $tt->name;
                }
            }

            $autoRequired = $gozaQty + $peakTotal;

            /** @var FestivalEditionEquipment|null $editionRecord */
            $editionRecord = $editionEquipmentMap->get($eqId);
            $manualRequired = $editionRecord?->required_quantity;
            $totalRequired = $manualRequired ?? $autoRequired;

            $stockQuantity = $equipment->isCommittee() ? $editionRecord?->stock_quantity : null;
            $bringInQuantity = $equipment->isPersonal() ? $editionRecord?->bring_in_quantity : null;

            $shortageOrSurplus = null;
            if ($equipment->isCommittee() && $stockQuantity !== null) {
                $shortageOrSurplus = $stockQuantity - $totalRequired;
            } elseif ($equipment->isPersonal() && $bringInQuantity !== null) {
                $shortageOrSurplus = $bringInQuantity - $totalRequired;
            }

            $peakDayLabel = $peakDayNames !== [] ? implode('・', $peakDayNames) : null;

            $breakdowns = [];
            if ($gozaQty > 0) {
                $planDetails = [];
                foreach ($gozaByEquipId[$eqId]['breakdowns'] ?? [] as $b) {
                    $planDetails[] = "{$b['name']} {$b['requested_qty']}{$b['unit_label']}";
                }
                $breakdowns[] = [
                    'source' => 'goza',
                    'label' => 'ござ市 貸出確定分',
                    'quantity' => $gozaQty,
                    'unit' => $unit,
                    'detail' => $planDetails !== [] ? implode(' / ', $planDetails) : '確定申込集計',
                    'url' => $gozaSummaryUrl,
                ];
            }

            if ($peakTimetable !== null && $peakBoothQty > 0) {
                $layoutUrl = route('timetables.layouts.index', $peakTimetable);
                foreach ($boothByDayEquip[$peakTimetable->id][$eqId]['items'] ?? [] as $boothRow) {
                    $detailText = $peakDayLabel ? "{$peakDayLabel}" : $peakTimetable->name;
                    if (! empty($boothRow['notes'])) {
                        $detailText .= " ({$boothRow['notes']})";
                    }
                    $breakdowns[] = [
                        'source' => 'booth',
                        'label' => $boothRow['label'],
                        'quantity' => (int) $boothRow['quantity'],
                        'unit' => $unit,
                        'detail' => $detailText,
                        'url' => $layoutUrl,
                    ];
                }
            }

            if ($peakTimetable !== null) {
                $conePeakQty = (int) ($coneByDayEquip[$peakTimetable->id][$eqId] ?? 0);
                if ($conePeakQty > 0) {
                    $breakdowns[] = [
                        'source' => 'cone_map',
                        'label' => 'カラーコーン配置図',
                        'quantity' => $conePeakQty,
                        'unit' => $unit,
                        'detail' => $peakDayLabel ? "{$peakDayLabel} 最大配置" : $peakTimetable->name,
                        'url' => route('timetables.cone-maps.editor', $peakTimetable),
                    ];
                }

                $extPeakQty = ($extinguisherEqId !== null && $eqId === $extinguisherEqId)
                    ? (int) ($extByDay[$peakTimetable->id] ?? 0)
                    : 0;
                if ($extPeakQty > 0) {
                    $breakdowns[] = [
                        'source' => 'extinguisher',
                        'label' => '消火器4ルール算定',
                        'quantity' => $extPeakQty,
                        'unit' => $unit,
                        'detail' => $peakDayLabel ? "{$peakDayLabel} 最大算定" : $peakTimetable->name,
                        'url' => route('timetables.goza.extinguishers.index', $peakTimetable),
                    ];
                }
            }

            $latestUnitPrice = $equipment->isRental() && $equipment->latestRentalPrice !== null
                ? (int) $equipment->latestRentalPrice->unit_price
                : null;
            $estimatedSubtotal = $latestUnitPrice !== null ? $totalRequired * $latestUnitPrice : 0;

            $storageLabel = $equipment->presenter()->resolvedStorageLocationLabel();
            $ownerStaffName = $equipment->isPersonal() ? $equipment->ownerStaff?->name : null;

            $dto = new EquipmentRequirementItemDTO(
                equipment: $equipment,
                equipmentId: $eqId,
                code: $equipment->code,
                name: $equipment->name,
                specification: $equipment->specification,
                type: $equipment->type,
                unit: $unit,
                storageLocationName: $storageLabel,
                ownerStaffName: $ownerStaffName,
                gozaQuantity: $gozaQty,
                boothPeakQuantity: $peakBoothQty,
                calculatedPeakQuantity: $peakCalcQty,
                autoRequiredQuantity: $autoRequired,
                manualRequiredQuantity: $manualRequired,
                totalRequiredQuantity: $totalRequired,
                stockQuantity: $stockQuantity,
                bringInQuantity: $bringInQuantity,
                shortageOrSurplus: $shortageOrSurplus,
                editionNotes: $editionRecord?->notes,
                peakDayLabel: $peakDayLabel,
                latestRentalUnitPrice: $latestUnitPrice,
                estimatedRentalSubtotal: $estimatedSubtotal,
                breakdowns: $breakdowns,
            );

            match ($equipment->type_enum) {
                EquipmentType::Committee => $committeeItems[] = $dto,
                EquipmentType::Rental => $rentalItems[] = $dto,
                EquipmentType::Personal => $personalItems[] = $dto,
            };
        }

        // 7. 開催日別サマリー配列構築
        $dailyBreakdown = [];
        foreach ($timetables as $tt) {
            $dailyBreakdown[] = [
                'timetable_id' => $tt->id,
                'name' => $tt->name,
                'target_date' => $tt->target_date?->format('Y-m-d'),
                'extinguisher_count' => (int) ($extByDay[$tt->id] ?? 0),
                'cone_counts' => $coneSummary['by_timetable'][$tt->id]['counts_by_code'] ?? [],
                'booth_equipment_qty' => (int) ($boothTotalByDay[$tt->id] ?? 0),
            ];
        }

        $activeCommittee = array_filter($committeeItems, static fn (EquipmentRequirementItemDTO $i): bool => $i->totalRequiredQuantity > 0);
        $activeRental = array_filter($rentalItems, static fn (EquipmentRequirementItemDTO $i): bool => $i->totalRequiredQuantity > 0);
        $activePersonal = array_filter($personalItems, static fn (EquipmentRequirementItemDTO $i): bool => $i->totalRequiredQuantity > 0);

        $committeeTotalQty = array_sum(array_map(static fn (EquipmentRequirementItemDTO $i): int => $i->totalRequiredQuantity, $committeeItems));
        $rentalTotalQty = array_sum(array_map(static fn (EquipmentRequirementItemDTO $i): int => $i->totalRequiredQuantity, $rentalItems));
        $rentalEstSubtotal = array_sum(array_map(static fn (EquipmentRequirementItemDTO $i): int => $i->estimatedRentalSubtotal, $rentalItems));
        $personalTotalQty = array_sum(array_map(static fn (EquipmentRequirementItemDTO $i): int => $i->totalRequiredQuantity, $personalItems));

        $shortageCount = count(array_filter(
            array_merge($committeeItems, $personalItems),
            static fn (EquipmentRequirementItemDTO $i): bool => $i->shortageOrSurplus !== null && $i->shortageOrSurplus < 0
        ));

        $summary = new EquipmentRequirementSummaryDTO(
            totalRequiredItemCount: count($activeCommittee) + count($activeRental) + count($activePersonal),
            totalRequiredQuantity: $committeeTotalQty + $rentalTotalQty + $personalTotalQty,
            committeeItemCount: count($activeCommittee),
            committeeTotalQuantity: $committeeTotalQty,
            rentalItemCount: count($activeRental),
            rentalTotalQuantity: $rentalTotalQty,
            rentalEstimatedSubtotalExclTax: $rentalEstSubtotal,
            personalItemCount: count($activePersonal),
            personalTotalQuantity: $personalTotalQty,
            shortageItemCount: $shortageCount,
            maxExtinguisherCount: (int) ($gozaAgg['summary']['max_extinguisher_count'] ?? 0),
            maxConeCount: (int) ($coneSummary['by_code_max'][Equipment::CODE_SAFETY_CONE] ?? 0),
            approvedGozaApplicationCount: (int) ($gozaAgg['summary']['approved_application_count'] ?? 0),
            timetableCount: $timetables->count(),
        );

        return [
            'edition' => $edition,
            'committee_items' => $committeeItems,
            'rental_items' => $rentalItems,
            'personal_items' => $personalItems,
            'daily_breakdown' => $dailyBreakdown,
            'summary' => $summary,
        ];
    }

    /**
     * @return array{
     *   edition: null,
     *   committee_items: array<int, EquipmentRequirementItemDTO>,
     *   rental_items: array<int, EquipmentRequirementItemDTO>,
     *   personal_items: array<int, EquipmentRequirementItemDTO>,
     *   daily_breakdown: array<int, array<string, mixed>>,
     *   summary: EquipmentRequirementSummaryDTO
     * }
     */
    protected function emptyResult(): array
    {
        return [
            'edition' => null,
            'committee_items' => [],
            'rental_items' => [],
            'personal_items' => [],
            'daily_breakdown' => [],
            'summary' => new EquipmentRequirementSummaryDTO,
        ];
    }
}
