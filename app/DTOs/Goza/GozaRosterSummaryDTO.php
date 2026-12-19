<?php

namespace App\DTOs\Goza;

readonly class GozaRosterSummaryDTO
{
    /**
     * @param  array<int, array{requested_qty: int, bundled_qty: int, physical_qty: int}>  $equipmentTotals
     */
    public function __construct(
        public int $totalCount,
        public float $totalBoothUnits,
        public array $equipmentTotals,
        public int $boothFeeSubtotalSum,
        public int $rentalFeeSubtotalSum,
        public int $feeAdjustmentSum,
        public int $totalFeeSum,
    ) {}

    public function equipmentRequestedTotal(int $rentalItemId): int
    {
        return (int) ($this->equipmentTotals[$rentalItemId]['requested_qty'] ?? 0);
    }

    public function equipmentBundledTotal(int $rentalItemId): int
    {
        return (int) ($this->equipmentTotals[$rentalItemId]['bundled_qty'] ?? 0);
    }

    public function equipmentPhysicalTotal(int $rentalItemId): int
    {
        return (int) ($this->equipmentTotals[$rentalItemId]['physical_qty'] ?? 0);
    }
}
