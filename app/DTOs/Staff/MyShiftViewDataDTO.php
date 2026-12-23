<?php

namespace App\DTOs\Staff;

use App\Models\EditionLane;
use App\Models\LaneDispatch;
use App\Models\LaneRequest;
use App\Models\Staff;
use App\Models\Task;
use App\Models\Timetable;
use Illuminate\Support\Collection;

readonly class MyShiftViewDataDTO
{
    /**
     * @param  Collection<int, MyShiftTimetableOptionDTO>  $timetableOptions
     * @param  Collection<int, EditionLane>  $affiliatedLanes
     * @param  Collection<int, LaneDispatch>  $activeDispatches
     * @param  Collection<int, Task>  $tasks
     * @param  Collection<string, Collection<int, Task>>  $groupedTasks
     * @param  Collection<int, MyShiftLaneFilterOptionDTO>  $laneFilters
     * @param  Collection<int, EditionLane>  $ledLanes
     * @param  array<string, Collection<int, Task>>  $tasksByEditionLaneAndDate
     * @param  array<int, Collection<int, Task>>  $tasksByLaneId
     * @param  array<int, Collection<int, EditionLane>>  $childEditionLanesByParentLaneId
     * @param  array<int, EditionLane>  $parentEditionLaneByLaneId
     * @param  array<int, Collection<int, LaneDispatch>>  $incomingDispatchesByLaneId
     * @param  array<int, Collection<int, LaneRequest>>  $requestsByLaneId
     */
    public function __construct(
        public Staff $staff,
        public Collection $timetableOptions,
        public ?Timetable $activeTimetable,
        public bool $canOperateActiveTimetable,
        public bool $isBeforeOperationDayActiveTimetable,
        public bool $allTimetablesReadOnly,
        public bool $showAllTimetables,
        public string $timetableFilterValue,
        public Collection $affiliatedLanes,
        public Collection $activeDispatches,
        public Collection $tasks,
        public Collection $groupedTasks,
        public Collection $laneFilters,
        public ?Task $currentTask,
        public ?Task $nextTask,
        public Collection $ledLanes,
        public int $totalTaskCount,
        public int $pendingLeaderRequestCount,
        public array $tasksByLaneId = [],
        public array $childEditionLanesByParentLaneId = [],
        public array $parentEditionLaneByLaneId = [],
        public array $incomingDispatchesByLaneId = [],
        public array $requestsByLaneId = [],
    ) {}

    /**
     * ビューへ展開する配列形式に変換
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'viewData' => $this,
            'staff' => $this->staff,
            'timetableOptions' => $this->timetableOptions,
            'activeTimetable' => $this->activeTimetable,
            'canOperateActiveTimetable' => $this->canOperateActiveTimetable,
            'isBeforeOperationDayActiveTimetable' => $this->isBeforeOperationDayActiveTimetable,
            'allTimetablesReadOnly' => $this->allTimetablesReadOnly,
            'showAllTimetables' => $this->showAllTimetables,
            'timetableFilterValue' => $this->timetableFilterValue,
            'affiliatedLanes' => $this->affiliatedLanes,
            'activeDispatches' => $this->activeDispatches,
            'tasks' => $this->tasks,
            'groupedTasks' => $this->groupedTasks,
            'laneFilters' => $this->laneFilters,
            'currentTask' => $this->currentTask,
            'nextTask' => $this->nextTask,
            'ledLanes' => $this->ledLanes,
            'totalTaskCount' => $this->totalTaskCount,
            'pendingLeaderRequestCount' => $this->pendingLeaderRequestCount,
            'tasksByLaneId' => $this->tasksByLaneId,
            'childEditionLanesByParentLaneId' => $this->childEditionLanesByParentLaneId,
            'parentEditionLaneByLaneId' => $this->parentEditionLaneByLaneId,
            'incomingDispatchesByLaneId' => $this->incomingDispatchesByLaneId,
            'requestsByLaneId' => $this->requestsByLaneId,
        ];
    }
}
