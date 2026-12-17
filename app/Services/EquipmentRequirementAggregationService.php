<?php

namespace App\Services;

use App\DTOs\EquipmentRequirementItemDTO;
use App\DTOs\EquipmentRequirementSummaryDTO;
use App\Enums\EquipmentType;
use App\Models\BoothFacilityMaster;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use App\Models\SiteMap;
use App\Models\Timetable;
use App\Repositories\Contracts\FestivalEditionEquipmentRepositoryInterface;
use App\Services\SiteMap\ConeMapEquipmentSyncService;

class EquipmentRequirementAggregationService
{
    public function __construct(
        protected GozaEquipmentAggregationService $gozaAggregationService,
        protected ConeMapEquipmentSyncService $coneMapSyncService,
        protected FestivalEditionEquipmentRepositoryInterface $editionEquipmentRepository,
    ) {}

    /**
     * 指定開催回次の全資機材必要数を、ござ市確定申込・現場配置（非ござ市）・配置図および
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

        // 3. 非ござ市ブース・現場設備（booth_facility_master_equipments）を参加日程に応じて運行日ごとに集計
        $editionMasters = BoothFacilityMaster::query()
            ->where('festival_edition_id', $edition->id)
            ->whereDoesntHave('gozaBoothAssignment')
            ->whereHas('equipments')
            ->with(['equipments.equipment', 'area'])
            ->orderBy('code')
            ->get();

        $boothByDayEquip = [];
        $boothTotalByDay = [];
        $editionFallbackByEquip = [];

        if ($timetables->isEmpty()) {
            foreach ($editionMasters as $master) {
                $itemLabel = "[{$master->code}] ".$master->presenter()->displayName();
                foreach ($master->equipments as $le) {
                    $eqId = (int) $le->equipment_id;
                    $qty = (int) $le->quantity;
                    if ($qty <= 0) {
                        continue;
                    }
                    $editionFallbackByEquip[$eqId]['qty'] = ($editionFallbackByEquip[$eqId]['qty'] ?? 0) + $qty;
                    $editionFallbackByEquip[$eqId]['items'][] = [
                        'label' => $itemLabel,
                        'quantity' => $qty,
                        'unit' => $le->equipment?->unit ?: '個',
                        'notes' => $le->notes,
                    ];
                }
            }
        } else {
            foreach ($timetables->values() as $dayIndex => $tt) {
                $dayNumber = $dayIndex + 1;
                $boothTotalByDay[$tt->id] = 0;

                foreach ($editionMasters as $master) {
                    if (! $master->participationDayEnum()->appliesToDayNumber($dayNumber)) {
                        continue;
                    }

                    $itemLabel = "[{$master->code}] ".$master->presenter()->displayName();
                    foreach ($master->equipments as $le) {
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
        }

        // 4. カラーコーン配置図（開催年次の全カラーコーン図面から機材別ピーク最大値を取得）
        $coneSummary = $this->coneMapSyncService->getEditionPeakSummary($edition);
        $conePeakByEquipId = $coneSummary['peak_by_equipment_id'];
        $peakSiteMapByEquipId = $coneSummary['peak_site_map_by_equipment_id'];

        // 5. 資機材ごとの最終必要数・在庫/持込過不足算出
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

            if ($timetables->isEmpty()) {
                $peakBoothQty = (int) ($editionFallbackByEquip[$eqId]['qty'] ?? 0);
            } else {
                foreach ($timetables as $tt) {
                    /** @var Timetable $tt */
                    $bQty = (int) ($boothByDayEquip[$tt->id][$eqId]['qty'] ?? 0);
                    if ($bQty > $peakTotal) {
                        $peakTotal = $bQty;
                        $peakBoothQty = $bQty;
                        $peakTimetable = $tt;
                        $peakDayNames = [$tt->name];
                    } elseif ($bQty > 0 && $bQty === $peakTotal) {
                        $peakDayNames[] = $tt->name;
                    }
                }
            }

            $peakCalcQty = (int) ($conePeakByEquipId[$eqId] ?? 0);
            $autoRequired = $gozaQty + $peakBoothQty + $peakCalcQty;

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

            $mastersIndexUrl = route('booth-facility-masters.index', ['festival_edition_id' => $edition->id]);
            if ($timetables->isEmpty() && $peakBoothQty > 0) {
                foreach ($editionFallbackByEquip[$eqId]['items'] ?? [] as $boothRow) {
                    $detailText = $edition->name;
                    if (! empty($boothRow['notes'])) {
                        $detailText .= " ({$boothRow['notes']})";
                    }
                    $breakdowns[] = [
                        'source' => 'booth',
                        'label' => $boothRow['label'],
                        'quantity' => (int) $boothRow['quantity'],
                        'unit' => $unit,
                        'detail' => $detailText,
                        'url' => $mastersIndexUrl,
                    ];
                }
            } elseif ($peakTimetable !== null && $peakBoothQty > 0) {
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
                        'url' => $mastersIndexUrl,
                    ];
                }
            }

            if ($peakCalcQty > 0) {
                /** @var SiteMap|null $peakSiteMap */
                $peakSiteMap = $peakSiteMapByEquipId[$eqId] ?? null;
                $coneEditorUrl = $peakSiteMap !== null
                    ? route('site-maps.editor', $peakSiteMap)
                    : route('site-maps.index', ['festival_edition_id' => $edition->id, 'map_type' => 'cone']);
                $breakdowns[] = [
                    'source' => 'cone_map',
                    'label' => 'カラーコーン配置図',
                    'quantity' => $peakCalcQty,
                    'unit' => $unit,
                    'detail' => $peakSiteMap !== null ? "{$peakSiteMap->title} 最大配置" : '年次ピーク配置',
                    'url' => $coneEditorUrl,
                ];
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

        // 6. 開催日別サマリー配列構築
        $dailyBreakdown = [];
        foreach ($timetables as $tt) {
            $dailyBreakdown[] = [
                'timetable_id' => $tt->id,
                'name' => $tt->name,
                'target_date' => $tt->target_date?->format('Y-m-d'),
                'cone_counts' => $coneSummary['peak_by_code'] ?? [],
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
            maxConeCount: (int) ($coneSummary['peak_by_code'][Equipment::CODE_SAFETY_CONE] ?? 0),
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
