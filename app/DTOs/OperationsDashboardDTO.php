<?php

namespace App\DTOs;

use App\Models\GozaIncident;
use App\Models\LaneRequest;
use App\Models\Task;
use App\Models\Timetable;
use Illuminate\Database\Eloquent\Collection;

/**
 * 当日モード（司令塔コックピット）表示用 集約DTO
 */
readonly class OperationsDashboardDTO
{
    /**
     * @param  Collection<int, Task>  $nowTasks
     * @param  Collection<int, Task>  $nextTasks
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
        public int $hqStandbyCount,
        public int $assignedStaffCount,
        public int $totalTasks,
        public int $activeDispatchesCount,
        public int $pendingLaneRequestsCount,
        public Collection $pendingLaneRequests,
        public array $gozaReceptionSummary,
        public Collection $recentGozaIncidents,
    ) {}
}
