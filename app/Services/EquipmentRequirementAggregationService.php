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
use App\Services\SiteMap\ConeMapEquipmentAggregationService;
use Illuminate\Database\Eloquent\Collection;

class EquipmentRequirementAggregationService
{
    public function __construct(
        protected ConeMapEquipmentAggregationService $coneMapAggregationService,
        protected FestivalEditionEquipmentRepositoryInterface $editionEquipmentRepository,
    ) {}

    /**
     * 指定開催回次のブース・設備マスターにおける機材ID別の開催日ピーク最大値を算出する
     *
     * @return array<int, int>
     */
    public function calculateBoothPeakByEquipmentId(FestivalEdition $edition): array
    {
        $timetables = $edition->timetables()->orderBy('target_date')->orderBy('id')->get();
        $boothUsage = $this->collectBoothUsageByEdition($edition, $timetables);
        $peaks = [];

        if ($timetables->isEmpty()) {
            foreach ($boothUsage['edition_fallback_by_equip'] as $eqId => $row) {
                $qty = (int) $row['qty'];
                if ($qty > 0) {
                    $peaks[(int) $eqId] = $qty;
                }
            }

            return $peaks;
        }

        foreach ($timetables as $tt) {
            foreach ($boothUsage['booth_by_day_equip'][$tt->id] ?? [] as $eqId => $row) {
                $qty = (int) $row['qty'];
                if ($qty > ($peaks[(int) $eqId] ?? 0)) {
                    $peaks[(int) $eqId] = $qty;
                }
            }
        }

        return $peaks;
    }

    /**
     * 指定開催回次の全資機材必要数を、ブース・設備マスター、カラーコーン配置図および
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

        // 1. 対象開催回次の運行日一覧
        $timetables = $edition->timetables()->orderBy('target_date')->orderBy('id')->get();

        // 2. 全ブース・現場設備（booth_facility_master_equipments）を参加日程に応じて運行日ごとに集計
        $boothUsage = $this->collectBoothUsageByEdition($edition, $timetables);
        $boothByDayEquip = $boothUsage['booth_by_day_equip'];
        $boothTotalByDay = $boothUsage['booth_total_by_day'];
        $editionFallbackByEquip = $boothUsage['edition_fallback_by_equip'];

        // 3. カラーコーン配置図（開催年次の全カラーコーン図面から機材別合計値を取得）
        $coneSummary = $this->coneMapAggregationService->getEditionTotalSummary($edition);
        $coneTotalByEquipId = $coneSummary['total_by_equipment_id'];

        // 4. 資機材ごとの最終必要数・在庫/持込過不足算出
        $committeeItems = [];
        $rentalItems = [];
        $personalItems = [];

        foreach ($equipments as $equipment) {
            $eqId = $equipment->id;
            $unit = $equipment->unit ?: '個';

            $peakTotal = 0;
            $peakBoothQty = 0;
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

            $coneTotalQty = (int) ($coneTotalByEquipId[$eqId] ?? 0);
            $autoRequired = $peakBoothQty + $coneTotalQty;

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

            if ($coneTotalQty > 0) {
                foreach ($coneSummary['by_site_map'] as $mapRow) {
                    $mapQty = (int) ($mapRow['counts_by_equipment_id'][$eqId] ?? 0);
                    if ($mapQty <= 0) {
                        continue;
                    }

                    /** @var SiteMap $coneSiteMap */
                    $coneSiteMap = $mapRow['site_map'];
                    $breakdowns[] = [
                        'source' => 'cone_map',
                        'label' => $coneSiteMap->title,
                        'quantity' => $mapQty,
                        'unit' => $unit,
                        'detail' => $coneSiteMap->siteBaseMap?->name ?? 'カラーコーン配置図',
                        'url' => route('site-maps.editor', $coneSiteMap),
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
                boothPeakQuantity: $peakBoothQty,
                coneMapTotalQuantity: $coneTotalQty,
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

        // 5. 開催日別サマリー配列構築
        $dailyBreakdown = [];
        foreach ($timetables as $tt) {
            $dailyBreakdown[] = [
                'timetable_id' => $tt->id,
                'name' => $tt->name,
                'target_date' => $tt->target_date?->format('Y-m-d'),
                'cone_counts' => $coneSummary['total_by_code'] ?? [],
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
            totalConeCount: (int) ($coneSummary['total_by_code'][Equipment::CODE_SAFETY_CONE] ?? 0),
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
     * ブース・設備マスターの使用機材を開催日別・機材別に集計する
     *
     * @param  Collection<int, Timetable>  $timetables
     * @return array{
     *   booth_by_day_equip: array<int, array<int, array{qty: int, items: list<array{label: string, quantity: int, unit: string, notes: ?string}>}>>,
     *   booth_total_by_day: array<int, int>,
     *   edition_fallback_by_equip: array<int, array{qty: int, items: list<array{label: string, quantity: int, unit: string, notes: ?string}>}>
     * }
     */
    protected function collectBoothUsageByEdition(FestivalEdition $edition, Collection $timetables): array
    {
        $editionMasters = BoothFacilityMaster::query()
            ->where('festival_edition_id', $edition->id)
            ->whereHas('equipments')
            ->with(['equipments.equipment', 'area'])
            ->orderBy('id')
            ->get();

        $boothByDayEquip = [];
        $boothTotalByDay = [];
        $editionFallbackByEquip = [];

        if ($timetables->isEmpty()) {
            foreach ($editionMasters as $master) {
                $itemLabel = $master->presenter()->displayName();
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

            return [
                'booth_by_day_equip' => $boothByDayEquip,
                'booth_total_by_day' => $boothTotalByDay,
                'edition_fallback_by_equip' => $editionFallbackByEquip,
            ];
        }

        foreach ($timetables->values() as $dayIndex => $tt) {
            $dayNumber = $dayIndex + 1;
            $boothTotalByDay[$tt->id] = 0;

            foreach ($editionMasters as $master) {
                if (! $master->participationDayEnum()->appliesToDayNumber($dayNumber)) {
                    continue;
                }

                $itemLabel = $master->presenter()->displayName();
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

        return [
            'booth_by_day_equip' => $boothByDayEquip,
            'booth_total_by_day' => $boothTotalByDay,
            'edition_fallback_by_equip' => $editionFallbackByEquip,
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
