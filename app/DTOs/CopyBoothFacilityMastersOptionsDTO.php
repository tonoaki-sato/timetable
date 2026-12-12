<?php

namespace App\DTOs;

use App\Models\Timetable;

readonly class CopyBoothFacilityMastersOptionsDTO
{
    public function __construct(
        public Timetable $sourceTimetable,
        public Timetable $targetTimetable,
        public bool $overwrite = false,
        public bool $copyMapPlacements = true,
        public bool $syncBaseMapOnPlacementCopy = true,
    ) {}
}
