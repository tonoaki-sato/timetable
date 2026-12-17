<?php

namespace App\DTOs;

use App\Models\FestivalEdition;

readonly class CopyBoothFacilityMastersOptionsDTO
{
    public function __construct(
        public FestivalEdition $sourceEdition,
        public FestivalEdition $targetEdition,
        public bool $overwrite = false,
        public bool $copyMapPlacements = true,
    ) {}
}
