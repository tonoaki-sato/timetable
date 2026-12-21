<?php

namespace App\DTOs\Goza;

readonly class GozaDayItemSaleRowDTO
{
    public function __construct(
        public int $id,
        public int $saleDay,
        public ?int $gozaApplicationId,
        public string $vendorLabel,
        public int $gozaRentalItemId,
        public string $itemName,
        public string $unitLabel,
        public int $quantity,
        public int $unitPrice,
        public int $subtotalAmount,
        public string $notes,
    ) {}
}
