<?php

namespace App\DTOs\StaffAvailability;

readonly class StaffBusyIntervalDTO
{
    public function __construct(
        public int $taskId,
        public int $taskGroupId,
        public string $taskGroupName,
        public string $taskGroupIcon,
        public string $taskTitle,
        public string $taskType,
        public string $startHi,
        public string $endHi,
        public int $startMinutes,
        public int $endMinutes,
        public float $startPct,
        public float $widthPct,
        public bool $isRoutine,
        public bool $isSpot,
        public string $roleLabel,
    ) {}
}
