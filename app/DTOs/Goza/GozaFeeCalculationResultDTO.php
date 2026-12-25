<?php

namespace App\DTOs\Goza;

readonly class GozaFeeCalculationResultDTO
{
    /**
     * @param  array<int, array{booth_category: string, booth_units: float, unit_fee: int, subtotal_fee: int}>  $lines
     * @param  array<int, array{goza_item_id: int, requested_qty: int, bundled_qty: int, unit_price: int, unit_pack_size: int, unit_label: string, subtotal_fee: int}>  $equipments
     */
    public function __construct(
        public float $totalBoothUnits,
        public int $boothFeeSubtotal,
        public int $rentalFeeSubtotal,
        public int $feeAdjustment,
        public int $totalFee,
        public array $lines,
        public array $equipments,
    ) {}
}
