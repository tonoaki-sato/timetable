<?php

namespace App\Services;

use App\Enums\AssignmentPhase;
use App\Enums\SectionDispatchStatus;
use App\Enums\SectionRequestStatus;
use App\Enums\StaffMobilityType;
use App\Enums\TaskGroupStaffRole;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use App\Models\SectionDispatch;
use App\Models\SectionRequest;
use App\Models\Staff;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Presenters\SectionPresenter;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\EditionTaskGroupStaffRepositoryInterface;
use App\Repositories\Contracts\SectionDispatchRepositoryInterface;
use App\Repositories\Contracts\SectionRequestRepositoryInterface;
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
        protected SectionDispatchRepositoryInterface $dispatchRepository,
        protected SectionRequestRepositoryInterface $sectionRequestRepository,
        protected StaffRepositoryInterface $staffRepository,
        protected EditionTaskGroupStaffRepositoryInterface $taskGroupStaffRepository,
        protected StaffAvailabilityService $availabilityService,
        protected TaskRepositoryInterface $taskRepository,
    ) {}

    /**
     * 人員割り当て統合ワークスペース（4タブ）画面用データを構築
     *
     * @return array<string, mixed>
     */
    public function getAssignmentWorkspaceViewData(
        FestivalEdition $edition,
        Carbon|string|null $targetDate = null,
        ?string $initialTab = null,
        ?string $filterFrom = null,
        ?string $filterTo = null,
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
        $activeStaff = $this->staffRepository->getActiveOrderedByAffiliation();
        $activeDispatches = $this->dispatchRepository->getActiveForDate($targetDateStr);
        $activeDispatchedStaffIds = $activeDispatches->pluck('staff_id')->map(static fn ($id): int => (int) $id)->unique()->all();
        $activeDispatchByStaffId = $activeDispatches->keyBy('staff_id');
        $dispatchLogs = $this->dispatchRepository->getForDate($targetDateStr);
        $pendingStaffingRequests = $this->sectionRequestRepository->getPendingStaffingForDate($targetDateStr);

        // 班長・対象日有効メンバーとして配置済みのユニークスタッフID
        $assignedStaffIdSet = [];
        $dayAssignmentsBySectionId = [];
        foreach ($orderedSections as $el) {
            if ($el->lead_staff_id !== null) {
                $assignedStaffIdSet[(int) $el->lead_staff_id] = true;
            }
            $dayMembers = $el->staffAssignmentsForDate($targetDateStr);
            $dayAssignmentsBySectionId[(int) $el->id] = $dayMembers;
            foreach ($dayMembers as $assignment) {
                $assignedStaffIdSet[(int) $assignment->staff_id] = true;
            }
        }

        $unassignedStaff = $activeStaff
            ->reject(static fn (Staff $staff): bool => isset($assignedStaffIdSet[(int) $staff->id]))
            ->values();

        // タスクグループ一覧（班未割当含む・年次担当者・当日タスク時間帯サマリー付き）
        $taskGroups = TaskGroup::query()
            ->with(['section'])
            ->active()
            ->ordered()
            ->get();

        $tgAssignmentsAll = $this->taskGroupStaffRepository->getForEdition($edition);
        $tgAssignmentsForDate = $tgAssignmentsAll
            ->filter(static fn ($a): bool => $a->appliesToDate($targetDateStr))
            ->values();
        $tgAssignmentsByGroup = $tgAssignmentsForDate->groupBy('task_group_id');
        $dayTasks = $this->taskRepository->getOverlappingDate($targetDateStr);
        $dayTasksByGroup = $dayTasks->groupBy('task_group_id');

        // 空き時間・稼働状態・応援候補レポート算出（取得済みコレクションを再利用して重複クエリを回避）
        $availabilityReport = $this->availabilityService->buildDailyReport(
            edition: $edition,
            targetDate: $targetDateStr,
            timetable: $activeTimetable,
            filterFromHi: $filterFrom,
            filterToHi: $filterTo,
            editionSections: $orderedSections,
            tgAssignments: $tgAssignmentsForDate,
            dayTasks: $dayTasks,
            activeDispatches: $activeDispatches,
        );

        $taskGroupRows = $taskGroups->map(static function (TaskGroup $group) use ($tgAssignmentsByGroup, $dayTasksByGroup, $targetDateStr): array {
            $tasks = $dayTasksByGroup->get($group->id) ?? collect();
            $assignments = ($tgAssignmentsByGroup->get($group->id) ?? collect())->values();
            $maxRequired = $tasks->max('required_people_count');
            $firstTask = $tasks->first();
            $lastTask = $tasks->last();
            $timeSummary = ($firstTask && $lastTask)
                ? $firstTask->clippedTimeRangeForDate($targetDateStr)['start'].'〜'.$lastTask->clippedTimeRangeForDate($targetDateStr)['end']
                : null;

            return [
                'group' => $group,
                'assignments' => $assignments,
                'tasks_count' => $tasks->count(),
                'time_summary' => $timeSummary,
                'max_required_people' => $maxRequired !== null ? (int) $maxRequired : null,
                'is_shortage' => $maxRequired !== null && $assignments->count() < (int) $maxRequired,
            ];
        })->values();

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

        $allowedTabs = ['task_groups', 'sections', 'availability', 'dispatch'];
        $resolvedInitialTab = in_array($initialTab, $allowedTabs, true)
            ? $initialTab
            : ($pendingStaffingRequests->isNotEmpty() || $activeDispatches->isNotEmpty() ? 'dispatch' : 'sections');

        return [
            'edition' => $edition,
            'editionTimetables' => $editionTimetables,
            'targetDate' => $resolvedDate,
            'targetDateStr' => $targetDateStr,
            'editionSections' => $orderedSections,
            'dayAssignmentsBySectionId' => $dayAssignmentsBySectionId,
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
            'taskGroups' => $taskGroups,
            'taskGroupRows' => $taskGroupRows,
            'taskGroupAssignedUniqueStaffCount' => $tgAssignmentsAll->pluck('staff_id')->unique()->count(),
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
            'mobilityOptions' => StaffMobilityType::options(),
            'phaseOptions' => AssignmentPhase::options(),
            'taskGroupRoleOptions' => TaskGroupStaffRole::options(),
            'colorOptions' => SectionPresenter::COLOR_OPTIONS,
        ];
    }

    /**
     * 班へのメンバー配置（計画配置 / 当日配置・流動可 / 専任固定）
     */
    public function attachSectionStaff(
        FestivalEdition $edition,
        EditionSection $editionSection,
        int $staffId,
        AssignmentPhase $phase = AssignmentPhase::Planned,
        StaffMobilityType $mobility = StaffMobilityType::Flexible,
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

        if ($editionSection->lead_staff_id !== null && (int) $editionSection->lead_staff_id === $staffId) {
            throw new DomainException("「{$staff->name}」はこの班の{$editionSection->leadRoleLabel()}として既に登録されています。");
        }

        $normalizedDate = ($targetDate !== null && trim($targetDate) !== '') ? substr(trim($targetDate), 0, 10) : null;

        // 本部班所属時は常に流動可（flexible）へ強制
        $resolvedMobility = $editionSection->isHeadquarters() ? StaffMobilityType::Flexible : $mobility;

        if ($this->editionSectionRepository->findStaffAssignment((int) $editionSection->id, $staffId, $normalizedDate) !== null) {
            $scopeLabel = $normalizedDate !== null ? $normalizedDate : '全日程共通';
            throw new DomainException("「{$staff->name}」は既に「{$editionSection->name}」（{$scopeLabel}）に配置されています。");
        }

        return $this->editionSectionRepository->createStaffAssignment([
            'edition_section_id' => $editionSection->id,
            'staff_id' => $staffId,
            'assignment_phase' => $phase->value,
            'mobility_type' => $resolvedMobility->value,
            'target_date' => $normalizedDate,
            'notes' => ($notes !== null && trim($notes) !== '') ? trim($notes) : null,
        ]);
    }

    /**
     * 班所属メンバーの流動区分・メモを更新
     */
    public function updateSectionStaff(
        EditionSectionStaff $assignment,
        StaffMobilityType $mobility,
        ?string $notes = null,
    ): EditionSectionStaff {
        $assignment->loadMissing(['editionSection.section', 'staff']);
        $editionSection = $assignment->editionSection;

        if ($editionSection !== null && $editionSection->isHeadquarters() && $mobility === StaffMobilityType::Fixed) {
            throw new DomainException('本部所属メンバーは流動プールのため「専任固定」には変更できません。');
        }

        if ($editionSection !== null
            && $mobility === StaffMobilityType::Fixed
            && $this->dispatchRepository->hasActiveForStaffInEdition((int) $editionSection->festival_edition_id, (int) $assignment->staff_id, (int) $editionSection->section_id)) {
            throw new DomainException('現在他班へ一時応援派遣中のメンバーです。先に帰任させてから流動区分を変更してください。');
        }

        $payload = ['mobility_type' => $mobility->value];
        if ($notes !== null) {
            $payload['notes'] = trim($notes) !== '' ? trim($notes) : null;
        }

        $this->editionSectionRepository->updateStaffAssignment($assignment, $payload);

        return $assignment->fresh(['editionSection.section', 'staff']) ?? $assignment;
    }

    /**
     * 班からのメンバー配置解除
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
        ?int $targetTaskGroupId = null,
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
            $targetTaskGroupId,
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
                    if ($sourceEditionSection->lead_staff_id !== null && (int) $sourceEditionSection->lead_staff_id === $staffId) {
                        throw new DomainException("「{$staff->name}」は派遣元班（{$sourceEditionSection->name}）の{$sourceEditionSection->leadRoleLabel()}のため一時応援派遣できません。");
                    }
                    throw new DomainException("スタッフ「{$staff->name}」は派遣元班（{$sourceEditionSection->name}）の対象日メンバーではありません。");
                }

                if (! $sourceEditionSection->isHeadquarters() && $membership->isFixed()) {
                    throw new DomainException("スタッフ「{$staff->name}」は専任固定のため他班へ応援派遣できません。");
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
                    'target_task_group_id' => $targetTaskGroupId,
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

        return $dispatch->fresh(['staff', 'sourceSection', 'targetSection', 'targetTaskGroup']) ?? $dispatch;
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
