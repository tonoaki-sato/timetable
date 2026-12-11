<?php

namespace App\DTOs;

readonly class EquipmentRequirementSummaryDTO
{
    public function __construct(
        public int $totalRequiredItemCount = 0,
        public int $totalRequiredQuantity = 0,
        public int $committeeItemCount = 0,
        public int $committeeTotalQuantity = 0,
        public int $rentalItemCount = 0,
        public int $rentalTotalQuantity = 0,
        public int $rentalEstimatedSubtotalExclTax = 0,
        public int $personalItemCount = 0,
        public int $personalTotalQuantity = 0,
        public int $shortageItemCount = 0,
        public int $maxExtinguisherCount = 0,
        public int $maxConeCount = 0,
        public int $approvedGozaApplicationCount = 0,
        public int $timetableCount = 0,
    ) {}
}
