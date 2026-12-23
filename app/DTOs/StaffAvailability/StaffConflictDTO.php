<?php

namespace App\DTOs\StaffAvailability;

readonly class StaffConflictDTO
{
    public function __construct(
        public string $overlapStartHi,
        public string $overlapEndHi,
    ) {}
}
