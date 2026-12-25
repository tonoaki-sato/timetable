<?php

namespace App\DTOs;

use App\Models\Task;
use App\Models\Timetable;
use Illuminate\Support\Collection;

readonly class NowTasksContextDTO
{
    /**
     * @param  Collection<int, Task>  $tasks
     */
    public function __construct(
        public bool $isMainEventDay,
        public ?Timetable $activeTimetable,
        public Collection $tasks,
        public string $currentTimeLabel,
        public string $actionUrl,
    ) {}
}
