<?php

namespace App\DTOs;

use App\Models\GozaIncident;
use App\Models\LaneRequest;
use App\Models\Timetable;
use App\Models\TimetableTask;
use Illuminate\Database\Eloquent\Collection;

/**
 * 当日モード（司令塔コックピット）表示用 集約DTO
 */
readonly class OperationsDashboardDTO
{
    /**
     * @param  Collection<int, TimetableTask>  $nowTasks
     * @param  Collection<int, TimetableTask>  $nextTasks
     * @param  array{status: string, label: string}  $roadStatus
     * @param  array{status: string, label: string}  $festivalStatus
     * @param  Collection<int, LaneRequest>  $pendingLaneRequests
     * @param  array<string, int>  $gozaReceptionSummary
     * @param  Collection<int, GozaIncident>  $recentGozaIncidents
     */
    public function __construct(
        public ?Timetable $timetable,
        public Collection $nowTasks,
        public Collection $nextTasks,
        public array $roadStatus,
        public array $festivalStatus,
        public int $checkedInStaffCount,
        public int $assignedStaffCount,
        public int $staffCheckInRate,
        public int $totalTasks,
        public int $completedTasks,
        public int $inProgressTasks,
        public int $pendingLaneRequestsCount,
        public Collection $pendingLaneRequests,
        public array $gozaReceptionSummary,
        public Collection $recentGozaIncidents,
    ) {}
}
