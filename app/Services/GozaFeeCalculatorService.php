<?php

namespace App\Services;

use App\DTOs\GozaFeeCalculationResultDTO;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaMemberType;
use App\Models\GozaFeeMaster;
use App\Models\GozaRentalItem;
use App\Repositories\Contracts\GozaMasterRepositoryInterface;
use Illuminate\Validation\ValidationException;

class GozaFeeCalculatorService
{
    public function __construct(
        protected GozaMasterRepositoryInterface $gozaMasterRepository
    ) {}

    /**
     * 出店料・貸出備品料（2日間分込み）・特例調整を含めた確定金額とスナップショット明細を算出
     *
     * @param  array<int, array{booth_category: string, booth_units: float|int|string}>  $lines
     * @param  array<int, array{goza_rental_item_id: int, requested_qty: int|string}>  $equipments
     *
     * @throws ValidationException
     */
    public function calculate(
        GozaMemberType $memberType,
        array $lines,
        array $equipments = [],
        int $feeAdjustment = 0,
    ): GozaFeeCalculationResultDTO {
        $feeMasters = $this->gozaMasterRepository->getAllFeeMasters()->keyBy('booth_category');
        $rentalItems = $this->gozaMasterRepository->getAllRentalItems()->keyBy('id');

        $calculatedLines = [];
        $totalBoothUnits = 0.0;
        $boothFeeSubtotal = 0;
        $remainingMemberFirstUnit = $memberType === GozaMemberType::Member ? 1.0 : 0.0;

        foreach ($lines as $line) {
            $categoryValue = (string) ($line['booth_category'] ?? '');
            $units = round((float) ($line['booth_units'] ?? 0), 1);

            if ($units <= 0.0) {
                continue;
            }

            $category = GozaBoothCategory::tryFrom($categoryValue);
            /** @var GozaFeeMaster|null $master */
            $master = $feeMasters->get($categoryValue);

            if ($category === null || $master === null) {
                throw ValidationException::withMessages([
                    'lines' => ["出店区分「{$categoryValue}」の現行料金マスターが見つかりません。"],
                ]);
            }

            if ($memberType === GozaMemberType::Member) {
                $firstPortion = min($remainingMemberFirstUnit, $units);
                $extraPortion = max(0.0, round($units - $firstPortion, 1));
                $remainingMemberFirstUnit = max(0.0, round($remainingMemberFirstUnit - $firstPortion, 1));

                $subtotal = (int) round(
                    ($firstPortion * $master->member_first_unit_fee)
                    + ($extraPortion * $master->member_extra_unit_fee)
                );
                $unitFeeSnapshot = $extraPortion > 0.0
                    ? $master->member_extra_unit_fee
                    : $master->member_first_unit_fee;
            } else {
                $subtotal = (int) round($units * $master->general_unit_fee);
                $unitFeeSnapshot = $master->general_unit_fee;
            }

            $calculatedLines[] = [
                'booth_category' => $category->value,
                'booth_units' => $units,
                'unit_fee' => (int) $unitFeeSnapshot,
                'subtotal_fee' => $subtotal,
            ];

            $totalBoothUnits = round($totalBoothUnits + $units, 1);
            $boothFeeSubtotal += $subtotal;
        }

        $normalizedEquipments = [];
        $bundledAllowanceByChildId = [];

        foreach ($equipments as $eq) {
            $rentalItemId = (int) ($eq['goza_rental_item_id'] ?? 0);
            $qty = (int) ($eq['requested_qty'] ?? 0);

            if ($rentalItemId <= 0 || $qty <= 0) {
                continue;
            }

            /** @var GozaRentalItem|null $item */
            $item = $rentalItems->get($rentalItemId);
            if ($item === null) {
                throw ValidationException::withMessages([
                    'equipments' => ["選択された貸出品（ID: {$rentalItemId}）が見つかりません。"],
                ]);
            }

            if ($item->equipment !== null && ! $item->equipment->category_enum->isAllowedForGozaRental()) {
                throw ValidationException::withMessages([
                    'equipments' => ["「{$item->name}」はござ市出店者への貸出対象外資機材です。"],
                ]);
            }

            $normalizedEquipments[] = [
                'item' => $item,
                'qty' => $qty,
            ];

            if ($item->bundled_rental_item_id !== null) {
                $childId = (int) $item->bundled_rental_item_id;
                $bundledAllowanceByChildId[$childId] = ($bundledAllowanceByChildId[$childId] ?? 0) + $qty;
            }
        }

        $calculatedEquipments = [];
        $rentalFeeSubtotal = 0;

        foreach ($normalizedEquipments as $entry) {
            /** @var GozaRentalItem $item */
            $item = $entry['item'];
            $qty = $entry['qty'];

            $allowance = $bundledAllowanceByChildId[$item->id] ?? 0;
            $bundledQty = min($qty, $allowance);
            $bundledAllowanceByChildId[$item->id] = max(0, $allowance - $bundledQty);
            $billableQty = max(0, $qty - $bundledQty);

            $subtotal = $billableQty * (int) $item->unit_price;
            $calculatedEquipments[] = [
                'goza_rental_item_id' => $item->id,
                'requested_qty' => $qty,
                'bundled_qty' => $bundledQty,
                'unit_price' => (int) $item->unit_price,
                'unit_pack_size' => (int) $item->unit_pack_size,
                'unit_label' => (string) $item->unit_label,
                'subtotal_fee' => $subtotal,
            ];

            $rentalFeeSubtotal += $subtotal;
        }

        $totalFee = max(0, $boothFeeSubtotal + $rentalFeeSubtotal + $feeAdjustment);

        return new GozaFeeCalculationResultDTO(
            totalBoothUnits: $totalBoothUnits,
            boothFeeSubtotal: $boothFeeSubtotal,
            rentalFeeSubtotal: $rentalFeeSubtotal,
            feeAdjustment: $feeAdjustment,
            totalFee: $totalFee,
            lines: $calculatedLines,
            equipments: $calculatedEquipments,
        );
    }
}
