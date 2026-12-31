<?php

namespace App\DTOs;

readonly class RentalBreakdownColumnDTO
{
    public function __construct(
        public string $key,
        public int $groupId,
        public string $groupKey,
        public ?int $boothMasterId,
        public string $columnKind,
        public string $headerTop,
        public string $headerBottom,
        public string $sourceSummary,
        public int $equipmentSubtotal,
        public int $laborExpenseSubtotal,
        public int $rentalTotal,
        public int $overheadSubtotal,
        public int $discountSubtotal,
        public int $subtotalExclTax,
        public int $taxAmount,
        public int $totalInclTax,
    ) {}

    public function isGroupSummary(): bool
    {
        return $this->columnKind === 'group_summary';
    }
}
