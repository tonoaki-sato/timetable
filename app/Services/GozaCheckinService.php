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
use App\Enums\ParticipationDay;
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
     * 対象開催回次の全ござ市区分ブースマスターを vendor_id キーで解決（白地図配置コード付き）
     *
     * @return Collection<int, Collection<int, BoothFacilityMaster>>
     */
    public function resolveBoothMastersByVendorForEdition(int $editionId): Collection
    {
        return $this->checkinRepository->getBoothMastersByVendorForEdition($editionId);
    }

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
     * 開催回次の1日目・2日目ラベルおよび開催期間文字列を解決（運行日程未登録でも動作）
     *
     * @return array{1: string, 2: string}
     */
    public function resolveDayLabels(FestivalEdition $edition): array
    {
        $edition->loadMissing('timetables');
        $timetables = $edition->timetables->values();

        $labels = [1 => '1日目', 2 => '2日目'];
        foreach ([1, 2] as $dayNumber) {
            /** @var Timetable|null $tt */
            $tt = $timetables->get($dayNumber - 1);
            if ($tt?->target_date !== null) {
                $labels[$dayNumber] = "{$dayNumber}日目（{$tt->target_date->format('m/d')}）";
            }
        }

        return $labels;
    }

    /**
     * 開催回次の開催期間表記を解決（帳票ヘッダー用）
     */
    public function resolvePeriodLabel(FestivalEdition $edition): string
    {
        $edition->loadMissing('timetables');
        $dates = $edition->timetables
            ->pluck('target_date')
            ->filter()
            ->map(static fn ($d): string => $d->format('Y年m月d日'))
            ->values()
            ->all();

        if ($dates === []) {
            return "{$edition->year}年開催";
        }
        if (count($dates) === 1) {
            return $dates[0];
        }

        return $dates[0].' 〜 '.$dates[count($dates) - 1];
    }

    /**
     * ブースマスター一覧から参加日程 Enum を統合解決（未配置は両日扱い）
     *
     * @param  Collection<int, BoothFacilityMaster>  $vendorBooths
     */
    public function resolveParticipationDay(Collection $vendorBooths): ParticipationDay
    {
        if ($vendorBooths->isEmpty()) {
            return ParticipationDay::Both;
        }

        $hasDay1 = false;
        $hasDay2 = false;
        foreach ($vendorBooths as $booth) {
            $pd = $booth->participationDayEnum();
            if ($pd->appliesToDayNumber(1)) {
                $hasDay1 = true;
            }
            if ($pd->appliesToDayNumber(2)) {
                $hasDay2 = true;
            }
        }

        if ($hasDay1 && $hasDay2) {
            return ParticipationDay::Both;
        }
        if ($hasDay1) {
            return ParticipationDay::Day1;
        }
        if ($hasDay2) {
            return ParticipationDay::Day2;
        }

        return ParticipationDay::Both;
    }

    /**
     * 当日受付・集金（開催回次統合・2日分一括転記）画面用データを取得
     *
     * @return array{
     *   edition: FestivalEdition,
     *   day_labels: array{1: string, 2: string},
     *   period_label: string,
     *   rows: list<GozaReceptionRowDTO>,
     *   item_sales: list<GozaDayItemSaleRowDTO>,
     *   consumable_items: Collection<int, GozaRentalItem>,
     *   summary: GozaReceptionSummaryDTO
     * }
     */
    public function getReceptionData(FestivalEdition $edition): array
    {
        $consumableItems = $this->checkinRepository->getActiveConsumableItems();
        $dayLabels = $this->resolveDayLabels($edition);
        $periodLabel = $this->resolvePeriodLabel($edition);

        $applications = $this->checkinRepository->getApprovedApplicationsForEdition((int) $edition->id);
        $boothMastersByVendor = $this->checkinRepository->getBoothMastersByVendorForEdition((int) $edition->id);
        $itemSaleModels = $this->checkinRepository->getItemSalesForEdition((int) $edition->id);

        $itemSalesByAppId = [];
        $itemSaleDTOs = [];
        $itemSalesTotalAmount = 0;
        $itemSalesDay1Amount = 0;
        $itemSalesDay2Amount = 0;

        foreach ($itemSaleModels as $sale) {
            /** @var GozaDayItemSale $sale */
            $appId = $sale->goza_application_id !== null ? (int) $sale->goza_application_id : null;
            $saleDay = (int) ($sale->sale_day === 2 ? 2 : 1);
            $vendorLabel = $appId !== null
                ? (($sale->application?->vendor?->name ?? '(名称未設定)').'（'.($sale->application?->application_code ?? '').'）')
                : '店舗未指定（日計まとめ）';

            $dto = new GozaDayItemSaleRowDTO(
                id: (int) $sale->id,
                saleDay: $saleDay,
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
            if ($saleDay === 2) {
                $itemSalesDay2Amount += $dto->subtotalAmount;
            } else {
                $itemSalesDay1Amount += $dto->subtotalAmount;
            }
            if ($appId !== null) {
                $itemSalesByAppId[$appId][] = $dto;
            }
        }

        $rows = [];
        $approvedCount = 0;
        $day1TargetCount = 0;
        $day1CheckedInCount = 0;
        $day1ExpectedCount = 0;
        $day1AbsentCount = 0;
        $day2TargetCount = 0;
        $day2CheckedInCount = 0;
        $day2ExpectedCount = 0;
        $day2AbsentCount = 0;
        $unpaidAllCount = 0;
        $unpaidAttendingCount = 0;
        $contractTotalAmount = 0;
        $collectedTotalAmount = 0;
        $collectedDay1Amount = 0;
        $collectedDay2Amount = 0;
        $rentedAppsCount = 0;

        foreach ($applications as $app) {
            $approvedCount++;

            $vendorBooths = $app->vendor_id !== null
                ? ($boothMastersByVendor->get($app->vendor_id) ?? collect())
                : collect();

            $participationDays = $this->resolveParticipationDay($vendorBooths);
            $participatesDay1 = $participationDays->appliesToDayNumber(1);
            $participatesDay2 = $participationDays->appliesToDayNumber(2);

            /** @var GozaDayCheckin|null $checkin */
            $checkin = $app->dayCheckin;

            $day1Value = $checkin?->day1_attendance_status ?? GozaAttendanceStatus::Expected->value;
            $day1Enum = GozaAttendanceStatus::tryFrom($day1Value) ?? GozaAttendanceStatus::Expected;
            $day2Value = $checkin?->day2_attendance_status ?? GozaAttendanceStatus::Expected->value;
            $day2Enum = GozaAttendanceStatus::tryFrom($day2Value) ?? GozaAttendanceStatus::Expected;

            $paymentCompleted = (bool) ($checkin?->payment_completed ?? false);
            $collectedAmount = (int) ($checkin?->collected_amount ?? 0);
            $collectedDay = $checkin?->collected_day !== null ? (int) $checkin->collected_day : null;

            $boothCodes = $vendorBooths
                ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
                ->filter()
                ->unique()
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

            $appItemSales = $itemSalesByAppId[(int) $app->id] ?? [];
            $appItemSalesAmount = (int) array_sum(array_map(static fn (GozaDayItemSaleRowDTO $s): int => $s->subtotalAmount, $appItemSales));

            if ($participatesDay1) {
                $day1TargetCount++;
                if ($day1Enum === GozaAttendanceStatus::CheckedIn) {
                    $day1CheckedInCount++;
                } elseif ($day1Enum->isAbsent()) {
                    $day1AbsentCount++;
                } else {
                    $day1ExpectedCount++;
                }
            }

            if ($participatesDay2) {
                $day2TargetCount++;
                if ($day2Enum === GozaAttendanceStatus::CheckedIn) {
                    $day2CheckedInCount++;
                } elseif ($day2Enum->isAbsent()) {
                    $day2AbsentCount++;
                } else {
                    $day2ExpectedCount++;
                }
            }

            $contractTotalAmount += (int) $app->total_fee;
            $collectedTotalAmount += $collectedAmount;
            if ($paymentCompleted && $collectedDay === 1) {
                $collectedDay1Amount += $collectedAmount;
            } elseif ($paymentCompleted && $collectedDay === 2) {
                $collectedDay2Amount += $collectedAmount;
            }

            if (! $paymentCompleted) {
                $unpaidAllCount++;
                $attendedAny = ($participatesDay1 && $day1Enum === GozaAttendanceStatus::CheckedIn)
                    || ($participatesDay2 && $day2Enum === GozaAttendanceStatus::CheckedIn);
                $allAbsent = (! $participatesDay1 || $day1Enum->isAbsent())
                    && (! $participatesDay2 || $day2Enum->isAbsent());
                if ($attendedAny || ! $allAbsent) {
                    $unpaidAttendingCount++;
                }
            }

            $rows[] = new GozaReceptionRowDTO(
                application: $app,
                checkin: $checkin,
                primaryCode: $primaryCode,
                boothCodes: $boothCodes,
                participationDays: $participationDays,
                participatesDay1: $participatesDay1,
                participatesDay2: $participatesDay2,
                day1AttendanceStatus: $day1Value,
                day1AttendanceEnum: $day1Enum,
                day2AttendanceStatus: $day2Value,
                day2AttendanceEnum: $day2Enum,
                paymentCompleted: $paymentCompleted,
                collectedAmount: $collectedAmount,
                collectedDay: $collectedDay,
                itemSalesAmount: $appItemSalesAmount,
                rentalEquipments: $rentalEquipments,
                applicationLines: $applicationLines,
                itemSales: $appItemSales,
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
            day1TargetCount: $day1TargetCount,
            day1CheckedInCount: $day1CheckedInCount,
            day1ExpectedCount: $day1ExpectedCount,
            day1AbsentCount: $day1AbsentCount,
            day2TargetCount: $day2TargetCount,
            day2CheckedInCount: $day2CheckedInCount,
            day2ExpectedCount: $day2ExpectedCount,
            day2AbsentCount: $day2AbsentCount,
            unpaidAllCount: $unpaidAllCount,
            unpaidAttendingCount: $unpaidAttendingCount,
            contractTotalAmount: $contractTotalAmount,
            collectedTotalAmount: $collectedTotalAmount,
            collectedDay1Amount: $collectedDay1Amount,
            collectedDay2Amount: $collectedDay2Amount,
            itemSalesTotalAmount: $itemSalesTotalAmount,
            itemSalesDay1Amount: $itemSalesDay1Amount,
            itemSalesDay2Amount: $itemSalesDay2Amount,
            totalCashAmount: $collectedTotalAmount + $itemSalesTotalAmount,
            totalCashDay1Amount: $collectedDay1Amount + $itemSalesDay1Amount,
            totalCashDay2Amount: $collectedDay2Amount + $itemSalesDay2Amount,
            rentedAppsCount: $rentedAppsCount,
        );

        return [
            'edition' => $edition,
            'day_labels' => $dayLabels,
            'period_label' => $periodLabel,
            'rows' => $rows,
            'item_sales' => $itemSaleDTOs,
            'consumable_items' => $consumableItems,
            'summary' => $summary,
        ];
    }

    /**
     * 事後転記（2日分受付・本体集金＋当日追加販売明細）を単一トランザクションで一括保存
     *
     * @param  array<int, array<string, mixed>>  $records
     * @param  array<int, array<string, mixed>>  $itemSales
     */
    public function bulkRecordReceptions(FestivalEdition $edition, array $records, array $itemSales): int
    {
        return DB::transaction(function () use ($edition, $records, $itemSales): int {
            $approvedApps = $this->checkinRepository
                ->getApprovedApplicationsForEdition((int) $edition->id)
                ->keyBy('id');
            $boothMastersByVendor = $this->checkinRepository
                ->getBoothMastersByVendorForEdition((int) $edition->id);

            $savedCount = 0;

            foreach ($records as $record) {
                $appId = (int) ($record['goza_application_id'] ?? 0);
                /** @var GozaApplication|null $application */
                $application = $approvedApps->get($appId);
                if ($application === null) {
                    continue;
                }

                $vendorBooths = $application->vendor_id !== null
                    ? ($boothMastersByVendor->get($application->vendor_id) ?? collect())
                    : collect();
                $participationDays = $this->resolveParticipationDay($vendorBooths);

                $day1Status = $participationDays->appliesToDayNumber(1)
                    ? (string) ($record['day1_attendance_status'] ?? GozaAttendanceStatus::Expected->value)
                    : GozaAttendanceStatus::Expected->value;
                $day2Status = $participationDays->appliesToDayNumber(2)
                    ? (string) ($record['day2_attendance_status'] ?? GozaAttendanceStatus::Expected->value)
                    : GozaAttendanceStatus::Expected->value;

                $paymentCompleted = (bool) ($record['payment_completed'] ?? false);
                $collectedAmount = 0;
                $collectedDay = null;

                if ($paymentCompleted) {
                    $rawAmount = $record['collected_amount'] ?? null;
                    $collectedAmount = $rawAmount !== null && $rawAmount !== ''
                        ? max(0, (int) $rawAmount)
                        : (int) $application->total_fee;

                    $rawDay = $record['collected_day'] ?? null;
                    if ($rawDay !== null && $rawDay !== '' && in_array((int) $rawDay, [1, 2], true)) {
                        $collectedDay = (int) $rawDay;
                    } else {
                        $collectedDay = $participationDays === ParticipationDay::Day2 ? 2 : 1;
                    }
                }

                $rawNotes = $record['notes'] ?? null;
                $notes = $rawNotes !== null && trim((string) $rawNotes) !== ''
                    ? trim((string) $rawNotes)
                    : null;

                $this->checkinRepository->upsertCheckinForApplication($appId, [
                    'day1_attendance_status' => $day1Status,
                    'day2_attendance_status' => $day2Status,
                    'payment_completed' => $paymentCompleted,
                    'collected_amount' => $collectedAmount,
                    'collected_day' => $collectedDay,
                    'notes' => $notes,
                ]);
                $savedCount++;
            }

            $this->checkinRepository->syncItemSalesForEdition((int) $edition->id, $itemSales);

            return $savedCount;
        });
    }

    /**
     * ② 備品貸出・返却チェックシートPDF用データを構築（1日目・2日目セクションを1PDFでセット出力）
     *
     * @return array{
     *   day_sections: list<array{
     *     day_number: int,
     *     day_label: string,
     *     rows: list<GozaEquipmentHandoverSheetRowDTO>,
     *     item_totals: list<array{
     *       name: string,
     *       unit_label: string,
     *       unit_pack_size: int,
     *       vendor_count: int,
     *       requested_qty_total: int,
     *       physical_qty_total: int
     *     }>
     *   }>
     * }
     */
    public function getEquipmentHandoverSheetData(FestivalEdition $edition): array
    {
        $reception = $this->getReceptionData($edition);
        $dayLabels = $reception['day_labels'];
        $sections = [];

        foreach ([1, 2] as $dayNumber) {
            $boothMastersForDay = $this->checkinRepository->getBoothMastersByVendorForDay((int) $edition->id, $dayNumber);
            $rows = [];
            $totalsMap = [];

            foreach ($reception['rows'] as $row) {
                if ($row->rentalEquipments === []) {
                    continue;
                }
                $participates = $dayNumber === 2 ? $row->participatesDay2 : $row->participatesDay1;
                if (! $participates) {
                    continue;
                }

                $app = $row->application;
                $vendorBooths = $app->vendor_id !== null
                    ? ($boothMastersForDay->get($app->vendor_id) ?? collect())
                    : collect();
                $dayCodes = $vendorBooths
                    ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
                    ->filter()
                    ->values()
                    ->all();
                $boothCodes = $dayCodes !== [] ? $dayCodes : $row->boothCodes;
                $primaryCode = $boothCodes[0] ?? $row->primaryCode;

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
                    application: $app,
                    primaryCode: $primaryCode,
                    boothCodes: $boothCodes,
                    items: $items,
                );
            }

            usort($rows, static function (GozaEquipmentHandoverSheetRowDTO $a, GozaEquipmentHandoverSheetRowDTO $b): int {
                $codeA = $a->primaryCode === '未配置' ? 'ZZZZ' : $a->primaryCode;
                $codeB = $b->primaryCode === '未配置' ? 'ZZZZ' : $b->primaryCode;

                return strcmp($codeA, $codeB)
                    ?: strcmp($a->application->application_code, $b->application->application_code);
            });

            $sections[] = [
                'day_number' => $dayNumber,
                'day_label' => $dayLabels[$dayNumber],
                'rows' => $rows,
                'item_totals' => array_values($totalsMap),
            ];
        }

        return ['day_sections' => $sections];
    }

    /**
     * ③ 設営確認巡回チェックシートPDF用データを構築（1日目・2日目セクションを1PDFでセット出力）
     *
     * @return array{
     *   day_sections: list<array{
     *     day_number: int,
     *     day_label: string,
     *     rows: list<GozaSetupPatrolSheetRowDTO>
     *   }>
     * }
     */
    public function getSetupPatrolSheetData(FestivalEdition $edition): array
    {
        $reception = $this->getReceptionData($edition);
        $dayLabels = $reception['day_labels'];
        $sections = [];

        foreach ([1, 2] as $dayNumber) {
            $boothMastersForDay = $this->checkinRepository->getBoothMastersByVendorForDay((int) $edition->id, $dayNumber);
            $rows = [];

            foreach ($reception['rows'] as $row) {
                $participates = $dayNumber === 2 ? $row->participatesDay2 : $row->participatesDay1;
                if (! $participates) {
                    continue;
                }

                $app = $row->application;
                $vendorBooths = $app->vendor_id !== null
                    ? ($boothMastersForDay->get($app->vendor_id) ?? collect())
                    : collect();
                /** @var BoothFacilityMaster|null $primary */
                $primary = $vendorBooths->first();
                $dayCodes = $vendorBooths
                    ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
                    ->filter()
                    ->values()
                    ->all();
                $boothCodes = $dayCodes !== [] ? $dayCodes : $row->boothCodes;
                $primaryCode = $boothCodes[0] ?? $row->primaryCode;

                $needsScreen = (bool) $app->needs_three_side_screen
                    || $app->lines->contains('booth_category', GozaBoothCategory::FoodOnsiteCooking->value)
                    || $primary?->categoryEnum() === BoothFacilityCategory::GozaOutdoorCooking;

                $attendanceEnum = $dayNumber === 2 ? $row->day2AttendanceEnum : $row->day1AttendanceEnum;

                $rows[] = new GozaSetupPatrolSheetRowDTO(
                    application: $app,
                    primaryCode: $primaryCode,
                    boothCodes: $boothCodes,
                    areaName: (string) ($primary?->area?->name ?? '通り'),
                    needsScreen: $needsScreen,
                    attendanceEnum: $attendanceEnum,
                );
            }

            usort($rows, static function (GozaSetupPatrolSheetRowDTO $a, GozaSetupPatrolSheetRowDTO $b): int {
                $codeA = $a->primaryCode === '未配置' ? 'ZZZZ' : $a->primaryCode;
                $codeB = $b->primaryCode === '未配置' ? 'ZZZZ' : $b->primaryCode;

                return strcmp($codeA, $codeB)
                    ?: strcmp($a->application->application_code, $b->application->application_code);
            });

            $sections[] = [
                'day_number' => $dayNumber,
                'day_label' => $dayLabels[$dayNumber],
                'rows' => $rows,
            ];
        }

        return ['day_sections' => $sections];
    }

    /**
     * ④ 追加ゴミ袋販売・現金受領チェックシートPDF用データを構築（開催回次共通）
     *
     * @return array{
     *   consumable_items: Collection<int, GozaRentalItem>,
     *   blank_row_count: int
     * }
     */
    public function getExtraBagSalesSheetData(FestivalEdition $edition): array
    {
        return [
            'consumable_items' => $this->checkinRepository->getActiveConsumableItems(),
            'blank_row_count' => 20,
        ];
    }
}
