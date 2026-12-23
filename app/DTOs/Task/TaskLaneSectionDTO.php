<?php

namespace App\DTOs\Task;

use App\Models\Lane;
use App\Models\TaskGroup;
use Illuminate\Support\Collection;

readonly class TaskLaneSectionDTO
{
    /**
     * @param  Collection<int, TaskGroup>  $groups
     */
    public function __construct(
        public string $token,
        public ?Lane $lane,
        public string $title,
        public string $icon,
        public string $color,
        public string $laneTypeShortLabel,
        public string $laneTypeIcon,
        public string $laneTypeBadgeClasses,
        public ?string $description,
        public bool $isUnassigned,
        public Collection $groups,
        public int $taskCount,
        public bool $isSingleSameNameGroup,
    ) {}
}
