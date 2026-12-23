<?php

namespace App\DTOs\Task;

use App\Models\Section;
use App\Models\TaskGroup;
use Illuminate\Support\Collection;

readonly class TaskSectionGroupDTO
{
    /**
     * @param  Collection<int, TaskGroup>  $groups
     */
    public function __construct(
        public string $token,
        public ?Section $section,
        public string $title,
        public string $icon,
        public string $color,
        public string $sectionTypeShortLabel,
        public string $sectionTypeIcon,
        public string $sectionTypeBadgeClasses,
        public ?string $description,
        public bool $isUnassigned,
        public Collection $groups,
        public int $taskCount,
        public bool $isSingleSameNameGroup,
    ) {}
}
