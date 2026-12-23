<?php

namespace App\DTOs\StaffAvailability;

readonly class StaffFreeIntervalDTO
{
    public function __construct(
        public string $startHi,
        public string $endHi,
        public int $startMinutes,
        public int $endMinutes,
        public int $durationMinutes,
        public float $startPct,
        public float $widthPct,
    ) {}
}
