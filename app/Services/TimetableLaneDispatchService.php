<?php

namespace App\Services;

use App\Enums\LaneDispatchStatus;
use App\Enums\LaneRequestStatus;
use App\Models\LaneRequest;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableLaneDispatch;
use App\Presenters\LanePresenter;
use App\Repositories\Contracts\LaneRequestRepositoryInterface;
use App\Repositories\Contracts\StaffCheckInRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TimetableLaneDispatchRepositoryInterface;
use App\Repositories\Contracts\TimetableLaneRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TimetableLaneDispatchService
{
    public function __construct(
        protected TimetableRepositoryInterface $timetableRepository,
        protected TimetableLaneRepositoryInterface $timetableLaneRepository,
        protected TimetableLaneDispatchRepositoryInterface $dispatchRepository,
        protected LaneRequestRepositoryInterface $laneRequestRepository,
        protected StaffRepositoryInterface $staffRepository,
        protected StaffCheckInRepositoryInterface $staffCheckInRepository,
    ) {}

    /**
     * 班別固定配置・本部一時応援派遣ワークスペース画面用データを構築
     *
     * @return array<string, mixed>
     */
    public function getAssignmentWorkspaceViewData(Timetable $timetable, ?string $initialTab = null): array
    {
        $this->timetableRepository->loadForAssignmentWorkspace($timetable);

        $orderedLanes = TimetableLaneService::orderIntoTree($timetable->timetableLanes);
        $activeStaff = $this->staffRepository->getActiveOrderedByAffiliation();
        $checkedInStaffIds = $this->staffCheckInRepository->getStaffIdsCheckedInForTimetable($timetable->id);
        $activeDispatches = $this->dispatchRepository->getActiveForTimetable($timetable->id);
        $activeDispatchedStaffIds = $activeDispatches->pluck('staff_id')->map(fn ($id): int => (int) $id)->unique()->all();
        $activeDispatchByStaffId = $activeDispatches->keyBy('staff_id');
        $dispatchLogs = $this->dispatchRepository->getForTimetable($timetable->id);
        $pendingStaffingRequests = $this->laneRequestRepository->getPendingStaffingForTimetable($timetable->id);

        // 班長・固定メンバーとして当運行日に配置済みのユニークスタッフID
        $assignedStaffIdSet = [];
        foreach ($orderedLanes as $tl) {
            if ($tl->lead_staff_id !== null) {
                $assignedStaffIdSet[(int) $tl->lead_staff_id] = true;
            }
            foreach ($tl->fixedStaff as $fs) {
                $assignedStaffIdSet[(int) $fs->id] = true;
            }
        }

        $unassignedStaff = $activeStaff
            ->reject(fn (Staff $staff): bool => isset($assignedStaffIdSet[(int) $staff->id]))
            ->values();

        $headquartersLanes = $orderedLanes->filter(fn (TimetableLane $tl): bool => $tl->isHeadquarters())->values();
        $headquartersPool = $headquartersLanes->map(function (TimetableLane $hqLane) use ($checkedInStaffIds, $activeDispatchByStaffId): array {
            $members = new Collection;
            if ($hqLane->leadStaff !== null) {
                $members->push($hqLane->leadStaff);
            }
            foreach ($hqLane->fixedStaff as $member) {
                if (! $members->contains('id', $member->id)) {
                    $members->push($member);
                }
            }

            $standby = $members
                ->reject(fn (Staff $staff): bool => $activeDispatchByStaffId->has($staff->id))
                ->sortByDesc(fn (Staff $staff): int => in_array((int) $staff->id, $checkedInStaffIds, true) ? 1 : 0)
                ->values();

            $dispatched = $members
                ->filter(fn (Staff $staff): bool => $activeDispatchByStaffId->has($staff->id))
                ->map(fn (Staff $staff): array => [
                    'staff' => $staff,
                    'dispatch' => $activeDispatchByStaffId->get($staff->id),
                ])
                ->values();

            return [
                'lane' => $hqLane,
                'standby' => $standby,
                'dispatched' => $dispatched,
            ];
        })->values();

        $resolvedInitialTab = in_array($initialTab, ['fixed', 'dispatch'], true)
            ? $initialTab
            : ($pendingStaffingRequests->isNotEmpty() || $activeDispatches->isNotEmpty() ? 'dispatch' : 'fixed');

        return [
            'timetable' => $timetable,
            'timetableLanes' => $orderedLanes,
            'activeStaff' => $activeStaff,
            'unassignedStaff' => $unassignedStaff,
            'affiliations' => $activeStaff->pluck('affiliation')->filter()->unique()->values()->all(),
            'checkedInStaffIds' => $checkedInStaffIds,
            'activeDispatches' => $activeDispatches,
            'activeDispatchedStaffIds' => $activeDispatchedStaffIds,
            'dispatchLogs' => $dispatchLogs,
            'headquartersLanes' => $headquartersLanes,
            'headquartersPool' => $headquartersPool,
            'targetDispatchLanes' => $orderedLanes->reject(fn (TimetableLane $tl): bool => $tl->isHeadquarters())->values(),
            'pendingStaffingRequests' => $pendingStaffingRequests,
            'totalAssignedUniqueStaffCount' => count($assignedStaffIdSet),
            'unassignedStaffCount' => $unassignedStaff->count(),
            'hqStandbyCount' => $headquartersPool->sum(fn (array $pool): int => $pool['standby']->count()),
            'activeDispatchCount' => $activeDispatches->count(),
            'pendingStaffingRequestsCount' => $pendingStaffingRequests->count(),
            'initialTab' => $resolvedInitialTab,
            'colorOptions' => LanePresenter::COLOR_OPTIONS,
        ];
    }

    /**
     * 班への固定メンバー追加
     */
    public function attachFixedStaff(Timetable $timetable, TimetableLane $timetableLane, int $staffId): void
    {
        if ((int) $timetableLane->timetable_id !== (int) $timetable->id) {
            throw new DomainException('指定された担当班はこの運行日に属していません。');
        }

        $staff = $this->staffRepository->findOrFail($staffId);
        if (! $staff->is_active) {
            throw new DomainException("スタッフ「{$staff->name}」は現在無効化されているため配置できません。");
        }

        $this->timetableLaneRepository->syncFixedStaffWithoutDetaching($timetableLane, [$staffId]);
    }

    /**
     * 班からの固定メンバー解除
     */
    public function detachFixedStaff(Timetable $timetable, TimetableLane $timetableLane, int $staffId): void
    {
        if ((int) $timetableLane->timetable_id !== (int) $timetable->id) {
            throw new DomainException('指定された担当班はこの運行日に属していません。');
        }

        if ($timetableLane->lead_staff_id !== null && (int) $timetableLane->lead_staff_id === $staffId) {
            throw new DomainException('班長・主担当は固定メンバーから直接解除できません。先に担当班編成で班長・主担当を変更してください。');
        }

        $activeDispatch = $this->dispatchRepository->findActiveForStaff($timetable->id, $staffId);
        if ($activeDispatch !== null && (int) $activeDispatch->source_timetable_lane_id === (int) $timetableLane->id) {
            throw new DomainException('現在他班へ一時応援派遣中のメンバーです。先に本部へ帰任させてから解除してください。');
        }

        $this->timetableLaneRepository->detachFixedStaff($timetableLane, $staffId);
    }

    /**
     * 本部固定メンバーを他班へ一時応援派遣する
     *
     * @param  array<int, int|string>  $staffIds
     * @return Collection<int, TimetableLaneDispatch>
     */
    public function dispatchFromHeadquarters(
        Timetable $timetable,
        int $sourceTimetableLaneId,
        int $targetTimetableLaneId,
        array $staffIds,
        ?int $laneRequestId = null,
        ?string $notes = null,
        ?int $userId = null,
    ): Collection {
        $cleanStaffIds = array_values(array_unique(array_map('intval', array_filter($staffIds))));
        if ($cleanStaffIds === []) {
            throw new DomainException('応援派遣する本部メンバーを1名以上選択してください。');
        }

        return DB::transaction(function () use (
            $timetable,
            $sourceTimetableLaneId,
            $targetTimetableLaneId,
            $cleanStaffIds,
            $laneRequestId,
            $notes,
            $userId,
        ): Collection {
            $sourceLane = $this->timetableLaneRepository->findForTimetableById($timetable, $sourceTimetableLaneId);
            if (! $sourceLane) {
                throw new DomainException('指定された派遣元班はこの運行日に編成されていません。');
            }
            $sourceLane->loadMissing(['lane', 'fixedStaff']);

            if (! $sourceLane->isHeadquarters()) {
                throw new DomainException('一時応援派遣の派遣元は「本部」属性の担当班のみ指定できます。');
            }

            $targetLane = $this->timetableLaneRepository->findForTimetableById($timetable, $targetTimetableLaneId);
            if (! $targetLane) {
                throw new DomainException('指定された応援先班はこの運行日に編成されていません。');
            }
            $targetLane->loadMissing('lane');

            if ($sourceLane->id === $targetLane->id) {
                throw new DomainException('派遣元と応援先に同じ班を指定することはできません。');
            }

            if ($laneRequestId !== null) {
                $laneRequest = LaneRequest::find($laneRequestId);
                if (! $laneRequest
                    || (int) $laneRequest->timetable_id !== (int) $timetable->id
                    || (int) $laneRequest->timetable_lane_id !== (int) $targetLane->id) {
                    throw new DomainException('指定された応援要請が応援先班と一致しません。');
                }
            }

            $hqMemberIdSet = [];
            if ($sourceLane->lead_staff_id !== null) {
                $hqMemberIdSet[(int) $sourceLane->lead_staff_id] = true;
            }
            foreach ($sourceLane->fixedStaff as $fs) {
                $hqMemberIdSet[(int) $fs->id] = true;
            }

            $staffMap = $this->staffRepository->findByIds($cleanStaffIds)->keyBy('id');
            $now = now();
            $created = new Collection;

            foreach ($cleanStaffIds as $staffId) {
                /** @var Staff|null $staff */
                $staff = $staffMap->get($staffId);
                if (! $staff || ! $staff->is_active) {
                    throw new DomainException('無効または存在しないスタッフは応援派遣できません。');
                }

                if (! isset($hqMemberIdSet[$staffId])) {
                    throw new DomainException("スタッフ「{$staff->name}」は派遣元班（{$sourceLane->name}）の固定メンバーではありません。");
                }

                $existingActive = $this->dispatchRepository->findActiveForStaff($timetable->id, $staffId);
                if ($existingActive !== null) {
                    throw new DomainException("スタッフ「{$staff->name}」はすでに別班へ応援派遣中です。先に本部へ帰任させてください。");
                }

                $dispatch = $this->dispatchRepository->create([
                    'timetable_id' => $timetable->id,
                    'source_timetable_lane_id' => $sourceLane->id,
                    'target_timetable_lane_id' => $targetLane->id,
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

            if ($laneRequestId !== null && isset($laneRequest) && $laneRequest->status === LaneRequestStatus::Pending->value) {
                $this->laneRequestRepository->update($laneRequest, [
                    'status' => LaneRequestStatus::Approved->value,
                ]);
            }

            return $created;
        });
    }

    /**
     * 一時応援派遣中のスタッフを本部へ帰任させる
     */
    public function returnToHeadquarters(Timetable $timetable, TimetableLaneDispatch $dispatch): TimetableLaneDispatch
    {
        if ((int) $dispatch->timetable_id !== (int) $timetable->id) {
            throw new DomainException('指定された応援派遣はこの運行日に属していません。');
        }

        if (! $dispatch->isDispatched()) {
            throw new DomainException('この応援派遣はすでに本部へ帰任済みです。');
        }

        $this->dispatchRepository->markReturned($dispatch, now());

        return $dispatch->fresh(['staff', 'sourceTimetableLane.lane', 'targetTimetableLane.lane']) ?? $dispatch;
    }
}
