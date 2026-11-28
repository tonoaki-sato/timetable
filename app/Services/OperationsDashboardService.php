<?php

namespace App\Services;

use App\DTOs\OperationsDashboardDTO;
use App\Models\GozaIncident;
use App\Models\Timetable;
use App\Models\TimetableTask;
use App\Repositories\Contracts\LaneRequestRepositoryInterface;
use App\Repositories\Contracts\StaffCheckInRepositoryInterface;
use App\Repositories\Contracts\TimetableTaskRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class OperationsDashboardService
{
    public function __construct(
        protected TimetableTaskRepositoryInterface $taskRepository,
        protected StaffCheckInRepositoryInterface $checkInRepository,
        protected LaneRequestRepositoryInterface $laneRequestRepository,
        protected GozaCheckinService $gozaCheckinService,
    ) {}

    /**
     * 当日モード（司令塔コックピット）表示用のリアルタイム集約データを取得
     */
    public function build(?Timetable $timetable, ?Carbon $now = null): OperationsDashboardDTO
    {
        $now = $now ?? Carbon::now('Asia/Tokyo');

        if ($timetable === null) {
            return new OperationsDashboardDTO(
                timetable: null,
                nowTasks: new Collection,
                nextTasks: new Collection,
                roadStatus: ['status' => 'open', 'label' => '通常'],
                festivalStatus: ['status' => 'inactive', 'label' => '開催前'],
                checkedInStaffCount: 0,
                assignedStaffCount: 0,
                staffCheckInRate: 0,
                totalTasks: 0,
                completedTasks: 0,
                inProgressTasks: 0,
                pendingLaneRequestsCount: 0,
                pendingLaneRequests: new Collection,
                gozaReceptionSummary: [
                    'approved_count' => 0,
                    'checked_in_count' => 0,
                    'expected_count' => 0,
                    'absent_count' => 0,
                    'unpaid_all_count' => 0,
                    'unreturned_apps_count' => 0,
                    'collected_today_amount' => 0,
                    'extra_bag_sales_today_amount' => 0,
                ],
                recentGozaIncidents: new Collection,
            );
        }

        $nowHi = $now->format('H:i');
        $plus60Hi = $now->copy()->addMinutes(60)->format('H:i');

        $tasks = $this->taskRepository->getWithAssignmentsAndLaneByTimetableId($timetable->id)
            ->filter(fn (TimetableTask $task): bool => $task->status !== 'cancelled')
            ->values();

        $totalTasks = $tasks->count();
        $completedTasks = $tasks->where('status', 'completed')->count();
        $inProgressTasks = $tasks->where('status', 'in_progress')->count();

        $nowTasks = $tasks->filter(function (TimetableTask $task) use ($nowHi): bool {
            if ($task->status === 'completed') {
                return false;
            }
            if ($task->status === 'in_progress') {
                return true;
            }
            $start = substr((string) $task->start_time, 0, 5);
            $end = substr((string) $task->end_time, 0, 5);

            return $start !== '' && $end !== '' && $start <= $nowHi && $end > $nowHi;
        })->take(6)->values();

        $nowTaskIds = $nowTasks->pluck('id')->all();

        $nextTasks = $tasks->filter(function (TimetableTask $task) use ($nowHi, $plus60Hi, $nowTaskIds): bool {
            if ($task->status === 'completed' || in_array($task->id, $nowTaskIds, true)) {
                return false;
            }
            $start = substr((string) $task->start_time, 0, 5);

            return $start > $nowHi && $start <= $plus60Hi;
        })->take(6)->values();

        // スタッフ到着状況
        $assignedStaffIds = $tasks
            ->flatMap(fn (TimetableTask $task) => $task->assignments
                ->where('attendance_status', '!=', 'absent')
                ->pluck('staff_id'))
            ->unique()
            ->filter()
            ->values();

        $checkedInStaffIds = $this->checkInRepository->getStaffIdsCheckedInForTimetable($timetable->id);
        $assignedStaffCount = $assignedStaffIds->count();
        $checkedInStaffCount = $assignedStaffCount > 0
            ? $assignedStaffIds->intersect($checkedInStaffIds)->count()
            : count($checkedInStaffIds);
        $staffCheckInRate = $assignedStaffCount > 0
            ? (int) min(100, round(($checkedInStaffCount / $assignedStaffCount) * 100))
            : 0;

        // 当該運行日に紐づく未完了現場要請
        $laneIds = $timetable->timetableLanes()->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $taskIds = $tasks->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $pendingLaneRequests = $this->laneRequestRepository->getPendingForLanesOrTasks($laneIds, $taskIds, 8);

        // ござ市 当日受付・インシデント速報
        $gozaReceptionData = $this->gozaCheckinService->getReceptionData($timetable);
        $recentGozaIncidents = GozaIncident::query()
            ->with(['application.vendor', 'reporter'])
            ->where('timetable_id', $timetable->id)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return new OperationsDashboardDTO(
            timetable: $timetable,
            nowTasks: new Collection($nowTasks->all()),
            nextTasks: new Collection($nextTasks->all()),
            roadStatus: $timetable->getRoadStatusAt($nowHi),
            festivalStatus: $timetable->getFestivalStatusAt($nowHi),
            checkedInStaffCount: $checkedInStaffCount,
            assignedStaffCount: $assignedStaffCount,
            staffCheckInRate: $staffCheckInRate,
            totalTasks: $totalTasks,
            completedTasks: $completedTasks,
            inProgressTasks: $inProgressTasks,
            pendingLaneRequestsCount: $pendingLaneRequests->count(),
            pendingLaneRequests: $pendingLaneRequests,
            gozaReceptionSummary: $gozaReceptionData['summary'],
            recentGozaIncidents: $recentGozaIncidents,
        );
    }
}
