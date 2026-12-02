<?php

namespace App\DTOs;

readonly class RentalOrderTotalsDTO
{
    public function __construct(
        public int $equipmentSubtotal,
        public int $expenseSubtotal,
        public int $subtotalExclTax,
        public float $taxRate,
        public int $taxAmount,
        public int $totalInclTax,
        public int $orderedEquipmentItemCount,
        public int $totalEquipmentQuantity,
        public int $expenseLineCount,
        public int $gozaRentalCostEstimate,
    ) {}
}
