<?php

namespace App\Services;

use App\DTOs\Goza\GozaDayItemSaleRowDTO;
use App\DTOs\Goza\GozaReceptionRowDTO;
use App\DTOs\Goza\GozaReceptionSummaryDTO;
use App\Enums\Goza\GozaAttendanceStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\ParticipationDay;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaDayItemSale;
use App\Models\GozaItem;
use App\Repositories\Contracts\GozaDayCheckinRepositoryInterface;
use App\Services\Goza\GozaCheckSheetDataService;
use App\Services\Goza\GozaEditionScheduleResolver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GozaCheckinService
{
    public function __construct(
        protected GozaDayCheckinRepositoryInterface $checkinRepository,
        protected GozaEditionScheduleResolver $scheduleResolver,
        protected GozaCheckSheetDataService $checkSheetDataService,
    ) {}

    /**
     * 対象開催回次の全ござ市区分ブースマスターを vendor_id キーで解決（白地図配置コード付き）
     *
     * @return Collection<int, Collection<int, BoothFacilityMaster>>
     */
    public function resolveBoothMastersByVendorForEdition(int $editionId): Collection
    {
        return $this->checkinRepository->getBoothMastersByVendorForDay($editionId, null);
    }

    /**
     * @return array{1: string, 2: string}
     */
    public function resolveDayLabels(FestivalEdition $edition): array
    {
        return $this->scheduleResolver->resolveDayLabels($edition);
    }

    public function resolvePeriodLabel(FestivalEdition $edition): string
    {
        return $this->scheduleResolver->resolvePeriodLabel($edition);
    }

    /**
     * @param  Collection<int, BoothFacilityMaster>  $vendorBooths
     */
    public function resolveParticipationDay(Collection $vendorBooths): ParticipationDay
    {
        return $this->scheduleResolver->resolveParticipationDay($vendorBooths);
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
     *   consumable_items: Collection<int, GozaItem>,
     *   summary: GozaReceptionSummaryDTO
     * }
     */
    public function getReceptionData(FestivalEdition $edition): array
    {
        $consumableItems = $this->checkinRepository->getActiveConsumableItems();
        $dayLabels = $this->scheduleResolver->resolveDayLabels($edition);
        $periodLabel = $this->scheduleResolver->resolvePeriodLabel($edition);

        $applications = $this->checkinRepository->getApprovedApplicationsForEdition((int) $edition->id);
        $boothMastersByVendor = $this->checkinRepository->getBoothMastersByVendorForDay((int) $edition->id, null);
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
            $dto = new GozaDayItemSaleRowDTO(
                id: (int) $sale->id,
                saleDay: $saleDay,
                gozaApplicationId: $appId,
                gozaRentalItemId: (int) $sale->goza_item_id,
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

            $participationDays = $this->scheduleResolver->resolveParticipationDay($vendorBooths);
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
                ->getBoothMastersByVendorForDay((int) $edition->id, null);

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
                $participationDays = $this->scheduleResolver->resolveParticipationDay($vendorBooths);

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

            $preparedSales = $this->prepareItemSalesForEdition((int) $edition->id, $itemSales);
            $this->checkinRepository->replaceItemSalesForEdition((int) $edition->id, $preparedSales);

            return $savedCount;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $salesPayloads
     * @return array<int, array{id: int|null, sale_day: int, goza_application_id: int|null, goza_item_id: int, quantity: int, unit_price: int, subtotal_amount: int, notes: string|null}>
     */
    protected function prepareItemSalesForEdition(int $editionId, array $salesPayloads): array
    {
        $existingSales = $this->checkinRepository->getItemSalesForEdition($editionId)->keyBy('id');
        $itemIds = collect($salesPayloads)
            ->pluck('goza_item_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $consumableItemsById = $this->checkinRepository->getConsumableItemsByIds($itemIds);
        $prepared = [];

        foreach ($salesPayloads as $payload) {
            $itemId = (int) $payload['goza_item_id'];
            $item = $consumableItemsById->get($itemId);

            if ($item === null) {
                throw ValidationException::withMessages([
                    'item_sales' => ['当日追加販売の品目には「当日販売消耗品」マスターのみ指定できます。'],
                ]);
            }

            $saleDay = (int) ($payload['sale_day'] ?? 1);
            if (! in_array($saleDay, [1, 2], true)) {
                $saleDay = 1;
            }

            $qty = max(1, (int) $payload['quantity']);
            $rawAppId = $payload['goza_application_id'] ?? null;
            $appId = $rawAppId !== null && $rawAppId !== '' ? (int) $rawAppId : null;
            $rawNotes = $payload['notes'] ?? null;
            $notes = $rawNotes !== null && trim((string) $rawNotes) !== '' ? trim((string) $rawNotes) : null;
            $saleId = isset($payload['id']) && $payload['id'] !== '' ? (int) $payload['id'] : null;

            $existing = $saleId !== null ? $existingSales->get($saleId) : null;
            $unitPrice = ($existing !== null && (int) $existing->goza_item_id === $itemId)
                ? (int) $existing->unit_price
                : (int) $item->unit_price;

            $prepared[] = [
                'id' => $existing?->id,
                'sale_day' => $saleDay,
                'goza_application_id' => $appId,
                'goza_item_id' => $itemId,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'subtotal_amount' => $qty * $unitPrice,
                'notes' => $notes,
            ];
        }

        return $prepared;
    }

    /**
     * @return array<string, mixed>
     */
    public function getEquipmentHandoverSheetData(FestivalEdition $edition): array
    {
        return $this->checkSheetDataService->getEquipmentHandoverSheetData($edition);
    }

    /**
     * @return array<string, mixed>
     */
    public function getSetupPatrolSheetData(FestivalEdition $edition): array
    {
        return $this->checkSheetDataService->getSetupPatrolSheetData($edition);
    }

    /**
     * @return array{consumable_items: Collection<int, GozaItem>, blank_row_count: int}
     */
    public function getExtraBagSalesSheetData(): array
    {
        return $this->checkSheetDataService->getExtraBagSalesSheetData();
    }
}
