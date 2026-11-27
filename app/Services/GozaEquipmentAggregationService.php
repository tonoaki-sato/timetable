<?php

namespace App\Services;

use App\Enums\EquipmentType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaRentalItem;
use App\Models\Timetable;
use Illuminate\Support\Collection;

class GozaEquipmentAggregationService
{
    /**
     * 指定開催回次の確定申込（approved）から貸出備品を集計し、
     * 実行委員会用意（在庫過不足・購入アラート）とレンタル会社発注リストを算出する。
     *
     * @return array{
     *   edition: ?FestivalEdition,
     *   committee_items: array<int, array<string, mixed>>,
     *   rental_items: array<int, array<string, mixed>>,
     *   other_items: array<int, array<string, mixed>>,
     *   extinguisher_by_timetable: array<int, array{timetable_id: int, name: string, target_date: ?string, count: int}>,
     *   summary: array<string, int>
     * }
     */
    public function aggregateForEdition(?FestivalEdition $edition): array
    {
        if (! $edition) {
            return $this->emptyResult();
        }

        $applications = GozaApplication::query()
            ->where('festival_edition_id', $edition->id)
            ->where('status', GozaApplicationStatus::Approved->value)
            ->with([
                'equipments.rentalItem.equipment.storageLocation',
            ])
            ->get();

        // 登録済み貸出マスターを先に読み込み、0件の備品や在庫情報も参照できるようにする
        $registeredRentalItems = GozaRentalItem::query()
            ->with(['equipment.storageLocation'])
            ->ordered()
            ->get();

        $buckets = [];

        foreach ($registeredRentalItems as $rentalItem) {
            $equipment = $rentalItem->equipment;
            if (! $equipment || ! $equipment->category_enum->isAllowedForGozaRental()) {
                continue;
            }

            $buckets[$equipment->id] ??= $this->initEquipmentBucket($equipment);
            $buckets[$equipment->id]['breakdowns'][$rentalItem->id] = [
                'rental_item_id' => $rentalItem->id,
                'name' => $rentalItem->name,
                'unit_label' => $rentalItem->unit_label ?: '個',
                'unit_pack_size' => max(1, (int) $rentalItem->unit_pack_size),
                'requested_qty' => 0,
                'physical_qty' => 0,
                'subtotal_fee' => 0,
            ];
        }

        foreach ($applications as $application) {
            foreach ($application->equipments as $line) {
                $qty = (int) $line->requested_qty;
                if ($qty <= 0) {
                    continue;
                }

                $rentalItem = $line->rentalItem;
                $equipment = $rentalItem?->equipment;

                // パイプテント・パイプテント用三方幕は厳密除外
                if (! $equipment || ! $equipment->category_enum->isAllowedForGozaRental()) {
                    continue;
                }

                $packSize = max(1, (int) ($line->unit_pack_size ?: ($rentalItem->unit_pack_size ?? 1)));
                $physicalQty = $qty * $packSize;
                $unitLabel = $line->unit_label ?: ($rentalItem->unit_label ?? '個');

                $buckets[$equipment->id] ??= $this->initEquipmentBucket($equipment);
                $buckets[$equipment->id]['total_requested_qty'] += $qty;
                $buckets[$equipment->id]['total_physical_qty'] += $physicalQty;
                $buckets[$equipment->id]['total_fee'] += (int) $line->subtotal_fee;

                $rentalId = $rentalItem->id;
                if (! isset($buckets[$equipment->id]['breakdowns'][$rentalId])) {
                    $buckets[$equipment->id]['breakdowns'][$rentalId] = [
                        'rental_item_id' => $rentalId,
                        'name' => $rentalItem->name,
                        'unit_label' => $unitLabel,
                        'unit_pack_size' => $packSize,
                        'requested_qty' => 0,
                        'physical_qty' => 0,
                        'subtotal_fee' => 0,
                    ];
                }

                $buckets[$equipment->id]['breakdowns'][$rentalId]['requested_qty'] += $qty;
                $buckets[$equipment->id]['breakdowns'][$rentalId]['physical_qty'] += $physicalQty;
                $buckets[$equipment->id]['breakdowns'][$rentalId]['subtotal_fee'] += (int) $line->subtotal_fee;
            }
        }

        $committeeItems = [];
        $rentalItems = [];
        $otherItems = [];

        foreach ($buckets as $bucket) {
            /** @var Equipment $equipment */
            $equipment = $bucket['equipment'];
            $stockQty = $equipment->quantity !== null ? (int) $equipment->quantity : 0;
            $requiredPhysicalQty = (int) $bucket['total_physical_qty'];
            $shortageQty = max(0, $requiredPhysicalQty - $stockQty);

            $bucket['stock_qty'] = $stockQty;
            $bucket['shortage_qty'] = $shortageQty;
            $bucket['excess_qty'] = max(0, $stockQty - $requiredPhysicalQty);
            $bucket['needs_purchase_alert'] = $equipment->type === EquipmentType::Committee->value && $shortageQty > 0;
            $bucket['breakdowns'] = array_values(array_filter(
                $bucket['breakdowns'],
                static fn (array $b): bool => $b['requested_qty'] > 0
            ));

            if ($equipment->type === EquipmentType::Committee->value) {
                $committeeItems[] = $bucket;
            } elseif ($equipment->type === EquipmentType::Rental->value) {
                $rentalItems[] = $bucket;
            } else {
                $otherItems[] = $bucket;
            }
        }

        $sortByOrder = static fn (array $a, array $b): int => ($a['display_order'] <=> $b['display_order']) ?: ($a['equipment_id'] <=> $b['equipment_id']);
        usort($committeeItems, $sortByOrder);
        usort($rentalItems, $sortByOrder);
        usort($otherItems, $sortByOrder);

        $extinguisherByTimetable = $this->collectExtinguisherCounts($edition);
        $maxExtinguisherCount = collect($extinguisherByTimetable)->max('count') ?? 0;

        $shortageItems = array_filter($committeeItems, static fn (array $item): bool => $item['needs_purchase_alert']);

        return [
            'edition' => $edition,
            'committee_items' => $committeeItems,
            'rental_items' => $rentalItems,
            'other_items' => $otherItems,
            'extinguisher_by_timetable' => $extinguisherByTimetable,
            'summary' => [
                'approved_application_count' => $applications->count(),
                'committee_total_physical_qty' => (int) collect($committeeItems)->sum('total_physical_qty'),
                'committee_shortage_item_count' => count($shortageItems),
                'committee_shortage_total_qty' => (int) collect($shortageItems)->sum('shortage_qty'),
                'rental_total_physical_qty' => (int) collect($rentalItems)->sum('total_physical_qty'),
                'committee_fee_total' => (int) collect($committeeItems)->sum('total_fee'),
                'rental_fee_total' => (int) collect($rentalItems)->sum('total_fee'),
                'max_extinguisher_count' => (int) $maxExtinguisherCount,
            ],
        ];
    }

    /**
     * 対象回次の各運行日における消火器算定本数を集計
     *
     * @return array<int, array{timetable_id: int, name: string, target_date: ?string, count: int}>
     */
    protected function collectExtinguisherCounts(FestivalEdition $edition): array
    {
        /** @var Collection<int, Timetable> $timetables */
        $timetables = $edition->timetables()->withCount('gozaExtinguisherAllocations')->get();

        return $timetables->map(static fn (Timetable $tt): array => [
            'timetable_id' => $tt->id,
            'name' => $tt->name,
            'target_date' => $tt->target_date?->format('Y-m-d'),
            'count' => (int) $tt->goza_extinguisher_allocations_count,
        ])->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function initEquipmentBucket(Equipment $equipment): array
    {
        return [
            'equipment' => $equipment,
            'equipment_id' => $equipment->id,
            'code' => $equipment->code,
            'name' => $equipment->name,
            'specification' => $equipment->specification,
            'category' => $equipment->category,
            'category_label' => $equipment->category_enum->shortLabel(),
            'type' => $equipment->type,
            'stock_unit' => $equipment->unit ?: '個',
            'is_purchasable_on_shortage' => (bool) $equipment->is_purchasable_on_shortage,
            'is_approximate_quantity' => (bool) $equipment->is_approximate_quantity,
            'storage_location_name' => $equipment->storageLocation?->name ?? '番所地下倉庫',
            'display_order' => (int) $equipment->display_order,
            'total_requested_qty' => 0,
            'total_physical_qty' => 0,
            'total_fee' => 0,
            'stock_qty' => 0,
            'shortage_qty' => 0,
            'excess_qty' => 0,
            'needs_purchase_alert' => false,
            'breakdowns' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function emptyResult(): array
    {
        return [
            'edition' => null,
            'committee_items' => [],
            'rental_items' => [],
            'other_items' => [],
            'extinguisher_by_timetable' => [],
            'summary' => [
                'approved_application_count' => 0,
                'committee_total_physical_qty' => 0,
                'committee_shortage_item_count' => 0,
                'committee_shortage_total_qty' => 0,
                'rental_total_physical_qty' => 0,
                'committee_fee_total' => 0,
                'rental_fee_total' => 0,
                'max_extinguisher_count' => 0,
            ],
        ];
    }
}
