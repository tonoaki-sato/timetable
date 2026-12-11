<?php

namespace App\DTOs;

use App\Models\Equipment;

readonly class EquipmentRequirementItemDTO
{
    /**
     * @param  array<int, array{source: string, label: string, quantity: int, unit: string, detail?: string, url?: string}>  $breakdowns
     */
    public function __construct(
        public Equipment $equipment,
        public int $equipmentId,
        public ?string $code,
        public string $name,
        public ?string $specification,
        public string $type,
        public string $unit,
        public string $storageLocationName,
        public ?string $ownerStaffName,
        public int $gozaQuantity,
        public int $boothPeakQuantity,
        public int $calculatedPeakQuantity,
        public int $autoRequiredQuantity,
        public ?int $manualRequiredQuantity,
        public int $totalRequiredQuantity,
        public ?int $stockQuantity,
        public ?int $bringInQuantity,
        public ?int $shortageOrSurplus,
        public ?string $editionNotes,
        public ?string $peakDayLabel,
        public ?int $latestRentalUnitPrice,
        public int $estimatedRentalSubtotal,
        public array $breakdowns = [],
    ) {}
}
