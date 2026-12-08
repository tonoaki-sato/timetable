<?php

namespace App\DTOs\Staff;

use App\Models\Staff;
use App\Models\StaffCheckIn;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableLaneDispatch;
use App\Models\TimetableTask;
use Illuminate\Support\Collection;

readonly class MyShiftViewDataDTO
{
    /**
     * @param  Collection<int, MyShiftTimetableOptionDTO>  $timetableOptions
     * @param  Collection<int, TimetableLane>  $affiliatedLanes
     * @param  Collection<int, TimetableLaneDispatch>  $activeDispatches
     * @param  Collection<int, TimetableTask>  $tasks
     * @param  Collection<string, Collection<int, TimetableTask>>  $groupedTasks
     * @param  Collection<int, MyShiftLaneFilterOptionDTO>  $laneFilters
     * @param  Collection<int, TimetableLane>  $ledLanes
     */
    public function __construct(
        public Staff $staff,
        public Collection $timetableOptions,
        public ?Timetable $activeTimetable,
        public ?StaffCheckIn $activeTimetableCheckIn,
        public bool $canCheckInActiveTimetable,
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
        public ?TimetableTask $currentTask,
        public ?TimetableTask $nextTask,
        public Collection $ledLanes,
        public int $totalTaskCount,
        public int $pendingLeaderRequestCount,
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
            'activeTimetableCheckIn' => $this->activeTimetableCheckIn,
            'canCheckInActiveTimetable' => $this->canCheckInActiveTimetable,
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
        ];
    }
}
