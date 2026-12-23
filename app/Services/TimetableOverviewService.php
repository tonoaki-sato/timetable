<?php

namespace App\Services;

use App\DTOs\TimetableOverviewDTO;
use App\Models\BoothFacilityMaster;
use App\Models\GozaDayCheckin;
use App\Models\GozaIncident;
use App\Models\LogisticsOperation;
use App\Models\SiteMapPlacement;
use App\Models\Task;
use App\Models\Timetable;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\LogisticsOperationRepositoryInterface;
use App\Repositories\Contracts\SectionDispatchRepositoryInterface;
use App\Repositories\Contracts\SectionRequestRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Carbon\Carbon;

class TimetableOverviewService
{
    protected SectionRequestRepositoryInterface $sectionRequestRepository;

    protected LogisticsOperationRepositoryInterface $logisticsOperationRepository;

    protected SectionDispatchRepositoryInterface $dispatchRepository;

    protected EditionSectionRepositoryInterface $editionSectionRepository;

    protected TaskRepositoryInterface $taskRepository;

    public function __construct(
        ?SectionRequestRepositoryInterface $sectionRequestRepository = null,
        ?LogisticsOperationRepositoryInterface $logisticsOperationRepository = null,
        ?SectionDispatchRepositoryInterface $dispatchRepository = null,
        ?TaskRepositoryInterface $taskRepository = null,
        ?EditionSectionRepositoryInterface $editionSectionRepository = null,
    ) {
        $this->sectionRequestRepository = $sectionRequestRepository ?? app(SectionRequestRepositoryInterface::class);
        $this->logisticsOperationRepository = $logisticsOperationRepository ?? app(LogisticsOperationRepositoryInterface::class);
        $this->dispatchRepository = $dispatchRepository ?? app(SectionDispatchRepositoryInterface::class);
        $this->taskRepository = $taskRepository ?? app(TaskRepositoryInterface::class);
        $this->editionSectionRepository = $editionSectionRepository ?? app(EditionSectionRepositoryInterface::class);
    }

    /**
     * 運行計画に紐づく全体集計コンテキストを生成
     */
    public function getOverview(Timetable $timetable, ?Carbon $now = null): TimetableOverviewDTO
    {
        $now = $now ?? Carbon::now('Asia/Tokyo');

        // 1. 運行時間帯と所要時間
        $startStr = (string) $timetable->start_time;
        $endStr = (string) $timetable->end_time;
        $startFormatted = substr($startStr, 0, 5);
        $endFormatted = substr($endStr, 0, 5);

        $durationLabel = '0時間';
        try {
            $startCarbon = Carbon::createFromFormat('H:i:s', strlen($startStr) === 5 ? $startStr.':00' : $startStr);
            $endCarbon = Carbon::createFromFormat('H:i:s', strlen($endStr) === 5 ? $endStr.':00' : $endStr);
            if ($startCarbon && $endCarbon) {
                $diffMinutes = $startCarbon->diffInMinutes($endCarbon);
                $hours = floor($diffMinutes / 60);
                $mins = $diffMinutes % 60;
                $durationLabel = $hours.'時間'.($mins > 0 ? " {$mins}分" : '');
            }
        } catch (\Throwable) {
            $durationLabel = '未定';
        }

        // 曜日判定
        $weekdayNames = ['日', '月', '火', '水', '木', '金', '土'];
        $weekdayLabel = $timetable->target_date ? $weekdayNames[$timetable->target_date->dayOfWeek] : '';
        $isWeekend = in_array($timetable->target_date?->dayOfWeek, [0, 6], true);

        // 2. 作業タスク計画集計（対象日ベース・疎結合）
        $tasks = $timetable->target_date !== null
            ? $this->taskRepository->getOverlappingDate($timetable->target_date)
            : collect();
        $totalTasks = $tasks->count();
        $spotTasksCount = $tasks->filter(fn (Task $t): bool => $t->isSpot())->count();
        $routineTasksCount = $totalTasks - $spotTasksCount;

        $criticalTasksCollection = $tasks->filter(fn (Task $t): bool => (bool) $t->is_critical)->values();
        $criticalTasksCount = $criticalTasksCollection->count();

        // 3. 担当班体制（開催回次単位）・当日一時応援派遣集計
        $sections = $timetable->festivalEdition !== null
            ? EditionSectionService::orderIntoTree($this->editionSectionRepository->getForEdition($timetable->festivalEdition))
            : collect();
        $sectionsCount = $sections->count();
        $leadConfiguredCount = $sections->filter(fn ($l): bool => $l->lead_staff_id !== null)->count();
        $memberStaffCount = (int) $sections->sum(fn ($l): int => $l->staffAssignmentsForDate($timetable->target_date)->count());
        $activeDispatchesCount = $timetable->target_date !== null
            ? $this->dispatchRepository->countActiveForDate($timetable->target_date)
            : 0;

        // 4. 資材搬入出・物流配備集計（当該開催回次 × 当該運行日の便）
        $logisticsOperations = ($timetable->festival_edition_id !== null && $timetable->target_date !== null)
            ? $this->logisticsOperationRepository->getForEditionAndDate(
                (int) $timetable->festival_edition_id,
                $timetable->target_date->format('Y-m-d')
            )
            : collect();

        $activeLogisticsOps = $logisticsOperations->filter(fn (LogisticsOperation $op): bool => ! $op->isCancelled());
        $uniqueEquipmentCount = $activeLogisticsOps
            ->flatMap(fn (LogisticsOperation $op) => $op->items->pluck('item_name'))
            ->unique()
            ->filter()
            ->count();
        $totalLogisticsOperations = $activeLogisticsOps->count();
        $completedLogisticsOperations = $activeLogisticsOps->where('status', 'completed')->count();
        $inProgressLogisticsOperations = $activeLogisticsOps->where('status', 'in_progress')->count();
        $logisticsProgressPercent = $totalLogisticsOperations > 0
            ? (int) round(($completedLogisticsOperations / $totalLogisticsOperations) * 100)
            : 0;
        $witnessRequiredOperations = $activeLogisticsOps->where('witness_required', true)->count();

        // 5. 道路規制 ＆ 現場要請（当計画に紐づくもの）
        $roadPeriods = $timetable->road_periods ?? [];
        $festivalPeriods = $timetable->festival_periods ?? [];
        $roadPeriodsCount = count($roadPeriods);
        $festivalPeriodsCount = count($festivalPeriods);

        $currentTimeStr = $now->format('H:i');
        $hasActiveRoadClosure = false;
        foreach ($roadPeriods as $rp) {
            $start = substr((string) ($rp['start_time'] ?? ''), 0, 5);
            $end = substr((string) ($rp['end_time'] ?? ''), 0, 5);
            if (($rp['status'] ?? '') === 'closed' && $start <= $currentTimeStr && $currentTimeStr <= $end) {
                $hasActiveRoadClosure = true;
                break;
            }
        }

        $pendingSectionRequests = $timetable->target_date !== null
            ? $this->sectionRequestRepository->getPendingForDate($timetable->target_date, 6)->all()
            : [];

        // 6. 会場配置・図面・ござ市当日実績件数
        $boothFacilityMastersCount = 0;
        $siteMapPlacementsCount = 0;
        $gozaCheckinsCount = 0;
        $gozaIncidentsCount = 0;
        if ($timetable->festival_edition_id !== null) {
            $dayNumber = $timetable->resolveEditionDayNumber();
            $dayMasterQuery = BoothFacilityMaster::query()
                ->where('festival_edition_id', $timetable->festival_edition_id)
                ->forParticipationDayNumber($dayNumber);
            $boothFacilityMastersCount = (clone $dayMasterQuery)->count();
            $siteMapPlacementsCount = SiteMapPlacement::query()
                ->whereIn('booth_facility_master_id', (clone $dayMasterQuery)->select('id'))
                ->count();

            $gozaCheckinsCount = GozaDayCheckin::query()
                ->whereHas('application', static fn ($q) => $q->where('festival_edition_id', $timetable->festival_edition_id))
                ->count();
            $gozaIncidentsCount = GozaIncident::query()
                ->where('festival_edition_id', $timetable->festival_edition_id)
                ->count();
        }

        return new TimetableOverviewDTO(
            startFormatted: $startFormatted,
            endFormatted: $endFormatted,
            durationLabel: $durationLabel,
            weekdayLabel: $weekdayLabel,
            isWeekend: $isWeekend,
            totalTasks: $totalTasks,
            spotTasksCount: $spotTasksCount,
            routineTasksCount: $routineTasksCount,
            criticalTasksCount: $criticalTasksCount,
            criticalTasks: $criticalTasksCollection->all(),
            sectionsCount: $sectionsCount,
            leadConfiguredCount: $leadConfiguredCount,
            memberStaffCount: $memberStaffCount,
            activeDispatchesCount: $activeDispatchesCount,
            uniqueEquipmentCount: $uniqueEquipmentCount,
            totalLogisticsOperations: $totalLogisticsOperations,
            completedLogisticsOperations: $completedLogisticsOperations,
            inProgressLogisticsOperations: $inProgressLogisticsOperations,
            logisticsProgressPercent: $logisticsProgressPercent,
            witnessRequiredOperations: $witnessRequiredOperations,
            roadPeriodsCount: $roadPeriodsCount,
            festivalPeriodsCount: $festivalPeriodsCount,
            pendingSectionRequestsCount: count($pendingSectionRequests),
            pendingSectionRequests: $pendingSectionRequests,
            hasActiveRoadClosure: $hasActiveRoadClosure,
            boothFacilityMastersCount: $boothFacilityMastersCount,
            siteMapPlacementsCount: $siteMapPlacementsCount,
            gozaCheckinsCount: $gozaCheckinsCount,
            gozaIncidentsCount: $gozaIncidentsCount,
        );
    }
}
