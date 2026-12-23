<?php

namespace App\DTOs\Task;

readonly class TaskLaneFilterOptionDTO
{
    public function __construct(
        public string $token,
        public ?int $laneId,
        public string $name,
        public string $icon,
        public string $color,
        public bool $isUnassigned,
        public bool $isSelected,
        public int $groupCount,
        public int $taskCount,
    ) {}
}
