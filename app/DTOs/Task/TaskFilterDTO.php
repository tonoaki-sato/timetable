<?php

namespace App\DTOs\Task;

use Carbon\Carbon;

readonly class TaskFilterDTO
{
    public function __construct(
        public ?Carbon $dateFrom = null,
        public ?Carbon $dateTo = null,
        public ?int $taskGroupId = null,
        public string $laneFilter = 'all',
        public string $viewMode = 'grouped',
        public ?string $keyword = null,
        public string $sort = 'datetime',
        public string $activePreset = 'edition',
    ) {}

    public function hasDateRange(): bool
    {
        return $this->dateFrom !== null || $this->dateTo !== null;
    }

    public function isUnassignedLaneFilter(): bool
    {
        return $this->laneFilter === 'unassigned';
    }

    public function laneIdFilter(): ?int
    {
        return ctype_digit($this->laneFilter) ? (int) $this->laneFilter : null;
    }
}
