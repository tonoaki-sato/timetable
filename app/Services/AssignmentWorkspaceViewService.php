<?php

namespace App\Services;

use App\Enums\SectionStaffRole;
use App\Enums\StaffAttendanceStatus;
use App\Enums\StaffAttribute;
use App\Enums\WorkspaceMode;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use App\Models\Staff;
use App\Models\StaffDayCheckin;
use App\Models\Timetable;
use App\Presenters\SectionPresenter;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\SectionDispatchRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\SectionRequestRepositoryInterface;
use App\Repositories\Contracts\StaffDayCheckinRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class AssignmentWorkspaceViewService
{
    public function __construct(
        protected EditionSectionRepositoryInterface $editionSectionRepository,
        protected SectionRepositoryInterface $sectionRepository,
        protected SectionDispatchRepositoryInterface $dispatchRepository,
        protected SectionRequestRepositoryInterface $sectionRequestRepository,
        protected StaffRepositoryInterface $staffRepository,
        protected StaffDayCheckinRepositoryInterface $checkinRepository,
        protected StaffAvailabilityService $availabilityService,
        protected TaskRepositoryInterface $taskRepository,
    ) {}

    /**
     * 統合「人員配置」ワークスペース（3タブ: planning / checkin / dispatch）画面用データを構築
     *
     * @return array<string, mixed>
     */
    public function build(
        FestivalEdition $edition,
        Carbon|string|null $targetDate = null,
        ?string $initialTab = null,
        ?string $filterFrom = null,
        ?string $filterTo = null,
        ?WorkspaceMode $workspaceMode = null,
        bool $allDatesScope = false,
    ): array {
        $edition->loadMissing('timetables');
        $editionTimetables = $edition->timetables;

        $resolvedDate = $this->resolveTargetDate($editionTimetables, $targetDate);
        $targetDateStr = $resolvedDate->toDateString();
        $activeTimetable = $editionTimetables->first(
            static fn (Timetable $t): bool => $t->target_date?->toDateString() === $targetDateStr
        );

        $orderedSections = EditionSectionService::orderIntoTree(
            $this->editionSectionRepository->getForEdition($edition)
        );
        $availableMasterSections = SectionService::orderIntoTree(
            $this->sectionRepository->getAvailableForEdition($edition)
        );
        $activeStaff = $this->staffRepository->getActiveOrderedByAffiliation();
        $activeDispatches = $this->dispatchRepository->getActiveForDate($targetDateStr);
        $activeDispatchedStaffIds = $activeDispatches->pluck('staff_id')->map(static fn ($id): int => (int) $id)->unique()->all();
        $activeDispatchByStaffId = $activeDispatches->keyBy('staff_id');
        $dispatchLogs = $this->dispatchRepository->getForDate($targetDateStr);
        $pendingStaffingRequests = $this->sectionRequestRepository->getPendingStaffingForDate($targetDateStr);
        $checkinsByStaffId = $this->checkinRepository
            ->getForEditionAndDate($edition, $targetDateStr)
            ->keyBy('staff_id');

        $assignedStaffIdSet = [];
        $dayAssignmentsBySectionId = [];
        $leadersConfiguredCount = 0;
        $assignmentsByStaffId = [];

        /** @var EditionSection $el */
        foreach ($orderedSections as $el) {
            $effectiveAssignments = $allDatesScope
                ? $el->staffAssignments->values()
                : $el->staffAssignmentsForDate($targetDateStr);
            $dayAssignmentsBySectionId[(int) $el->id] = $effectiveAssignments;

            if ($effectiveAssignments->contains(static fn (EditionSectionStaff $a): bool => $a->isLeader())) {
                $leadersConfiguredCount++;
            }

            foreach ($effectiveAssignments as $assignment) {
                $sid = (int) $assignment->staff_id;
                $assignedStaffIdSet[$sid] = true;
                $assignment->setRelation('editionSection', $el);
                $assignmentsByStaffId[$sid][] = $assignment;
            }
        }

        $unassignedStaff = $activeStaff
            ->reject(static fn (Staff $staff): bool => isset($assignedStaffIdSet[(int) $staff->id]))
            ->values();

        $dayTasks = $this->taskRepository->getOverlappingDate($targetDateStr);
        $dayTasksBySectionId = [];
        foreach ($dayTasks as $task) {
            $sectionId = $task->taskGroup?->section_id;
            if ($sectionId !== null) {
                $dayTasksBySectionId[(int) $sectionId][] = $task;
            }
        }

        $sectionTaskSummaries = [];
        foreach ($orderedSections as $el) {
            $tasks = collect($dayTasksBySectionId[(int) $el->section_id] ?? []);
            $maxRequired = $tasks->max('required_people_count');
            $firstTask = $tasks->first();
            $lastTask = $tasks->last();
            $timeSummary = ($firstTask && $lastTask)
                ? $firstTask->clippedTimeRangeForDate($targetDateStr)['start'].'〜'.$lastTask->clippedTimeRangeForDate($targetDateStr)['end']
                : null;
            $assignedCount = ($dayAssignmentsBySectionId[(int) $el->id] ?? collect())->count();

            $sectionTaskSummaries[(int) $el->id] = [
                'tasks_count' => $tasks->count(),
                'time_summary' => $timeSummary,
                'max_required_people' => $maxRequired !== null ? (int) $maxRequired : null,
                'is_shortage' => $maxRequired !== null && $assignedCount < (int) $maxRequired,
            ];
        }

        $availabilityReport = $this->availabilityService->buildDailyReport(
            edition: $edition,
            targetDate: $targetDateStr,
            timetable: $activeTimetable,
            filterFromHi: $filterFrom,
            filterToHi: $filterTo,
            editionSections: $orderedSections,
            dayTasks: $dayTasks,
            activeDispatches: $activeDispatches,
            checkinsByStaffId: $checkinsByStaffId,
        );

        $checkinRows = [];
        $checkinSummary = [
            'planned_count' => 0,
            'present_count' => 0,
            'unconfirmed_count' => 0,
            'late_count' => 0,
            'absent_count' => 0,
            'day_of_count' => 0,
        ];

        foreach ($activeStaff as $staff) {
            $sid = (int) $staff->id;
            /** @var array<int, EditionSectionStaff> $staffAssignments */
            $staffAssignments = $assignmentsByStaffId[$sid] ?? [];
            $isAssigned = $staffAssignments !== [];
            $hasDayOf = false;
            foreach ($staffAssignments as $sa) {
                if ($sa->isDayOf()) {
                    $hasDayOf = true;
                }
            }

            /** @var StaffDayCheckin|null $checkin */
            $checkin = $checkinsByStaffId->get($sid);
            $statusEnum = $checkin?->attendance_status_enum ?? StaffAttendanceStatus::Unconfirmed;

            if ($isAssigned) {
                if ($hasDayOf) {
                    $checkinSummary['day_of_count']++;
                } else {
                    $checkinSummary['planned_count']++;
                }

                match ($statusEnum) {
                    StaffAttendanceStatus::Present => $checkinSummary['present_count']++,
                    StaffAttendanceStatus::Late => $checkinSummary['late_count']++,
                    StaffAttendanceStatus::Absent => $checkinSummary['absent_count']++,
                    StaffAttendanceStatus::Unconfirmed => $checkinSummary['unconfirmed_count']++,
                };
            }

            $checkinRows[] = [
                'staff' => $staff,
                'assignments' => $staffAssignments,
                'is_assigned' => $isAssigned,
                'has_day_of' => $hasDayOf,
                'checkin' => $checkin,
                'status' => $statusEnum,
                'primary_section_id' => $isAssigned ? (int) $staffAssignments[0]->editionSection?->section_id : null,
                'section_ids' => array_values(array_unique(array_map(
                    static fn (EditionSectionStaff $a): int => (int) ($a->editionSection?->section_id ?? 0),
                    $staffAssignments
                ))),
                'active_dispatch' => $activeDispatchByStaffId->get($sid),
            ];
        }

        $candidatesBySourceSection = [];
        foreach ($availabilityReport['dispatchCandidates'] as $candidate) {
            $candidatesBySourceSection[$candidate->sourceSectionId]['section_id'] = $candidate->sourceSectionId;
            $candidatesBySourceSection[$candidate->sourceSectionId]['section_name'] = $candidate->sourceSectionName;
            $candidatesBySourceSection[$candidate->sourceSectionId]['section_icon'] = $candidate->sourceSectionIcon;
            $candidatesBySourceSection[$candidate->sourceSectionId]['is_headquarters'] = $candidate->isHeadquarters;
            $candidatesBySourceSection[$candidate->sourceSectionId]['candidates'][] = $candidate;
        }
        $candidateSectionGroups = array_values($candidatesBySourceSection);

        $headquartersSections = $orderedSections->filter(static fn (EditionSection $el): bool => $el->isHeadquarters())->values();
        $defaultHqSection = $headquartersSections->first();

        $allowedTabs = ['planning', 'checkin', 'dispatch'];
        if (in_array($initialTab, $allowedTabs, true)) {
            $resolvedInitialTab = $initialTab;
        } elseif ($workspaceMode === WorkspaceMode::Operations) {
            $resolvedInitialTab = ($pendingStaffingRequests->isNotEmpty() || $activeDispatches->isNotEmpty())
                ? 'dispatch'
                : 'checkin';
        } else {
            $resolvedInitialTab = 'planning';
        }

        return [
            'edition' => $edition,
            'editionTimetables' => $editionTimetables,
            'targetDate' => $resolvedDate,
            'targetDateStr' => $targetDateStr,
            'allDatesScope' => $allDatesScope,
            'editionSections' => $orderedSections,
            'availableMasterSections' => $availableMasterSections,
            'dayAssignmentsBySectionId' => $dayAssignmentsBySectionId,
            'sectionTaskSummaries' => $sectionTaskSummaries,
            'defaultHqSection' => $defaultHqSection,
            'activeStaff' => $activeStaff,
            'unassignedStaff' => $unassignedStaff,
            'affiliations' => $activeStaff->pluck('affiliation')->filter()->unique()->values()->all(),
            'activeDispatches' => $activeDispatches,
            'activeDispatchedStaffIds' => $activeDispatchedStaffIds,
            'activeDispatchByStaffId' => $activeDispatchByStaffId,
            'dispatchLogs' => $dispatchLogs,
            'headquartersSections' => $headquartersSections,
            'targetDispatchSections' => $orderedSections->values(),
            'pendingStaffingRequests' => $pendingStaffingRequests,
            'checkinRows' => $checkinRows,
            'checkinSummary' => $checkinSummary,
            'leadersConfiguredCount' => $leadersConfiguredCount,
            'totalAssignedUniqueStaffCount' => count($assignedStaffIdSet),
            'unassignedStaffCount' => $unassignedStaff->count(),
            'hqStandbyCount' => count($availabilityReport['hqStandbyCandidates']),
            'availableOtherSectionCount' => count($availabilityReport['availableOtherSectionCandidates']),
            'activeDispatchCount' => $activeDispatches->count(),
            'pendingStaffingRequestsCount' => $pendingStaffingRequests->count(),
            'availabilityReport' => $availabilityReport,
            'candidateSectionGroups' => $candidateSectionGroups,
            'filterFrom' => $filterFrom,
            'filterTo' => $filterTo,
            'initialTab' => $resolvedInitialTab,
            'roleOptions' => SectionStaffRole::options(),
            'attendanceStatusOptions' => StaffAttendanceStatus::options(),
            'staffAttributeOptions' => StaffAttribute::options(),
            'colorOptions' => SectionPresenter::COLOR_OPTIONS,
        ];
    }

    /**
     * @param  Collection<int, Timetable>  $editionTimetables
     */
    protected function resolveTargetDate(Collection $editionTimetables, Carbon|string|null $targetDate): Carbon
    {
        if ($targetDate instanceof Carbon) {
            return $targetDate->copy()->startOfDay();
        }

        if (is_string($targetDate) && trim($targetDate) !== '') {
            return Carbon::parse($targetDate)->startOfDay();
        }

        $today = Carbon::now('Asia/Tokyo')->toDateString();
        $todayTt = $editionTimetables->first(static fn (Timetable $t): bool => $t->target_date?->toDateString() === $today);
        if ($todayTt?->target_date) {
            return $todayTt->target_date->copy()->startOfDay();
        }

        $upcoming = $editionTimetables->first(static fn (Timetable $t): bool => $t->target_date !== null && $t->target_date->toDateString() > $today);
        if ($upcoming?->target_date) {
            return $upcoming->target_date->copy()->startOfDay();
        }

        $first = $editionTimetables->first(static fn (Timetable $t): bool => $t->target_date !== null);
        if ($first?->target_date) {
            return $first->target_date->copy()->startOfDay();
        }

        return Carbon::now('Asia/Tokyo')->startOfDay();
    }
}
