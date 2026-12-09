<?php

namespace App\Services;

use App\DTOs\GlobalDashboardDTO;
use App\DTOs\WorkspaceContextDTO;
use App\Enums\WorkspaceMode;
use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Repositories\Contracts\LocationRepositoryInterface;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use Carbon\Carbon;

class GlobalDashboardService
{
    public function __construct(
        protected ScheduleRepositoryInterface $scheduleRepository,
        protected TimetableRepositoryInterface $timetableRepository,
        protected PhaseService $phaseService,
        protected StaffRepositoryInterface $staffRepository,
        protected EquipmentRepositoryInterface $equipmentRepository,
        protected LocationRepositoryInterface $locationRepository,
        protected ?ReadinessChecklistService $readinessChecklistService = null,
        protected ?OperationsDashboardService $operationsDashboardService = null,
    ) {
        $this->readinessChecklistService ??= app(ReadinessChecklistService::class);
        $this->operationsDashboardService ??= app(OperationsDashboardService::class);
    }

    /**
     * 本部総合統括ダッシュボード表示用集約データを取得
     */
    public function getOverview(?Carbon $now = null, ?WorkspaceContextDTO $context = null): GlobalDashboardDTO
    {
        $now = $now ?? Carbon::now('Asia/Tokyo');
        $context ??= app(WorkspaceContextService::class)->resolve(now: $now);

        // 1. 年間スケジュール進捗集計
        $statusSummary = $this->scheduleRepository->getStatusSummary();
        $totalSchedules = $statusSummary['total'] ?? 0;
        $completedSchedules = $statusSummary['completed'] ?? 0;
        $pendingSchedules = $totalSchedules - $completedSchedules;
        $completionRate = $totalSchedules > 0 ? (int) round(($completedSchedules / $totalSchedules) * 100) : 0;

        // 2. スタッフ体制集計
        $staffTotalCount = $this->staffRepository->getActiveCount();
        $staffLeaderCount = $this->staffRepository->getActiveLeaderCount();

        // 3. 資機材・拠点アセット集計
        $equipmentTotalCount = $this->equipmentRepository->getTotalCount();
        $locationTotalCount = $this->locationRepository->getTotalCount();

        // 4. 運行日程（タイムテーブル）集計 & カウントダウン
        $timetables = $this->timetableRepository->getAll()->sortBy('target_date')->values();
        $timetablesCount = $timetables->count();
        $activeTimetablesCount = $timetables->where('status', 'active')->count();

        $nextTimetable = $timetables->first(function ($t): bool {
            return $t->target_date !== null && ($t->target_date->isToday() || $t->target_date->isFuture());
        }) ?? $timetables->first();

        $daysUntilMainEvent = null;
        $nextEventName = null;
        if ($nextTimetable && $nextTimetable->target_date) {
            $today = $now->copy()->startOfDay();
            $target = $nextTimetable->target_date->copy()->startOfDay();
            $diffDays = (int) $today->diffInDays($target, false);
            $daysUntilMainEvent = max(0, $diffDays);
            $nextEventName = $nextTimetable->name;
        }

        // 5. 直近の会議・打合せ（最大3件）
        $upcomingMeetings = $this->scheduleRepository->getUpcomingMeetings(3);

        // 6. 直近の許認可・申請・協議（最大3件）
        $upcomingPermits = $this->scheduleRepository->getUpcomingPermits(3);

        // 7. 現在の年間フェーズ
        $phaseContext = $this->phaseService->getCurrentContext($now);

        // 8. モード別データ（準備モード: 完了度チェックリスト / 当日モード: 司令塔コックピット）
        $mode = $context->mode;
        $readinessItems = [];
        $readinessScorePercent = 100;
        $operations = null;

        if ($mode === WorkspaceMode::Operations) {
            $operations = $this->operationsDashboardService->build($context->timetable, $now);
        } else {
            $readiness = $this->readinessChecklistService->evaluate($context);
            $readinessItems = $readiness['items'];
            $readinessScorePercent = $readiness['score_percent'];
        }

        return new GlobalDashboardDTO(
            scheduleTotalCount: $totalSchedules,
            scheduleCompletedCount: $completedSchedules,
            schedulePendingCount: $pendingSchedules,
            scheduleCompletionRate: $completionRate,
            staffTotalCount: $staffTotalCount,
            staffLeaderCount: $staffLeaderCount,
            equipmentTotalCount: $equipmentTotalCount,
            locationTotalCount: $locationTotalCount,
            timetablesCount: $timetablesCount,
            activeTimetablesCount: $activeTimetablesCount,
            upcomingMeetings: $upcomingMeetings,
            upcomingPermits: $upcomingPermits,
            timetables: $timetables,
            daysUntilMainEvent: $daysUntilMainEvent,
            nextEventName: $nextEventName,
            phaseContext: $phaseContext,
            mode: $mode,
            readinessItems: $readinessItems,
            readinessScorePercent: $readinessScorePercent,
            operations: $operations,
        );
    }

    /**
     * ダッシュボードのリアルタイム更新API向け軽量メトリクス取得
     *
     * @return array{
     *     days_until_main_event: ?int,
     *     schedule_completion_rate: int,
     *     mode: string,
     *     pending_requests_count?: int,
     *     hq_standby_count?: int,
     *     active_dispatches_count?: int,
     *     assigned_staff_count?: int,
     *     now_tasks_count?: int,
     *     goza_checked_in_count?: int,
     *     goza_unpaid_count?: int,
     *     goza_incidents_count?: int
     * }
     */
    public function getRealtimeMetrics(?Carbon $now = null, ?WorkspaceMode $mode = null, ?int $timetableId = null): array
    {
        $now = $now ?? Carbon::now('Asia/Tokyo');

        $statusSummary = $this->scheduleRepository->getStatusSummary();
        $totalSchedules = $statusSummary['total'] ?? 0;
        $completedSchedules = $statusSummary['completed'] ?? 0;
        $completionRate = $totalSchedules > 0 ? (int) round(($completedSchedules / $totalSchedules) * 100) : 0;

        $timetables = $this->timetableRepository->getAll()->sortBy('target_date')->values();
        $nextTimetable = $timetables->first(function ($t): bool {
            return $t->target_date !== null && ($t->target_date->isToday() || $t->target_date->isFuture());
        }) ?? $timetables->first();

        $daysUntilMainEvent = null;
        if ($nextTimetable && $nextTimetable->target_date) {
            $today = $now->copy()->startOfDay();
            $target = $nextTimetable->target_date->copy()->startOfDay();
            $diffDays = (int) $today->diffInDays($target, false);
            $daysUntilMainEvent = max(0, $diffDays);
        }

        $result = [
            'days_until_main_event' => $daysUntilMainEvent,
            'schedule_completion_rate' => $completionRate,
            'mode' => ($mode ?? WorkspaceMode::Planning)->value,
        ];

        if ($mode === WorkspaceMode::Operations) {
            $targetTimetable = ($timetableId !== null ? $timetables->firstWhere('id', $timetableId) : null)
                ?? $timetables->firstWhere('status', 'active')
                ?? $nextTimetable;

            if ($targetTimetable !== null) {
                $ops = $this->operationsDashboardService->build($targetTimetable, $now);
                $result['pending_requests_count'] = $ops->pendingLaneRequestsCount;
                $result['hq_standby_count'] = $ops->hqStandbyCount;
                $result['active_dispatches_count'] = $ops->activeDispatchesCount;
                $result['assigned_staff_count'] = $ops->assignedStaffCount;
                $result['now_tasks_count'] = $ops->nowTasks->count();
                $result['goza_checked_in_count'] = (int) ($ops->gozaReceptionSummary['checked_in_count'] ?? 0);
                $result['goza_unpaid_count'] = (int) ($ops->gozaReceptionSummary['unpaid_all_count'] ?? 0);
                $result['goza_incidents_count'] = $ops->recentGozaIncidents->count();
            }
        }

        return $result;
    }
}
