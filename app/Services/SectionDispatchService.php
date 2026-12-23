<?php

namespace App\Services;

use App\Enums\SectionDispatchStatus;
use App\Enums\SectionRequestStatus;
use App\Enums\SectionStaffRole;
use App\Enums\StaffAttendanceStatus;
use App\Enums\StaffAttribute;
use App\Enums\WorkspaceMode;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use App\Models\SectionDispatch;
use App\Models\SectionRequest;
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
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SectionDispatchService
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
    public function getAssignmentWorkspaceViewData(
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

        // 対象日有効メンバー・班長・人数集計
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

        // 当日タスク・班別サマリー（目安最大人数・時間帯）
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

        // 空き時間・稼働状態・応援候補レポート算出（欠席者除外済み）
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

        // 当日受付テーブル行構築（配置済スタッフ＋未配置スタッフ）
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

        // 応援候補を派遣元班（source_section_id）単位にグルーピング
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
     * 班へのメンバー／班長配置
     */
    public function attachSectionStaff(
        FestivalEdition $edition,
        EditionSection $editionSection,
        int $staffId,
        SectionStaffRole $role = SectionStaffRole::Member,
        bool $isDayOf = false,
        bool $isFixed = false,
        ?string $targetDate = null,
        ?string $notes = null,
    ): EditionSectionStaff {
        if ((int) $editionSection->festival_edition_id !== (int) $edition->id) {
            throw new DomainException('指定された担当班はこの開催回次に属していません。');
        }

        $staff = $this->staffRepository->findOrFail($staffId);
        if (! $staff->is_active) {
            throw new DomainException("スタッフ「{$staff->name}」は現在無効化されているため配置できません。");
        }

        $normalizedDate = ($targetDate !== null && trim($targetDate) !== '') ? substr(trim($targetDate), 0, 10) : null;

        // 本部班所属時は常に流動可（is_fixed = false）へ強制
        $resolvedFixed = $editionSection->isHeadquarters() ? false : $isFixed;

        if ($this->editionSectionRepository->findStaffAssignment((int) $editionSection->id, $staffId, $normalizedDate) !== null) {
            $scopeLabel = $normalizedDate !== null ? $normalizedDate : '全日程共通';
            throw new DomainException("「{$staff->name}」は既に「{$editionSection->name}」（{$scopeLabel}）に配置されています。");
        }

        return $this->editionSectionRepository->createStaffAssignment([
            'edition_section_id' => $editionSection->id,
            'staff_id' => $staffId,
            'role' => $role->value,
            'target_date' => $normalizedDate,
            'is_day_of' => $isDayOf,
            'is_fixed' => $resolvedFixed,
            'notes' => ($notes !== null && trim($notes) !== '') ? trim($notes) : null,
        ]);
    }

    /**
     * 班所属メンバーの役割・専任固定フラグ・メモを更新
     */
    public function updateSectionStaff(
        EditionSectionStaff $assignment,
        ?SectionStaffRole $role = null,
        ?bool $isFixed = null,
        ?string $notes = null,
    ): EditionSectionStaff {
        $assignment->loadMissing(['editionSection.section', 'staff']);
        $editionSection = $assignment->editionSection;

        $isCurrentlyDispatched = $editionSection !== null
            && $this->dispatchRepository->hasActiveForStaffInEdition(
                (int) $editionSection->festival_edition_id,
                (int) $assignment->staff_id,
                (int) $editionSection->section_id
            );

        if ($isFixed === true && $editionSection !== null && $editionSection->isHeadquarters()) {
            throw new DomainException('本部所属メンバーは流動プールのため「専任固定」には変更できません。');
        }

        if ($isCurrentlyDispatched && ($isFixed === true || $role === SectionStaffRole::Leader)) {
            throw new DomainException('現在他班へ一時応援派遣中のメンバーです。先に帰任させてから変更してください。');
        }

        $payload = [];
        if ($role !== null) {
            $payload['role'] = $role->value;
        }
        if ($isFixed !== null) {
            $payload['is_fixed'] = $isFixed;
        }
        if ($notes !== null) {
            $payload['notes'] = trim($notes) !== '' ? trim($notes) : null;
        }

        if ($payload !== []) {
            $this->editionSectionRepository->updateStaffAssignment($assignment, $payload);
        }

        return $assignment->fresh(['editionSection.section', 'staff']) ?? $assignment;
    }

    /**
     * 班からのメンバー／班長配置解除
     */
    public function detachSectionStaff(EditionSectionStaff $assignment): void
    {
        $assignment->loadMissing(['editionSection', 'staff']);
        $editionSection = $assignment->editionSection;

        if ($editionSection !== null
            && $this->dispatchRepository->hasActiveForStaffInEdition((int) $editionSection->festival_edition_id, (int) $assignment->staff_id, (int) $editionSection->section_id)) {
            throw new DomainException('現在他班へ一時応援派遣中のメンバーです。先に帰任させてから解除してください。');
        }

        $this->editionSectionRepository->deleteStaffAssignment($assignment);
    }

    /**
     * 本部または空き時間のある他班（流動可メンバー）から他班へ一時応援派遣する
     *
     * @param  array<int, int|string>  $staffIds
     * @return Collection<int, SectionDispatch>
     */
    public function dispatchStaff(
        FestivalEdition $edition,
        Carbon|string $targetDate,
        int $sourceSectionId,
        int $targetSectionId,
        array $staffIds,
        ?int $sectionRequestId = null,
        ?string $notes = null,
        ?int $userId = null,
    ): Collection {
        $cleanStaffIds = array_values(array_unique(array_map('intval', array_filter($staffIds))));
        if ($cleanStaffIds === []) {
            throw new DomainException('応援派遣するスタッフを1名以上選択してください。');
        }

        $dateStr = $targetDate instanceof Carbon ? $targetDate->toDateString() : substr($targetDate, 0, 10);

        return DB::transaction(function () use (
            $edition,
            $dateStr,
            $sourceSectionId,
            $targetSectionId,
            $cleanStaffIds,
            $sectionRequestId,
            $notes,
            $userId,
        ): Collection {
            $sourceEditionSection = $this->editionSectionRepository->findForEditionBySectionId($edition, $sourceSectionId);
            if (! $sourceEditionSection) {
                throw new DomainException('指定された派遣元班はこの開催回次の体制に含まれていません。');
            }

            $targetEditionSection = $this->editionSectionRepository->findForEditionBySectionId($edition, $targetSectionId);
            if (! $targetEditionSection) {
                throw new DomainException('指定された応援先班はこの開催回次の体制に含まれていません。');
            }

            if ($sourceSectionId === $targetSectionId) {
                throw new DomainException('派遣元と応援先に同じ班を指定することはできません。');
            }

            $sectionRequest = null;
            if ($sectionRequestId !== null) {
                $sectionRequest = SectionRequest::find($sectionRequestId);
                if (! $sectionRequest
                    || $sectionRequest->target_date?->toDateString() !== $dateStr
                    || (int) $sectionRequest->section_id !== $targetSectionId) {
                    throw new DomainException('指定された応援要請が対象日・応援先班と一致しません。');
                }
            }

            $sourceAssignmentsByStaffId = $sourceEditionSection
                ->staffAssignmentsForDate($dateStr)
                ->keyBy('staff_id');

            $checkinsByStaffId = $this->checkinRepository
                ->getForEditionAndDate($edition, $dateStr)
                ->keyBy('staff_id');

            $staffMap = $this->staffRepository->findByIds($cleanStaffIds)->keyBy('id');
            $now = now();
            $created = new Collection;

            foreach ($cleanStaffIds as $staffId) {
                /** @var Staff|null $staff */
                $staff = $staffMap->get($staffId);
                if (! $staff || ! $staff->is_active) {
                    throw new DomainException('無効または存在しないスタッフは応援派遣できません。');
                }

                /** @var EditionSectionStaff|null $membership */
                $membership = $sourceAssignmentsByStaffId->get($staffId);
                if ($membership === null) {
                    throw new DomainException("スタッフ「{$staff->name}」は派遣元班（{$sourceEditionSection->name}）の対象日メンバーではありません。");
                }

                if ($membership->isLeader()) {
                    throw new DomainException("「{$staff->name}」は派遣元班（{$sourceEditionSection->name}）の{$sourceEditionSection->leadRoleLabel()}のため一時応援派遣できません。");
                }

                if (! $sourceEditionSection->isHeadquarters() && $membership->isFixed()) {
                    throw new DomainException("スタッフ「{$staff->name}」は専任固定のため他班へ応援派遣できません。");
                }

                /** @var StaffDayCheckin|null $checkin */
                $checkin = $checkinsByStaffId->get($staffId);
                if ($checkin !== null && $checkin->isAbsent()) {
                    throw new DomainException("スタッフ「{$staff->name}」は本日欠席のため応援派遣できません。");
                }

                $existingActive = $this->dispatchRepository->findActiveForStaffOnDate($dateStr, $staffId);
                if ($existingActive !== null) {
                    throw new DomainException("スタッフ「{$staff->name}」はすでに別班へ応援派遣中です。先に帰任させてください。");
                }

                $activeTask = $this->availabilityService->findActiveTaskForStaffAt($edition, $staffId, $dateStr, $now);
                if ($activeTask !== null) {
                    throw new DomainException("スタッフ「{$staff->name}」は現在タスク「{$activeTask->title}」で稼働中のため応援派遣できません。");
                }

                $dispatch = $this->dispatchRepository->create([
                    'festival_edition_id' => $edition->id,
                    'target_date' => $dateStr,
                    'source_section_id' => $sourceSectionId,
                    'target_section_id' => $targetSectionId,
                    'staff_id' => $staffId,
                    'section_request_id' => $sectionRequestId,
                    'status' => SectionDispatchStatus::Dispatched->value,
                    'dispatched_at' => $now,
                    'returned_at' => null,
                    'dispatched_by_user_id' => $userId,
                    'notes' => $notes,
                ]);
                $created->push($dispatch);
            }

            if ($sectionRequest !== null && $sectionRequest->status === SectionRequestStatus::Pending->value) {
                $this->sectionRequestRepository->update($sectionRequest, [
                    'status' => SectionRequestStatus::Approved->value,
                ]);
            }

            return $created;
        });
    }

    /**
     * 一時応援派遣中のスタッフを派遣元班へ帰任させる
     */
    public function returnToSourceSection(SectionDispatch $dispatch): SectionDispatch
    {
        if (! $dispatch->isDispatched()) {
            throw new DomainException('この応援派遣はすでに帰任済みです。');
        }

        $this->dispatchRepository->markReturned($dispatch, now());

        return $dispatch->fresh(['staff', 'sourceSection', 'targetSection']) ?? $dispatch;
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
