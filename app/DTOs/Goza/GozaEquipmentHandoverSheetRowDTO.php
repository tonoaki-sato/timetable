<?php

namespace App\DTOs\Goza;

use App\Models\GozaApplication;

readonly class GozaEquipmentHandoverSheetRowDTO
{
    /**
     * @param  list<string>  $boothCodes
     * @param  list<array{
     *   name: string,
     *   unit_label: string,
     *   requested_qty: int,
     *   bundled_qty: int,
     *   unit_pack_size: int,
     *   physical_qty: int
     * }>  $items
     */
    public function __construct(
        public GozaApplication $application,
        public string $primaryCode,
        public array $boothCodes,
        public array $items,
    ) {}
}
