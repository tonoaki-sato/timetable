<?php

namespace App\DTOs;

use App\Models\Task;
use App\Models\Timetable;
use Illuminate\Support\Collection;

readonly class NextTasksContextDTO
{
    /**
     * @param  Collection<int, Task>  $tasks
     */
    public function __construct(
        public bool $isMainEventDay,
        public ?Timetable $activeTimetable,
        public Collection $tasks,
        public int $totalNextCount,
        public ?string $nextStartTimeLabel,
        public ?string $remainingTimeLabel,
        public string $actionUrl,
    ) {}
}
