<?php

namespace App\DTOs\StaffAvailability;

use App\Enums\StaffAttendanceStatus;
use App\Enums\StaffAvailabilityStatus;
use App\Models\EditionSectionStaff;
use App\Models\SectionDispatch;
use App\Models\Staff;

readonly class StaffTimelineRowDTO
{
    /**
     * @param  array<int, EditionSectionStaff>  $sectionAssignments
     * @param  array<int, array{section_id: int, section_name: string, section_icon: string, is_lead: bool, is_hq: bool, role_label: string, mobility_label: string, is_day_of: bool}>  $affiliations
     * @param  array<int, StaffBusyIntervalDTO>  $busyIntervals
     * @param  array<int, StaffFreeIntervalDTO>  $freeIntervals
     * @param  array<int, StaffConflictDTO>  $conflicts
     */
    public function __construct(
        public Staff $staff,
        public array $sectionAssignments,
        public array $affiliations,
        public bool $isLeader,
        public bool $isHeadquarters,
        public bool $isFixed,
        public bool $hasDayOfAssignment,
        public array $busyIntervals,
        public array $freeIntervals,
        public array $conflicts,
        public ?SectionDispatch $activeDispatch,
        public StaffAvailabilityStatus $currentStatus,
        public ?string $nextTaskStartHi,
        public ?int $minutesUntilNextTask,
        public int $totalBusyMinutes,
        public int $totalFreeMinutes,
        public StaffAttendanceStatus $attendanceStatus = StaffAttendanceStatus::Unconfirmed,
    ) {}
}
