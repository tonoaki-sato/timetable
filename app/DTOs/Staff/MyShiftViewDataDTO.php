<?php

namespace App\DTOs\Staff;

use App\Models\EditionSection;
use App\Models\SectionDispatch;
use App\Models\SectionRequest;
use App\Models\Staff;
use App\Models\StaffDayCheckin;
use App\Models\Task;
use App\Models\Timetable;
use Illuminate\Support\Collection;

readonly class MyShiftViewDataDTO
{
    /**
     * @param  Collection<int, MyShiftTimetableOptionDTO>  $timetableOptions
     * @param  Collection<int, EditionSection>  $affiliatedSections
     * @param  Collection<int, SectionDispatch>  $activeDispatches
     * @param  Collection<int, Task>  $tasks
     * @param  Collection<string, Collection<int, Task>>  $groupedTasks
     * @param  Collection<int, MyShiftSectionFilterOptionDTO>  $sectionFilters
     * @param  Collection<int, EditionSection>  $ledSections
     * @param  array<int, Collection<int, Task>>  $tasksBySectionId
     * @param  array<int, Collection<int, EditionSection>>  $childEditionSectionsByParentSectionId
     * @param  array<int, EditionSection>  $parentEditionSectionBySectionId
     * @param  array<int, Collection<int, SectionDispatch>>  $incomingDispatchesBySectionId
     * @param  array<int, Collection<int, SectionRequest>>  $requestsBySectionId
     * @param  array<int, StaffDayCheckin>  $memberCheckinsByStaffId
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
        public Collection $affiliatedSections,
        public Collection $activeDispatches,
        public Collection $tasks,
        public Collection $groupedTasks,
        public Collection $sectionFilters,
        public ?Task $currentTask,
        public ?Task $nextTask,
        public Collection $ledSections,
        public int $totalTaskCount,
        public int $pendingLeaderRequestCount,
        public array $tasksBySectionId = [],
        public array $childEditionSectionsByParentSectionId = [],
        public array $parentEditionSectionBySectionId = [],
        public array $incomingDispatchesBySectionId = [],
        public array $requestsBySectionId = [],
        public ?StaffDayCheckin $myCheckin = null,
        public array $memberCheckinsByStaffId = [],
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
            'affiliatedSections' => $this->affiliatedSections,
            'activeDispatches' => $this->activeDispatches,
            'tasks' => $this->tasks,
            'groupedTasks' => $this->groupedTasks,
            'sectionFilters' => $this->sectionFilters,
            'currentTask' => $this->currentTask,
            'nextTask' => $this->nextTask,
            'ledSections' => $this->ledSections,
            'totalTaskCount' => $this->totalTaskCount,
            'pendingLeaderRequestCount' => $this->pendingLeaderRequestCount,
            'tasksBySectionId' => $this->tasksBySectionId,
            'childEditionSectionsByParentSectionId' => $this->childEditionSectionsByParentSectionId,
            'parentEditionSectionBySectionId' => $this->parentEditionSectionBySectionId,
            'incomingDispatchesBySectionId' => $this->incomingDispatchesBySectionId,
            'requestsBySectionId' => $this->requestsBySectionId,
            'myCheckin' => $this->myCheckin,
            'memberCheckinsByStaffId' => $this->memberCheckinsByStaffId,
        ];
    }
}
