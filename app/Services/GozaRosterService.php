<?php

namespace App\Services;

use App\DTOs\Goza\GozaRosterFilterDTO;
use App\DTOs\Goza\GozaRosterRowDTO;
use App\DTOs\Goza\GozaRosterSummaryDTO;
use App\Enums\Goza\GozaMemberType;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaRentalItem;
use App\Repositories\Contracts\BoothFacilityMasterRepositoryInterface;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;
use App\Repositories\Contracts\GozaMasterRepositoryInterface;
use Illuminate\Support\Collection;

class GozaRosterService
{
    public function __construct(
        protected GozaApplicationRepositoryInterface $applicationRepository,
        protected BoothFacilityMasterRepositoryInterface $boothFacilityMasterRepository,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected GozaMasterRepositoryInterface $gozaMasterRepository,
    ) {}

    /**
     * 出店・機材・料金一覧（Web画面およびPDF出力共通）の表示データを構築
     *
     * @return array{
     *   rows: list<GozaRosterRowDTO>,
     *   summary: GozaRosterSummaryDTO,
     *   rentalItems: Collection<int, GozaRentalItem>,
     *   filter: GozaRosterFilterDTO,
     *   editions: Collection<int, FestivalEdition>,
     *   activeEdition: ?FestivalEdition,
     *   canViewSensitive: bool,
     *   filterLabels: list<string>
     * }
     */
    public function getRosterViewData(GozaRosterFilterDTO $filter, bool $includeSensitive = false): array
    {
        $editions = $this->editionRepository->getAllWithCounts();
        $activeEditionId = $filter->festivalEditionId ?? $editions->first()?->id;
        $activeEdition = $activeEditionId !== null
            ? $editions->firstWhere('id', $activeEditionId)
            : null;

        $effectiveFilter = new GozaRosterFilterDTO(
            festivalEditionId: $activeEditionId,
            status: $filter->status,
            memberType: $filter->memberType,
            search: $filter->search,
            sort: $filter->sort,
            direction: $filter->direction,
        );

        $applications = $this->applicationRepository->getForRoster($effectiveFilter, $includeSensitive);

        $vendorIds = $applications
            ->pluck('vendor_id')
            ->filter(static fn (mixed $id): bool => $id !== null)
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $boothNamesByVendor = $activeEditionId !== null
            ? $this->boothFacilityMasterRepository->getGozaBoothNamesByVendor($activeEditionId, $vendorIds)
            : [];

        $allRentalItems = $this->gozaMasterRepository->getAllRentalItems();
        $usedRentalItemIds = [];
        foreach ($applications as $app) {
            foreach ($app->equipments as $eq) {
                if ((int) $eq->requested_qty > 0) {
                    $usedRentalItemIds[(int) $eq->goza_rental_item_id] = true;
                }
            }
        }

        /** @var Collection<int, GozaRentalItem> $rentalItems */
        $rentalItems = $allRentalItems
            ->filter(static fn (GozaRentalItem $item): bool => ! $item->isConsumable() && ($item->is_active || isset($usedRentalItemIds[$item->id])))
            ->values();

        $rentalItemsById = $allRentalItems->keyBy('id');

        $equipmentTotals = [];
        foreach ($rentalItems as $item) {
            $equipmentTotals[(int) $item->id] = [
                'requested_qty' => 0,
                'bundled_qty' => 0,
                'physical_qty' => 0,
            ];
        }

        $totalBoothUnits = 0.0;
        $boothFeeSubtotalSum = 0;
        $rentalFeeSubtotalSum = 0;
        $feeAdjustmentSum = 0;
        $totalFeeSum = 0;

        /** @var list<GozaRosterRowDTO> $rows */
        $rows = [];

        foreach ($applications as $app) {
            /** @var GozaApplication $app */
            $vendor = $app->vendor;
            $vendorBoothNames = $app->vendor_id !== null
                ? ($boothNamesByVendor[(int) $app->vendor_id] ?? [])
                : [];
            $boothName = $vendorBoothNames !== [] ? implode(' / ', $vendorBoothNames) : '—';

            $phone = $includeSensitive
                ? (trim((string) ($vendor?->contact ?? '')) !== '' ? trim((string) $vendor->contact) : '—')
                : '非公開';
            $representative = $includeSensitive
                ? (trim((string) ($vendor?->contact_person ?? '')) !== '' ? trim((string) $vendor->contact_person) : '—')
                : '非公開';

            $equipmentQuantities = [];
            foreach ($app->equipments as $eq) {
                $itemId = (int) $eq->goza_rental_item_id;
                $requestedQty = (int) $eq->requested_qty;
                $bundledQty = (int) $eq->bundled_qty;

                if (! isset($equipmentQuantities[$itemId])) {
                    $equipmentQuantities[$itemId] = [
                        'requested_qty' => 0,
                        'bundled_qty' => 0,
                    ];
                }
                $equipmentQuantities[$itemId]['requested_qty'] += $requestedQty;
                $equipmentQuantities[$itemId]['bundled_qty'] += $bundledQty;

                if ($requestedQty > 0) {
                    $masterItem = $rentalItemsById->get($itemId);
                    $packSize = max(1, (int) ($eq->unit_pack_size ?: ($masterItem?->unit_pack_size ?? 1)));

                    if (! isset($equipmentTotals[$itemId])) {
                        $equipmentTotals[$itemId] = [
                            'requested_qty' => 0,
                            'bundled_qty' => 0,
                            'physical_qty' => 0,
                        ];
                    }
                    $equipmentTotals[$itemId]['requested_qty'] += $requestedQty;
                    $equipmentTotals[$itemId]['bundled_qty'] += $bundledQty;
                    $equipmentTotals[$itemId]['physical_qty'] += $requestedQty * $packSize;
                }
            }

            $units = round((float) $app->total_booth_units, 1);
            $boothFee = (int) $app->booth_fee_subtotal;
            $rentalFee = (int) $app->rental_fee_subtotal;
            $adjustment = (int) $app->fee_adjustment;
            $totalFee = (int) $app->total_fee;

            $totalBoothUnits = round($totalBoothUnits + $units, 1);
            $boothFeeSubtotalSum += $boothFee;
            $rentalFeeSubtotalSum += $rentalFee;
            $feeAdjustmentSum += $adjustment;
            $totalFeeSum += $totalFee;

            $modalPayload = array_merge(
                $app->presenter()->toModalPayload($includeSensitive),
                ['booth_name' => $boothName],
            );

            $rows[] = new GozaRosterRowDTO(
                application: $app,
                vendorName: $vendor?->name ?? '（未紐づけ）',
                memberType: $app->member_type_enum,
                boothName: $boothName,
                phone: $phone,
                representative: $representative,
                totalBoothUnits: $units,
                equipmentQuantities: $equipmentQuantities,
                boothFeeSubtotal: $boothFee,
                rentalFeeSubtotal: $rentalFee,
                feeAdjustment: $adjustment,
                totalFee: $totalFee,
                detailModalPayload: $modalPayload,
            );
        }

        $rows = $this->sortRows($rows, $effectiveFilter->sort, $effectiveFilter->direction);

        $summary = new GozaRosterSummaryDTO(
            totalCount: count($rows),
            totalBoothUnits: $totalBoothUnits,
            equipmentTotals: $equipmentTotals,
            boothFeeSubtotalSum: $boothFeeSubtotalSum,
            rentalFeeSubtotalSum: $rentalFeeSubtotalSum,
            feeAdjustmentSum: $feeAdjustmentSum,
            totalFeeSum: $totalFeeSum,
        );

        return [
            'rows' => $rows,
            'summary' => $summary,
            'rentalItems' => $rentalItems,
            'filter' => $effectiveFilter,
            'editions' => $editions,
            'activeEdition' => $activeEdition,
            'canViewSensitive' => $includeSensitive,
            'filterLabels' => $this->buildFilterLabels($effectiveFilter),
        ];
    }

    /**
     * @param  list<GozaRosterRowDTO>  $rows
     * @return list<GozaRosterRowDTO>
     */
    protected function sortRows(array $rows, string $sort, string $direction): array
    {
        $multiplier = $direction === 'desc' ? -1 : 1;

        usort($rows, static function (GozaRosterRowDTO $a, GozaRosterRowDTO $b) use ($sort, $multiplier): int {
            if ($sort === 'booth_name') {
                $aEmpty = $a->boothName === '—';
                $bEmpty = $b->boothName === '—';
                if ($aEmpty !== $bEmpty) {
                    return $aEmpty ? 1 : -1;
                }
                $cmp = strcmp($a->boothName, $b->boothName) * $multiplier;
            } else {
                $cmp = match ($sort) {
                    'vendor_name' => strcmp($a->vendorName, $b->vendorName) * $multiplier,
                    'member_type' => strcmp($a->memberType->shortLabel(), $b->memberType->shortLabel()) * $multiplier,
                    'total_booth_units' => ($a->totalBoothUnits <=> $b->totalBoothUnits) * $multiplier,
                    'booth_fee_subtotal' => ($a->boothFeeSubtotal <=> $b->boothFeeSubtotal) * $multiplier,
                    'rental_fee_subtotal' => ($a->rentalFeeSubtotal <=> $b->rentalFeeSubtotal) * $multiplier,
                    'total_fee' => ($a->totalFee <=> $b->totalFee) * $multiplier,
                    default => strcmp($a->application->application_code, $b->application->application_code) * $multiplier,
                };
            }

            if ($cmp !== 0) {
                return $cmp;
            }

            $codeCmp = strcmp($a->application->application_code, $b->application->application_code);
            if ($codeCmp !== 0) {
                return $codeCmp;
            }

            return $a->application->id <=> $b->application->id;
        });

        return $rows;
    }

    /**
     * @return list<string>
     */
    protected function buildFilterLabels(GozaRosterFilterDTO $filter): array
    {
        $labels = ['審査状況: '.$filter->statusLabel()];

        if ($filter->memberType !== null) {
            $memberEnum = GozaMemberType::tryFrom($filter->memberType);
            $labels[] = '区分: '.($memberEnum?->shortLabel() ?? $filter->memberType);
        }

        if ($filter->search !== null && $filter->search !== '') {
            $labels[] = '検索: '.$filter->search;
        }

        return $labels;
    }
}
