<?php

namespace App\DTOs\StaffAvailability;

readonly class StaffConflictDTO
{
    public function __construct(
        public string $taskTitleA,
        public string $taskGroupNameA,
        public string $taskTitleB,
        public string $taskGroupNameB,
        public string $overlapStartHi,
        public string $overlapEndHi,
        public bool $isSameTypeConflict,
    ) {}
}
