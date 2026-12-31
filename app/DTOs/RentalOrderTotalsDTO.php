<?php

namespace App\DTOs;

use App\Models\RentalOrderLine;
use App\Services\Rental\RentalOrderCalculator;

readonly class RentalOrderTotalsDTO
{
    /**
     * @param  array<int, int>  $overheadAmountsByLineId
     */
    public function __construct(
        public int $equipmentSubtotal,
        public int $laborExpenseSubtotal,
        public int $overheadBaseSubtotal,
        public int $overheadSubtotal,
        public int $discountSubtotal,
        public int $subtotalExclTax,
        public float $taxRate,
        public int $taxAmount,
        public int $totalInclTax,
        public int $orderedEquipmentItemCount,
        public int $totalEquipmentQuantity,
        public int $laborExpenseLineCount,
        public int $overheadLineCount,
        public int $discountLineCount,
        public int $nonEquipmentLineCount,
        public array $overheadAmountsByLineId = [],
    ) {}

    public function lineSubtotal(RentalOrderLine $line): int
    {
        if ($line->isOverhead()) {
            return $this->overheadAmountsByLineId[(int) $line->id]
                ?? RentalOrderCalculator::calculateOverheadAmount($this->overheadBaseSubtotal, (float) ($line->rate ?? 0.0));
        }

        return $line->subtotal;
    }
}
