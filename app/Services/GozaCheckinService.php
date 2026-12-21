<?php

namespace App\Services;

use App\DTOs\Goza\GozaDayItemSaleRowDTO;
use App\DTOs\Goza\GozaEquipmentHandoverSheetRowDTO;
use App\DTOs\Goza\GozaReceptionRowDTO;
use App\DTOs\Goza\GozaReceptionSummaryDTO;
use App\DTOs\Goza\GozaSetupPatrolSheetRowDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\Goza\GozaAttendanceStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaDayItemSale;
use App\Models\GozaRentalItem;
use App\Models\Timetable;
use App\Repositories\Contracts\GozaDayCheckinRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GozaCheckinService
{
    public function __construct(
        protected GozaDayCheckinRepositoryInterface $checkinRepository,
    ) {}

    /**
     * 対象開催回次・開催日のござ市区分ブースマスターを vendor_id キーで解決（白地図配置コード付き）
     *
     * @return Collection<int, Collection<int, BoothFacilityMaster>>
     */
    public function resolveBoothMastersByVendorForDay(int $editionId, ?int $dayNumber): Collection
    {
        return $this->checkinRepository->getBoothMastersByVendorForDay($editionId, $dayNumber);
    }

    /**
     * 当日受付・集金（チェックシート印刷・事後一括転記）画面用データを取得
     *
     * @return array{
     *   rows: list<GozaReceptionRowDTO>,
     *   item_sales: list<GozaDayItemSaleRowDTO>,
     *   consumable_items: Collection<int, GozaRentalItem>,
     *   summary: GozaReceptionSummaryDTO,
     *   edition_id: ?int
     * }
     */
    public function getReceptionData(Timetable $timetable): array
    {
        $editionId = $timetable->festival_edition_id ?? FestivalEdition::orderedDesc()->value('id');
        $dayNumber = $timetable->resolveEditionDayNumber();
        $consumableItems = $this->checkinRepository->getActiveConsumableItems();

        if (! $editionId) {
            return [
                'rows' => [],
                'item_sales' => [],
                'consumable_items' => $consumableItems,
                'summary' => new GozaReceptionSummaryDTO,
                'edition_id' => null,
            ];
        }

        $applications = $this->checkinRepository->getApprovedApplicationsForEdition((int) $editionId);
        $boothMastersByVendor = $this->checkinRepository->getBoothMastersByVendorForDay((int) $editionId, $dayNumber);
        $allGozaVendorIds = array_flip($this->checkinRepository->getAllGozaVendorIdsInEdition((int) $editionId));
        $itemSaleModels = $this->checkinRepository->getItemSalesForTimetable($timetable->id);

        $itemSalesByAppId = [];
        $itemSaleDTOs = [];
        $itemSalesTotalAmount = 0;

        foreach ($itemSaleModels as $sale) {
            /** @var GozaDayItemSale $sale */
            $appId = $sale->goza_application_id !== null ? (int) $sale->goza_application_id : null;
            $vendorLabel = $appId !== null
                ? (($sale->application?->vendor?->name ?? '(名称未設定)').'（'.($sale->application?->application_code ?? '').'）')
                : '店舗未指定（日計まとめ）';

            $dto = new GozaDayItemSaleRowDTO(
                id: (int) $sale->id,
                gozaApplicationId: $appId,
                vendorLabel: $vendorLabel,
                gozaRentalItemId: (int) $sale->goza_rental_item_id,
                itemName: (string) ($sale->rentalItem?->name ?? '当日販売品'),
                unitLabel: (string) ($sale->rentalItem?->unit_label ?? '点'),
                quantity: (int) $sale->quantity,
                unitPrice: (int) $sale->unit_price,
                subtotalAmount: (int) $sale->subtotal_amount,
                notes: (string) ($sale->notes ?? ''),
            );

            $itemSaleDTOs[] = $dto;
            $itemSalesTotalAmount += $dto->subtotalAmount;
            if ($appId !== null) {
                $itemSalesByAppId[$appId][] = $dto;
            }
        }

        $rows = [];
        $approvedCount = 0;
        $checkedInCount = 0;
        $expectedCount = 0;
        $absentCount = 0;
        $unpaidAttendingCount = 0;
        $unpaidAllCount = 0;
        $dueTotalAmount = 0;
        $collectedTodayAmount = 0;
        $rentedAppsCount = 0;

        foreach ($applications as $app) {
            $vendorBooths = $app->vendor_id !== null
                ? ($boothMastersByVendor->get($app->vendor_id) ?? collect())
                : collect();

            // 参加日程フィルタリング: ブースマスター自体が存在する他日単日店舗は除外し、未配置申込は残す
            if (
                $app->vendor_id !== null
                && $vendorBooths->isEmpty()
                && isset($allGozaVendorIds[(int) $app->vendor_id])
            ) {
                continue;
            }

            $approvedCount++;

            /** @var GozaDayCheckin|null $todayCheckin */
            $todayCheckin = $app->dayCheckins->firstWhere('timetable_id', $timetable->id);
            $otherCheckins = $app->dayCheckins->where('timetable_id', '!=', $timetable->id);
            /** @var GozaDayCheckin|null $paidOther */
            $paidOther = $otherCheckins->firstWhere('payment_completed', true);

            $paidToday = (bool) ($todayCheckin?->payment_completed ?? false);
            $paidOtherDay = $paidOther !== null;
            $paidAnywhere = $paidToday || $paidOtherDay;
            $dueAmountToday = $paidOtherDay ? 0 : (int) $app->total_fee;
            $collectedAmount = (int) ($todayCheckin?->collected_amount ?? 0);

            $attendanceValue = $todayCheckin?->attendance_status ?? GozaAttendanceStatus::Expected->value;
            $attendanceEnum = GozaAttendanceStatus::tryFrom($attendanceValue) ?? GozaAttendanceStatus::Expected;

            $boothCodes = $vendorBooths
                ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
                ->filter()
                ->values()
                ->all();
            $primaryCode = $boothCodes[0] ?? '未配置';

            $rentalEquipments = [];
            foreach ($app->equipments as $eq) {
                if ((int) $eq->requested_qty <= 0 || $eq->rentalItem?->isConsumable()) {
                    continue;
                }
                $packSize = max(1, (int) ($eq->unit_pack_size ?: ($eq->rentalItem?->unit_pack_size ?? 1)));
                $qty = (int) $eq->requested_qty;
                $rentalEquipments[] = [
                    'name' => (string) ($eq->rentalItem?->name ?? '備品'),
                    'unit_label' => (string) ($eq->unit_label ?: ($eq->rentalItem?->unit_label ?? '個')),
                    'requested_qty' => $qty,
                    'bundled_qty' => (int) $eq->bundled_qty,
                    'unit_pack_size' => $packSize,
                    'physical_qty' => $qty * $packSize,
                    'subtotal_fee' => (int) $eq->subtotal_fee,
                ];
            }
            if ($rentalEquipments !== []) {
                $rentedAppsCount++;
            }

            $applicationLines = [];
            foreach ($app->lines as $line) {
                $catEnum = GozaBoothCategory::tryFrom((string) $line->booth_category);
                $applicationLines[] = [
                    'category_label' => $catEnum?->shortLabel() ?? (string) $line->booth_category,
                    'booth_units' => (float) $line->booth_units,
                    'subtotal_fee' => (int) $line->subtotal_fee,
                ];
            }

            $otherDayStatuses = [];
            foreach ($otherCheckins as $other) {
                $otherAttEnum = GozaAttendanceStatus::tryFrom((string) $other->attendance_status) ?? GozaAttendanceStatus::Expected;
                $otherDayStatuses[] = [
                    'timetable_name' => (string) ($other->timetable?->name ?? '他日程'),
                    'attendance_label' => $otherAttEnum->label(),
                    'payment_completed' => (bool) $other->payment_completed,
                    'collected_amount' => (int) $other->collected_amount,
                ];
            }

            $appItemSales = $itemSalesByAppId[(int) $app->id] ?? [];
            $appItemSalesAmount = (int) array_sum(array_map(static fn (GozaDayItemSaleRowDTO $s): int => $s->subtotalAmount, $appItemSales));

            if ($attendanceEnum === GozaAttendanceStatus::CheckedIn) {
                $checkedInCount++;
            } elseif ($attendanceEnum->isAbsent()) {
                $absentCount++;
            } else {
                $expectedCount++;
            }

            if (! $paidAnywhere) {
                $unpaidAllCount++;
                if (! $attendanceEnum->isAbsent()) {
                    $unpaidAttendingCount++;
                }
            }

            $dueTotalAmount += $dueAmountToday;
            $collectedTodayAmount += $collectedAmount;

            $rows[] = new GozaReceptionRowDTO(
                application: $app,
                checkin: $todayCheckin,
                primaryCode: $primaryCode,
                boothCodes: $boothCodes,
                attendanceStatus: $attendanceValue,
                attendanceEnum: $attendanceEnum,
                paidToday: $paidToday,
                paidOtherDay: $paidOtherDay,
                paidOtherDayLabel: (string) ($paidOther?->timetable?->name ?? '他日程'),
                paidAnywhere: $paidAnywhere,
                dueAmountToday: $dueAmountToday,
                collectedAmountToday: $collectedAmount,
                itemSalesTodayAmount: $appItemSalesAmount,
                rentalEquipments: $rentalEquipments,
                applicationLines: $applicationLines,
                otherDayStatuses: $otherDayStatuses,
                todayItemSales: $appItemSales,
            );
        }

        usort($rows, static function (GozaReceptionRowDTO $a, GozaReceptionRowDTO $b): int {
            $codeA = $a->primaryCode === '未配置' ? 'ZZZZ' : $a->primaryCode;
            $codeB = $b->primaryCode === '未配置' ? 'ZZZZ' : $b->primaryCode;

            return strcmp($codeA, $codeB)
                ?: strcmp($a->application->application_code, $b->application->application_code);
        });

        $summary = new GozaReceptionSummaryDTO(
            approvedCount: $approvedCount,
            checkedInCount: $checkedInCount,
            expectedCount: $expectedCount,
            absentCount: $absentCount,
            unpaidAttendingCount: $unpaidAttendingCount,
            unpaidAllCount: $unpaidAllCount,
            dueTotalAmount: $dueTotalAmount,
            collectedTodayAmount: $collectedTodayAmount,
            itemSalesTodayAmount: $itemSalesTotalAmount,
            totalCashTodayAmount: $collectedTodayAmount + $itemSalesTotalAmount,
            rentedAppsCount: $rentedAppsCount,
        );

        return [
            'rows' => $rows,
            'item_sales' => $itemSaleDTOs,
            'consumable_items' => $consumableItems,
            'summary' => $summary,
            'edition_id' => (int) $editionId,
        ];
    }

    /**
     * 事後転記（受付・集金＋当日追加販売明細）を単一トランザクションで一括保存
     *
     * @param  array<int, array<string, mixed>>  $records
     * @param  array<int, array<string, mixed>>  $itemSales
     */
    public function bulkRecordReceptions(Timetable $timetable, array $records, array $itemSales): int
    {
        $editionId = $timetable->festival_edition_id ?? FestivalEdition::orderedDesc()->value('id');
        if (! $editionId) {
            return 0;
        }

        return DB::transaction(function () use ($timetable, $editionId, $records, $itemSales): int {
            $approvedApps = $this->checkinRepository
                ->getApprovedApplicationsForEdition((int) $editionId)
                ->keyBy('id');

            $appIds = array_values(array_unique(array_filter(array_map(
                static fn (array $r): int => (int) ($r['goza_application_id'] ?? 0),
                $records
            ))));

            $otherDayCheckins = $this->checkinRepository
                ->getCheckinsByApplicationIdsForOtherDays($appIds, $timetable->id)
                ->groupBy('goza_application_id');

            $savedCount = 0;

            foreach ($records as $record) {
                $appId = (int) ($record['goza_application_id'] ?? 0);
                /** @var GozaApplication|null $application */
                $application = $approvedApps->get($appId);
                if ($application === null) {
                    continue;
                }

                $otherDays = $otherDayCheckins->get($appId) ?? collect();
                $paidElsewhere = $otherDays->contains(static fn (GozaDayCheckin $c): bool => (bool) $c->payment_completed);

                $attendanceStatus = (string) ($record['attendance_status'] ?? GozaAttendanceStatus::Expected->value);
                $paymentCompleted = $paidElsewhere ? false : (bool) ($record['payment_completed'] ?? false);

                $collectedAmount = 0;
                if ($paymentCompleted) {
                    $rawAmount = $record['collected_amount'] ?? null;
                    $collectedAmount = $rawAmount !== null && $rawAmount !== ''
                        ? max(0, (int) $rawAmount)
                        : (int) $application->total_fee;
                }

                $rawNotes = $record['notes'] ?? null;
                $notes = $rawNotes !== null && trim((string) $rawNotes) !== ''
                    ? trim((string) $rawNotes)
                    : null;

                $this->checkinRepository->upsertCheckinForTimetable($timetable->id, $appId, [
                    'attendance_status' => $attendanceStatus,
                    'payment_completed' => $paymentCompleted,
                    'collected_amount' => $collectedAmount,
                    'notes' => $notes,
                ]);
                $savedCount++;
            }

            $this->checkinRepository->syncItemSalesForTimetable($timetable->id, $itemSales);

            return $savedCount;
        });
    }

    /**
     * ② 備品貸出・返却チェックシートPDF用データを構築（貸出備品あり＆非consumableのみ）
     *
     * @return array{
     *   rows: list<GozaEquipmentHandoverSheetRowDTO>,
     *   item_totals: list<array{
     *     name: string,
     *     unit_label: string,
     *     unit_pack_size: int,
     *     vendor_count: int,
     *     requested_qty_total: int,
     *     physical_qty_total: int
     *   }>
     * }
     */
    public function getEquipmentHandoverSheetData(Timetable $timetable): array
    {
        $reception = $this->getReceptionData($timetable);
        $rows = [];
        $totalsMap = [];

        foreach ($reception['rows'] as $row) {
            if ($row->rentalEquipments === []) {
                continue;
            }

            $items = [];
            $seenKeys = [];

            foreach ($row->rentalEquipments as $eq) {
                $items[] = [
                    'name' => $eq['name'],
                    'unit_label' => $eq['unit_label'],
                    'requested_qty' => $eq['requested_qty'],
                    'bundled_qty' => $eq['bundled_qty'],
                    'unit_pack_size' => $eq['unit_pack_size'],
                    'physical_qty' => $eq['physical_qty'],
                ];

                $key = $eq['name'].'|'.$eq['unit_label'].'|'.$eq['unit_pack_size'];
                if (! isset($totalsMap[$key])) {
                    $totalsMap[$key] = [
                        'name' => $eq['name'],
                        'unit_label' => $eq['unit_label'],
                        'unit_pack_size' => $eq['unit_pack_size'],
                        'vendor_count' => 0,
                        'requested_qty_total' => 0,
                        'physical_qty_total' => 0,
                    ];
                }
                if (! isset($seenKeys[$key])) {
                    $totalsMap[$key]['vendor_count']++;
                    $seenKeys[$key] = true;
                }
                $totalsMap[$key]['requested_qty_total'] += $eq['requested_qty'];
                $totalsMap[$key]['physical_qty_total'] += $eq['physical_qty'];
            }

            $rows[] = new GozaEquipmentHandoverSheetRowDTO(
                application: $row->application,
                primaryCode: $row->primaryCode,
                boothCodes: $row->boothCodes,
                items: $items,
            );
        }

        return [
            'rows' => $rows,
            'item_totals' => array_values($totalsMap),
        ];
    }

    /**
     * ③ 設営確認巡回チェックシートPDF用データを構築
     *
     * @return list<GozaSetupPatrolSheetRowDTO>
     */
    public function getSetupPatrolSheetData(Timetable $timetable): array
    {
        $editionId = $timetable->festival_edition_id ?? FestivalEdition::orderedDesc()->value('id');
        if (! $editionId) {
            return [];
        }

        $dayNumber = $timetable->resolveEditionDayNumber();
        $boothMastersByVendor = $this->checkinRepository->getBoothMastersByVendorForDay((int) $editionId, $dayNumber);
        $reception = $this->getReceptionData($timetable);
        $rows = [];

        foreach ($reception['rows'] as $row) {
            $app = $row->application;
            $vendorBooths = $app->vendor_id !== null
                ? ($boothMastersByVendor->get($app->vendor_id) ?? collect())
                : collect();
            /** @var BoothFacilityMaster|null $primary */
            $primary = $vendorBooths->first();

            $needsScreen = (bool) $app->needs_three_side_screen
                || $app->lines->contains('booth_category', GozaBoothCategory::FoodOnsiteCooking->value)
                || $primary?->categoryEnum() === BoothFacilityCategory::GozaOutdoorCooking;

            $rows[] = new GozaSetupPatrolSheetRowDTO(
                application: $app,
                primaryCode: $row->primaryCode,
                boothCodes: $row->boothCodes,
                areaName: (string) ($primary?->area?->name ?? '通り'),
                needsScreen: $needsScreen,
                attendanceEnum: $row->attendanceEnum,
            );
        }

        return $rows;
    }

    /**
     * ④ 追加ゴミ袋販売・現金受領チェックシートPDF用データを構築
     *
     * @return array{
     *   consumable_items: Collection<int, GozaRentalItem>,
     *   blank_row_count: int
     * }
     */
    public function getExtraBagSalesSheetData(Timetable $timetable): array
    {
        return [
            'consumable_items' => $this->checkinRepository->getActiveConsumableItems(),
            'blank_row_count' => 25,
        ];
    }
}
