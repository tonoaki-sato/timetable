<?php

namespace App\DTOs\Goza;

use App\Enums\Goza\GozaMemberType;
use App\Models\GozaApplication;

readonly class GozaRosterRowDTO
{
    /**
     * @param  array<int, array{requested_qty: int, bundled_qty: int}>  $equipmentQuantities
     * @param  array<string, mixed>  $detailModalPayload
     */
    public function __construct(
        public GozaApplication $application,
        public string $vendorName,
        public GozaMemberType $memberType,
        public string $boothName,
        public string $phone,
        public string $representative,
        public float $totalBoothUnits,
        public array $equipmentQuantities,
        public int $boothFeeSubtotal,
        public int $rentalFeeSubtotal,
        public int $feeAdjustment,
        public int $totalFee,
        public array $detailModalPayload,
    ) {}

    public function equipmentRequestedQty(int $rentalItemId): int
    {
        return (int) ($this->equipmentQuantities[$rentalItemId]['requested_qty'] ?? 0);
    }

    public function equipmentBundledQty(int $rentalItemId): int
    {
        return (int) ($this->equipmentQuantities[$rentalItemId]['bundled_qty'] ?? 0);
    }
}
