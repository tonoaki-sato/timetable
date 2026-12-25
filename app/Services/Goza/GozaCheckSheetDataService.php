<?php

namespace App\Services\Goza;

use App\DTOs\Goza\GozaEquipmentHandoverSheetRowDTO;
use App\DTOs\Goza\GozaSetupPatrolSheetRowDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\Goza\GozaBoothCategory;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaItem;
use App\Repositories\Contracts\GozaDayCheckinRepositoryInterface;
use Illuminate\Support\Collection;

class GozaCheckSheetDataService
{
    public function __construct(
        protected GozaDayCheckinRepositoryInterface $checkinRepository,
        protected GozaEditionScheduleResolver $scheduleResolver,
    ) {}

    /**
     * 承認済み申込・ブースマスター・日程情報のみを軽量取得（追加販売明細や受付サマリー計算を省略）
     *
     * @return array{
     *   day_labels: array{1: string, 2: string},
     *   applications: Collection<int, GozaApplication>,
     *   edition_booths_by_vendor: Collection<int, Collection<int, BoothFacilityMaster>>
     * }
     */
    private function loadBaseContext(FestivalEdition $edition): array
    {
        return [
            'day_labels' => $this->scheduleResolver->resolveDayLabels($edition),
            'applications' => $this->checkinRepository->getApprovedApplicationsForEdition((int) $edition->id),
            'edition_booths_by_vendor' => $this->checkinRepository->getBoothMastersByVendorForDay((int) $edition->id, null),
        ];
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
        $context = $this->loadBaseContext($edition);
        $dayLabels = $context['day_labels'];
        $sections = [];

        foreach ([1, 2] as $dayNumber) {
            $boothMastersForDay = $this->checkinRepository->getBoothMastersByVendorForDay((int) $edition->id, $dayNumber);
            $rows = [];
            $totalsMap = [];

            foreach ($context['applications'] as $app) {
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
                    ];
                }

                if ($rentalEquipments === []) {
                    continue;
                }

                $editionBooths = $app->vendor_id !== null
                    ? ($context['edition_booths_by_vendor']->get($app->vendor_id) ?? collect())
                    : collect();
                $participationDays = $this->scheduleResolver->resolveParticipationDay($editionBooths);
                if (! $participationDays->appliesToDayNumber($dayNumber)) {
                    continue;
                }

                $editionCodes = $editionBooths
                    ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $vendorBoothsForDay = $app->vendor_id !== null
                    ? ($boothMastersForDay->get($app->vendor_id) ?? collect())
                    : collect();
                $dayCodes = $vendorBoothsForDay
                    ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
                    ->filter()
                    ->values()
                    ->all();
                $boothCodes = $dayCodes !== [] ? $dayCodes : $editionCodes;
                $primaryCode = $boothCodes[0] ?? '未配置';

                $seenKeys = [];
                foreach ($rentalEquipments as $eq) {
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
                    items: $rentalEquipments,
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
        $context = $this->loadBaseContext($edition);
        $dayLabels = $context['day_labels'];
        $sections = [];

        foreach ([1, 2] as $dayNumber) {
            $boothMastersForDay = $this->checkinRepository->getBoothMastersByVendorForDay((int) $edition->id, $dayNumber);
            $rows = [];

            foreach ($context['applications'] as $app) {
                $editionBooths = $app->vendor_id !== null
                    ? ($context['edition_booths_by_vendor']->get($app->vendor_id) ?? collect())
                    : collect();
                $participationDays = $this->scheduleResolver->resolveParticipationDay($editionBooths);
                if (! $participationDays->appliesToDayNumber($dayNumber)) {
                    continue;
                }

                $editionCodes = $editionBooths
                    ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $vendorBoothsForDay = $app->vendor_id !== null
                    ? ($boothMastersForDay->get($app->vendor_id) ?? collect())
                    : collect();
                /** @var BoothFacilityMaster|null $primary */
                $primary = $vendorBoothsForDay->first();
                $dayCodes = $vendorBoothsForDay
                    ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
                    ->filter()
                    ->values()
                    ->all();
                $boothCodes = $dayCodes !== [] ? $dayCodes : $editionCodes;
                $primaryCode = $boothCodes[0] ?? '未配置';

                $needsScreen = (bool) ($app->hygieneProfile?->needs_three_side_screen ?? false)
                    || $app->lines->contains('booth_category', GozaBoothCategory::FoodOnsiteCooking->value)
                    || $primary?->categoryEnum() === BoothFacilityCategory::GozaOutdoorCooking;

                $rows[] = new GozaSetupPatrolSheetRowDTO(
                    application: $app,
                    primaryCode: $primaryCode,
                    boothCodes: $boothCodes,
                    areaName: (string) ($primary?->area?->name ?? '通り'),
                    needsScreen: $needsScreen,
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
     *   consumable_items: Collection<int, GozaItem>,
     *   blank_row_count: int
     * }
     */
    public function getExtraBagSalesSheetData(): array
    {
        return [
            'consumable_items' => $this->checkinRepository->getActiveConsumableItems(),
            'blank_row_count' => 20,
        ];
    }
}
