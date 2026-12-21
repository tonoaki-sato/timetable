<?php

namespace App\Services;

use App\DTOs\OperationsDashboardDTO;
use App\Models\GozaIncident;
use App\Models\Timetable;
use App\Models\TimetableTask;
use App\Repositories\Contracts\LaneRequestRepositoryInterface;
use App\Repositories\Contracts\TimetableLaneDispatchRepositoryInterface;
use App\Repositories\Contracts\TimetableTaskRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class OperationsDashboardService
{
    protected TimetableLaneDispatchRepositoryInterface $dispatchRepository;

    public function __construct(
        protected TimetableTaskRepositoryInterface $taskRepository,
        protected LaneRequestRepositoryInterface $laneRequestRepository,
        protected GozaCheckinService $gozaCheckinService,
        ?TimetableLaneDispatchRepositoryInterface $dispatchRepository = null,
    ) {
        $this->dispatchRepository = $dispatchRepository ?? app(TimetableLaneDispatchRepositoryInterface::class);
    }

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
                hqStandbyCount: 0,
                assignedStaffCount: 0,
                totalTasks: 0,
                activeDispatchesCount: 0,
                pendingLaneRequestsCount: 0,
                pendingLaneRequests: new Collection,
                gozaReceptionSummary: [
                    'approved_count' => 0,
                    'checked_in_count' => 0,
                    'expected_count' => 0,
                    'absent_count' => 0,
                    'unpaid_attending_count' => 0,
                    'unpaid_all_count' => 0,
                    'due_total_amount' => 0,
                    'collected_today_amount' => 0,
                    'item_sales_today_amount' => 0,
                    'total_cash_today_amount' => 0,
                    'rented_apps_count' => 0,
                ],
                recentGozaIncidents: new Collection,
            );
        }

        $nowHi = $now->format('H:i');
        $plus60Hi = $now->copy()->addMinutes(60)->format('H:i');

        $tasks = $this->taskRepository->getWithLaneByTimetableId($timetable->id);
        $totalTasks = $tasks->count();

        $nowTasks = $tasks->filter(function (TimetableTask $task) use ($nowHi): bool {
            $start = substr((string) $task->start_time, 0, 5);
            $end = substr((string) $task->end_time, 0, 5);
            if ($start === '' || $end === '') {
                return false;
            }
            if ($start === $end) {
                return $start <= $nowHi && $nowHi <= $end;
            }

            return $start <= $nowHi && $nowHi < $end;
        })->take(6)->values();

        $nowTaskIds = $nowTasks->pluck('id')->all();

        $nextTasks = $tasks->filter(function (TimetableTask $task) use ($nowHi, $plus60Hi, $nowTaskIds): bool {
            if (in_array($task->id, $nowTaskIds, true)) {
                return false;
            }
            $start = substr((string) $task->start_time, 0, 5);

            return $start > $nowHi && $start <= $plus60Hi;
        })->take(6)->values();

        // 班単位の配置ユニーク人数（班長・主担当 ＋ 固定メンバー）および本部待機・応援状況を算出
        $lanes = $timetable->timetableLanes()
            ->with(['fixedStaff:id', 'lane:id,is_headquarters'])
            ->get(['id', 'lane_id', 'lead_staff_id']);

        $assignedStaffIds = collect();
        $hqMemberIds = collect();
        foreach ($lanes as $tl) {
            $laneStaffIds = [];
            if ($tl->lead_staff_id !== null) {
                $laneStaffIds[] = (int) $tl->lead_staff_id;
            }
            foreach ($tl->fixedStaff as $fs) {
                $laneStaffIds[] = (int) $fs->id;
            }
            foreach ($laneStaffIds as $staffId) {
                $assignedStaffIds->push($staffId);
                if ($tl->isHeadquarters()) {
                    $hqMemberIds->push($staffId);
                }
            }
        }
        $assignedStaffIds = $assignedStaffIds->unique()->values();
        $hqMemberIds = $hqMemberIds->unique()->values();

        $assignedStaffCount = $assignedStaffIds->count();
        $activeDispatchedStaffIds = $this->dispatchRepository->getActiveDispatchedStaffIds($timetable->id);
        $activeDispatchesCount = $this->dispatchRepository->countActiveForTimetable($timetable->id);
        $hqStandbyCount = $hqMemberIds
            ->reject(fn (int $staffId): bool => in_array($staffId, $activeDispatchedStaffIds, true))
            ->count();

        // 当該運行日に紐づく未完了現場要請
        $laneIds = $lanes->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $pendingLaneRequests = $this->laneRequestRepository->getPendingForLanes($laneIds, 8);

        // ござ市 当日受付・インシデント速報（開催回次データから当該開催日分を抽出）
        $gozaReceptionSummary = [
            'approved_count' => 0,
            'checked_in_count' => 0,
            'expected_count' => 0,
            'absent_count' => 0,
            'unpaid_all_count' => 0,
            'collected_today_amount' => 0,
            'item_sales_today_amount' => 0,
            'total_cash_today_amount' => 0,
            'rented_apps_count' => 0,
        ];
        $recentGozaIncidents = new Collection;

        $edition = $timetable->festivalEdition;
        if ($edition !== null) {
            $dayNumber = $timetable->resolveEditionDayNumber() === 2 ? 2 : 1;
            $gozaReceptionData = $this->gozaCheckinService->getReceptionData($edition);
            $gozaReceptionSummary = $gozaReceptionData['summary']->forDay($dayNumber);

            $recentGozaIncidents = GozaIncident::query()
                ->with(['application.vendor', 'reporter'])
                ->where('festival_edition_id', $edition->id)
                ->where(static function ($q) use ($dayNumber): void {
                    $q->where('incident_day', $dayNumber)
                        ->orWhereNull('incident_day');
                })
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get();
        }

        return new OperationsDashboardDTO(
            timetable: $timetable,
            nowTasks: new Collection($nowTasks->all()),
            nextTasks: new Collection($nextTasks->all()),
            roadStatus: $timetable->getRoadStatusAt($nowHi),
            festivalStatus: $timetable->getFestivalStatusAt($nowHi),
            hqStandbyCount: $hqStandbyCount,
            assignedStaffCount: $assignedStaffCount,
            totalTasks: $totalTasks,
            activeDispatchesCount: $activeDispatchesCount,
            pendingLaneRequestsCount: $pendingLaneRequests->count(),
            pendingLaneRequests: $pendingLaneRequests,
            gozaReceptionSummary: $gozaReceptionSummary,
            recentGozaIncidents: $recentGozaIncidents,
        );
    }
}
