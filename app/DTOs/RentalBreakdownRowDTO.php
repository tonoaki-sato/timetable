<?php

namespace App\DTOs;

readonly class RentalBreakdownRowDTO
{
    /**
     * @param  array<string, array{quantity: int, amount: int}>  $cells
     */
    public function __construct(
        public string $rowKey,
        public ?int $equipmentId,
        public ?int $rentalOrderLineId,
        public string $name,
        public string $specification,
        public string $unit,
        public int $unitPrice,
        public int $orderQuantity,
        public int $orderAmount,
        public int $breakdownTotalQuantity,
        public int $breakdownTotalAmount,
        public int $quantityDiff,
        public bool $isUnregisteredInOrder,
        public array $cells,
    ) {}

    /**
     * @return array{quantity: int, amount: int}
     */
    public function cellFor(string $columnKey): array
    {
        return $this->cells[$columnKey] ?? ['quantity' => 0, 'amount' => 0];
    }

    public function hasAnyQuantity(): bool
    {
        return $this->orderQuantity > 0 || $this->breakdownTotalQuantity > 0;
    }

    public function hasDiscrepancy(): bool
    {
        return $this->quantityDiff !== 0;
    }
}

