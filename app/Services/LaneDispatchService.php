<?php

namespace App\Services;

use App\Enums\AssignmentPhase;
use App\Enums\LaneDispatchStatus;
use App\Enums\LaneRequestStatus;
use App\Enums\StaffMobilityType;
use App\Enums\TaskGroupStaffRole;
use App\Models\EditionLane;
use App\Models\EditionLaneStaff;
use App\Models\FestivalEdition;
use App\Models\LaneDispatch;
use App\Models\LaneRequest;
use App\Models\Staff;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Presenters\LanePresenter;
use App\Repositories\Contracts\EditionLaneRepositoryInterface;
use App\Repositories\Contracts\EditionTaskGroupStaffRepositoryInterface;
use App\Repositories\Contracts\LaneDispatchRepositoryInterface;
use App\Repositories\Contracts\LaneRequestRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class LaneDispatchService
{
    public function __construct(
        protected EditionLaneRepositoryInterface $editionLaneRepository,
        protected LaneDispatchRepositoryInterface $dispatchRepository,
        protected LaneRequestRepositoryInterface $laneRequestRepository,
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

        $orderedLanes = EditionLaneService::orderIntoTree(
            $this->editionLaneRepository->getForEdition($edition)
        );
        $activeStaff = $this->staffRepository->getActiveOrderedByAffiliation();
        $activeDispatches = $this->dispatchRepository->getActiveForDate($targetDateStr);
        $activeDispatchedStaffIds = $activeDispatches->pluck('staff_id')->map(static fn ($id): int => (int) $id)->unique()->all();
        $activeDispatchByStaffId = $activeDispatches->keyBy('staff_id');
        $dispatchLogs = $this->dispatchRepository->getForDate($targetDateStr);
        $pendingStaffingRequests = $this->laneRequestRepository->getPendingStaffingForDate($targetDateStr);

        // 班長・対象日有効メンバーとして配置済みのユニークスタッフID
        $assignedStaffIdSet = [];
        $dayAssignmentsByLaneId = [];
        foreach ($orderedLanes as $el) {
            if ($el->lead_staff_id !== null) {
                $assignedStaffIdSet[(int) $el->lead_staff_id] = true;
            }
            $dayMembers = $el->staffAssignmentsForDate($targetDateStr);
            $dayAssignmentsByLaneId[(int) $el->id] = $dayMembers;
            foreach ($dayMembers as $assignment) {
                $assignedStaffIdSet[(int) $assignment->staff_id] = true;
            }
        }

        $unassignedStaff = $activeStaff
            ->reject(static fn (Staff $staff): bool => isset($assignedStaffIdSet[(int) $staff->id]))
            ->values();

        // タスクグループ一覧（班未割当含む・年次担当者・当日タスク時間帯サマリー付き）
        $taskGroups = TaskGroup::query()
            ->with(['lane'])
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
            editionLanes: $orderedLanes,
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

        // 応援候補を派遣元班（source_lane_id）単位にグルーピング
        $candidatesBySourceLane = [];
        foreach ($availabilityReport['dispatchCandidates'] as $candidate) {
            $candidatesBySourceLane[$candidate->sourceLaneId]['lane_id'] = $candidate->sourceLaneId;
            $candidatesBySourceLane[$candidate->sourceLaneId]['lane_name'] = $candidate->sourceLaneName;
            $candidatesBySourceLane[$candidate->sourceLaneId]['lane_icon'] = $candidate->sourceLaneIcon;
            $candidatesBySourceLane[$candidate->sourceLaneId]['is_headquarters'] = $candidate->isHeadquarters;
            $candidatesBySourceLane[$candidate->sourceLaneId]['candidates'][] = $candidate;
        }
        $candidateLaneGroups = array_values($candidatesBySourceLane);

        $headquartersLanes = $orderedLanes->filter(static fn (EditionLane $el): bool => $el->isHeadquarters())->values();
        $defaultHqLane = $headquartersLanes->first();

        $allowedTabs = ['task_groups', 'lanes', 'availability', 'dispatch'];
        $resolvedInitialTab = in_array($initialTab, $allowedTabs, true)
            ? $initialTab
            : ($pendingStaffingRequests->isNotEmpty() || $activeDispatches->isNotEmpty() ? 'dispatch' : 'lanes');

        return [
            'edition' => $edition,
            'editionTimetables' => $editionTimetables,
            'targetDate' => $resolvedDate,
            'targetDateStr' => $targetDateStr,
            'editionLanes' => $orderedLanes,
            'dayAssignmentsByLaneId' => $dayAssignmentsByLaneId,
            'defaultHqLane' => $defaultHqLane,
            'activeStaff' => $activeStaff,
            'unassignedStaff' => $unassignedStaff,
            'affiliations' => $activeStaff->pluck('affiliation')->filter()->unique()->values()->all(),
            'activeDispatches' => $activeDispatches,
            'activeDispatchedStaffIds' => $activeDispatchedStaffIds,
            'activeDispatchByStaffId' => $activeDispatchByStaffId,
            'dispatchLogs' => $dispatchLogs,
            'headquartersLanes' => $headquartersLanes,
            'targetDispatchLanes' => $orderedLanes->values(),
            'pendingStaffingRequests' => $pendingStaffingRequests,
            'taskGroups' => $taskGroups,
            'taskGroupRows' => $taskGroupRows,
            'taskGroupAssignedUniqueStaffCount' => $tgAssignmentsAll->pluck('staff_id')->unique()->count(),
            'totalAssignedUniqueStaffCount' => count($assignedStaffIdSet),
            'unassignedStaffCount' => $unassignedStaff->count(),
            'hqStandbyCount' => count($availabilityReport['hqStandbyCandidates']),
            'availableOtherLaneCount' => count($availabilityReport['availableOtherLaneCandidates']),
            'activeDispatchCount' => $activeDispatches->count(),
            'pendingStaffingRequestsCount' => $pendingStaffingRequests->count(),
            'availabilityReport' => $availabilityReport,
            'candidateLaneGroups' => $candidateLaneGroups,
            'filterFrom' => $filterFrom,
            'filterTo' => $filterTo,
            'initialTab' => $resolvedInitialTab,
            'mobilityOptions' => StaffMobilityType::options(),
            'phaseOptions' => AssignmentPhase::options(),
            'taskGroupRoleOptions' => TaskGroupStaffRole::options(),
            'colorOptions' => LanePresenter::COLOR_OPTIONS,
        ];
    }

    /**
     * 班へのメンバー配置（計画配置 / 当日配置・流動可 / 専任固定）
     */
    public function attachLaneStaff(
        FestivalEdition $edition,
        EditionLane $editionLane,
        int $staffId,
        AssignmentPhase $phase = AssignmentPhase::Planned,
        StaffMobilityType $mobility = StaffMobilityType::Flexible,
        ?string $targetDate = null,
        ?string $notes = null,
    ): EditionLaneStaff {
        if ((int) $editionLane->festival_edition_id !== (int) $edition->id) {
            throw new DomainException('指定された担当班はこの開催回次に属していません。');
        }

        $staff = $this->staffRepository->findOrFail($staffId);
        if (! $staff->is_active) {
            throw new DomainException("スタッフ「{$staff->name}」は現在無効化されているため配置できません。");
        }

        if ($editionLane->lead_staff_id !== null && (int) $editionLane->lead_staff_id === $staffId) {
            throw new DomainException("「{$staff->name}」はこの班の{$editionLane->leadRoleLabel()}として既に登録されています。");
        }

        $normalizedDate = ($targetDate !== null && trim($targetDate) !== '') ? substr(trim($targetDate), 0, 10) : null;

        // 本部班所属時は常に流動可（flexible）へ強制
        $resolvedMobility = $editionLane->isHeadquarters() ? StaffMobilityType::Flexible : $mobility;

        if ($this->editionLaneRepository->findStaffAssignment((int) $editionLane->id, $staffId, $normalizedDate) !== null) {
            $scopeLabel = $normalizedDate !== null ? $normalizedDate : '全日程共通';
            throw new DomainException("「{$staff->name}」は既に「{$editionLane->name}」（{$scopeLabel}）に配置されています。");
        }

        return $this->editionLaneRepository->createStaffAssignment([
            'edition_lane_id' => $editionLane->id,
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
    public function updateLaneStaff(
        EditionLaneStaff $assignment,
        StaffMobilityType $mobility,
        ?string $notes = null,
    ): EditionLaneStaff {
        $assignment->loadMissing(['editionLane.lane', 'staff']);
        $editionLane = $assignment->editionLane;

        if ($editionLane !== null && $editionLane->isHeadquarters() && $mobility === StaffMobilityType::Fixed) {
            throw new DomainException('本部所属メンバーは流動プールのため「専任固定」には変更できません。');
        }

        if ($editionLane !== null
            && $mobility === StaffMobilityType::Fixed
            && $this->dispatchRepository->hasActiveForStaffInEdition((int) $editionLane->festival_edition_id, (int) $assignment->staff_id, (int) $editionLane->lane_id)) {
            throw new DomainException('現在他班へ一時応援派遣中のメンバーです。先に帰任させてから流動区分を変更してください。');
        }

        $payload = ['mobility_type' => $mobility->value];
        if ($notes !== null) {
            $payload['notes'] = trim($notes) !== '' ? trim($notes) : null;
        }

        $this->editionLaneRepository->updateStaffAssignment($assignment, $payload);

        return $assignment->fresh(['editionLane.lane', 'staff']) ?? $assignment;
    }

    /**
     * 班からのメンバー配置解除
     */
    public function detachLaneStaff(EditionLaneStaff $assignment): void
    {
        $assignment->loadMissing(['editionLane', 'staff']);
        $editionLane = $assignment->editionLane;

        if ($editionLane !== null
            && $this->dispatchRepository->hasActiveForStaffInEdition((int) $editionLane->festival_edition_id, (int) $assignment->staff_id, (int) $editionLane->lane_id)) {
            throw new DomainException('現在他班へ一時応援派遣中のメンバーです。先に帰任させてから解除してください。');
        }

        $this->editionLaneRepository->deleteStaffAssignment($assignment);
    }

    /**
     * 本部または空き時間のある他班（流動可メンバー）から他班へ一時応援派遣する
     *
     * @param  array<int, int|string>  $staffIds
     * @return Collection<int, LaneDispatch>
     */
    public function dispatchStaff(
        FestivalEdition $edition,
        Carbon|string $targetDate,
        int $sourceLaneId,
        int $targetLaneId,
        array $staffIds,
        ?int $targetTaskGroupId = null,
        ?int $laneRequestId = null,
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
            $sourceLaneId,
            $targetLaneId,
            $cleanStaffIds,
            $targetTaskGroupId,
            $laneRequestId,
            $notes,
            $userId,
        ): Collection {
            $sourceEditionLane = $this->editionLaneRepository->findForEditionByLaneId($edition, $sourceLaneId);
            if (! $sourceEditionLane) {
                throw new DomainException('指定された派遣元班はこの開催回次の体制に含まれていません。');
            }

            $targetEditionLane = $this->editionLaneRepository->findForEditionByLaneId($edition, $targetLaneId);
            if (! $targetEditionLane) {
                throw new DomainException('指定された応援先班はこの開催回次の体制に含まれていません。');
            }

            if ($sourceLaneId === $targetLaneId) {
                throw new DomainException('派遣元と応援先に同じ班を指定することはできません。');
            }

            $laneRequest = null;
            if ($laneRequestId !== null) {
                $laneRequest = LaneRequest::find($laneRequestId);
                if (! $laneRequest
                    || $laneRequest->target_date?->toDateString() !== $dateStr
                    || (int) $laneRequest->lane_id !== $targetLaneId) {
                    throw new DomainException('指定された応援要請が対象日・応援先班と一致しません。');
                }
            }

            $sourceAssignmentsByStaffId = $sourceEditionLane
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

                /** @var EditionLaneStaff|null $membership */
                $membership = $sourceAssignmentsByStaffId->get($staffId);
                if ($membership === null) {
                    if ($sourceEditionLane->lead_staff_id !== null && (int) $sourceEditionLane->lead_staff_id === $staffId) {
                        throw new DomainException("「{$staff->name}」は派遣元班（{$sourceEditionLane->name}）の{$sourceEditionLane->leadRoleLabel()}のため一時応援派遣できません。");
                    }
                    throw new DomainException("スタッフ「{$staff->name}」は派遣元班（{$sourceEditionLane->name}）の対象日メンバーではありません。");
                }

                if (! $sourceEditionLane->isHeadquarters() && $membership->isFixed()) {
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
                    'source_lane_id' => $sourceLaneId,
                    'target_lane_id' => $targetLaneId,
                    'target_task_group_id' => $targetTaskGroupId,
                    'staff_id' => $staffId,
                    'lane_request_id' => $laneRequestId,
                    'status' => LaneDispatchStatus::Dispatched->value,
                    'dispatched_at' => $now,
                    'returned_at' => null,
                    'dispatched_by_user_id' => $userId,
                    'notes' => $notes,
                ]);
                $created->push($dispatch);
            }

            if ($laneRequest !== null && $laneRequest->status === LaneRequestStatus::Pending->value) {
                $this->laneRequestRepository->update($laneRequest, [
                    'status' => LaneRequestStatus::Approved->value,
                ]);
            }

            return $created;
        });
    }

    /**
     * 一時応援派遣中のスタッフを派遣元班へ帰任させる
     */
    public function returnToSourceLane(LaneDispatch $dispatch): LaneDispatch
    {
        if (! $dispatch->isDispatched()) {
            throw new DomainException('この応援派遣はすでに帰任済みです。');
        }

        $this->dispatchRepository->markReturned($dispatch, now());

        return $dispatch->fresh(['staff', 'sourceLane', 'targetLane', 'targetTaskGroup']) ?? $dispatch;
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
