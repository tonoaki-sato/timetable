<?php

namespace App\Services;

use App\DTOs\OperationsDashboardDTO;
use App\Models\EditionSection;
use App\Models\GozaIncident;
use App\Models\Task;
use App\Models\Timetable;
use App\Repositories\Contracts\SectionDispatchRepositoryInterface;
use App\Repositories\Contracts\SectionRequestRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class OperationsDashboardService
{
    protected SectionDispatchRepositoryInterface $dispatchRepository;

    public function __construct(
        protected TaskRepositoryInterface $taskRepository,
        protected SectionRequestRepositoryInterface $sectionRequestRepository,
        protected GozaCheckinService $gozaCheckinService,
        ?SectionDispatchRepositoryInterface $dispatchRepository = null,
    ) {
        $this->dispatchRepository = $dispatchRepository ?? app(SectionDispatchRepositoryInterface::class);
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
                pendingSectionRequestsCount: 0,
                pendingSectionRequests: new Collection,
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
        $targetDate = $timetable->target_date ?? $now;
        $refNow = $targetDate->copy()->setTime($now->hour, $now->minute, 0);
        $plus60 = $refNow->copy()->addMinutes(60);

        $tasks = $timetable->target_date !== null
            ? $this->taskRepository->getOverlappingDate($timetable->target_date)
            : new Collection;
        $totalTasks = $tasks->count();

        $nowTasks = $tasks->filter(function (Task $task) use ($refNow): bool {
            if (! $task->start_at || ! $task->end_at) {
                return false;
            }
            if ($task->start_at->equalTo($task->end_at)) {
                return $task->start_at->equalTo($refNow);
            }

            return $task->start_at->lte($refNow) && $refNow->lt($task->end_at);
        })->take(6)->values();

        $nowTaskIds = $nowTasks->pluck('id')->all();

        $nextTasks = $tasks->filter(function (Task $task) use ($refNow, $plus60, $nowTaskIds): bool {
            if (in_array($task->id, $nowTaskIds, true) || ! $task->start_at) {
                return false;
            }

            return $task->start_at->gt($refNow) && $task->start_at->lte($plus60);
        })->take(6)->values();

        // 開催回次・対象日単位の配置ユニーク人数（班長・主担当 ＋ メンバー）および当日応援状況を算出
        $sections = $timetable->festival_edition_id !== null
            ? EditionSection::query()
                ->where('festival_edition_id', $timetable->festival_edition_id)
                ->with(['staffAssignments', 'section:id,is_headquarters'])
                ->get(['id', 'section_id', 'lead_staff_id'])
            : new Collection;

        $assignedStaffIds = collect();
        $hqMemberIds = collect();
        foreach ($sections as $el) {
            $sectionStaffIds = [];
            if ($el->lead_staff_id !== null) {
                $sectionStaffIds[] = (int) $el->lead_staff_id;
            }
            foreach ($el->staffAssignmentsForDate($timetable->target_date) as $assignment) {
                $sectionStaffIds[] = (int) $assignment->staff_id;
                if ($el->isHeadquarters()) {
                    $hqMemberIds->push((int) $assignment->staff_id);
                }
            }
            foreach ($sectionStaffIds as $staffId) {
                $assignedStaffIds->push($staffId);
            }
        }
        $assignedStaffIds = $assignedStaffIds->unique()->values();
        $hqMemberIds = $hqMemberIds->unique()->values();

        $assignedStaffCount = $assignedStaffIds->count();
        $activeDispatchedStaffIds = $timetable->target_date !== null
            ? $this->dispatchRepository->getActiveDispatchedStaffIdsForDate($timetable->target_date)
            : [];
        $activeDispatchesCount = $timetable->target_date !== null
            ? $this->dispatchRepository->countActiveForDate($timetable->target_date)
            : 0;
        $hqStandbyCount = $hqMemberIds
            ->reject(fn (int $staffId): bool => in_array($staffId, $activeDispatchedStaffIds, true))
            ->count();

        // 当該実施日に紐づく未完了現場要請
        $pendingSectionRequests = $timetable->target_date !== null
            ? $this->sectionRequestRepository->getPendingForDate($timetable->target_date, 8)
            : new Collection;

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
            pendingSectionRequestsCount: $pendingSectionRequests->count(),
            pendingSectionRequests: $pendingSectionRequests,
            gozaReceptionSummary: $gozaReceptionSummary,
            recentGozaIncidents: $recentGozaIncidents,
        );
    }
}
