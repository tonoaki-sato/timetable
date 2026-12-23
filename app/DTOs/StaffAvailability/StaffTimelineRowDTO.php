<?php

namespace App\DTOs\StaffAvailability;

use App\Enums\StaffAvailabilityStatus;
use App\Models\EditionLaneStaff;
use App\Models\EditionTaskGroupStaff;
use App\Models\LaneDispatch;
use App\Models\Staff;

readonly class StaffTimelineRowDTO
{
    /**
     * @param  array<int, EditionLaneStaff>  $laneAssignments
     * @param  array<int, array{lane_id: int, lane_name: string, lane_icon: string, is_lead: bool, is_hq: bool, mobility_label: string, phase_label: string}>  $affiliations
     * @param  array<int, EditionTaskGroupStaff>  $taskGroupAssignments
     * @param  array<int, StaffBusyIntervalDTO>  $busyIntervals
     * @param  array<int, StaffFreeIntervalDTO>  $freeIntervals
     * @param  array<int, StaffConflictDTO>  $conflicts
     */
    public function __construct(
        public Staff $staff,
        public array $laneAssignments,
        public array $affiliations,
        public bool $isLeader,
        public bool $isHeadquarters,
        public bool $isFixed,
        public bool $hasDayOfAssignment,
        public array $taskGroupAssignments,
        public array $busyIntervals,
        public array $freeIntervals,
        public array $conflicts,
        public ?LaneDispatch $activeDispatch,
        public StaffAvailabilityStatus $currentStatus,
        public ?string $nextTaskStartHi,
        public ?int $minutesUntilNextTask,
        public int $totalBusyMinutes,
        public int $totalFreeMinutes,
    ) {}
}
