<?php

namespace App\Services;

use App\Enums\LaneDispatchStatus;
use App\Enums\LaneRequestStatus;
use App\Models\EditionLane;
use App\Models\FestivalEdition;
use App\Models\LaneDispatch;
use App\Models\LaneRequest;
use App\Models\Staff;
use App\Models\Timetable;
use App\Presenters\LanePresenter;
use App\Repositories\Contracts\EditionLaneRepositoryInterface;
use App\Repositories\Contracts\LaneDispatchRepositoryInterface;
use App\Repositories\Contracts\LaneRequestRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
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
    ) {}

    /**
     * 班別固定配置（開催回次単位）・本部一時応援派遣（実施日単位）ワークスペース画面用データを構築
     *
     * @return array<string, mixed>
     */
    public function getAssignmentWorkspaceViewData(
        FestivalEdition $edition,
        Carbon|string|null $targetDate = null,
        ?string $initialTab = null,
    ): array {
        $edition->loadMissing('timetables');
        $editionTimetables = $edition->timetables;

        $resolvedDate = $this->resolveTargetDate($editionTimetables, $targetDate);
        $targetDateStr = $resolvedDate->toDateString();

        $orderedLanes = EditionLaneService::orderIntoTree(
            $this->editionLaneRepository->getForEdition($edition)
        );
        $activeStaff = $this->staffRepository->getActiveOrderedByAffiliation();
        $activeDispatches = $this->dispatchRepository->getActiveForDate($targetDateStr);
        $activeDispatchedStaffIds = $activeDispatches->pluck('staff_id')->map(fn ($id): int => (int) $id)->unique()->all();
        $activeDispatchByStaffId = $activeDispatches->keyBy('staff_id');
        $dispatchLogs = $this->dispatchRepository->getForDate($targetDateStr);
        $pendingStaffingRequests = $this->laneRequestRepository->getPendingStaffingForDate($targetDateStr);

        // 班長・固定メンバーとして当開催回次に配置済みのユニークスタッフID
        $assignedStaffIdSet = [];
        foreach ($orderedLanes as $el) {
            if ($el->lead_staff_id !== null) {
                $assignedStaffIdSet[(int) $el->lead_staff_id] = true;
            }
            foreach ($el->fixedStaff as $fs) {
                $assignedStaffIdSet[(int) $fs->id] = true;
            }
        }

        $unassignedStaff = $activeStaff
            ->reject(fn (Staff $staff): bool => isset($assignedStaffIdSet[(int) $staff->id]))
            ->values();

        $headquartersLanes = $orderedLanes->filter(fn (EditionLane $el): bool => $el->isHeadquarters())->values();
        $headquartersPool = $headquartersLanes->map(function (EditionLane $hqLane) use ($activeDispatchByStaffId): array {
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
            'edition' => $edition,
            'editionTimetables' => $editionTimetables,
            'targetDate' => $resolvedDate,
            'targetDateStr' => $targetDateStr,
            'editionLanes' => $orderedLanes,
            'activeStaff' => $activeStaff,
            'unassignedStaff' => $unassignedStaff,
            'affiliations' => $activeStaff->pluck('affiliation')->filter()->unique()->values()->all(),
            'activeDispatches' => $activeDispatches,
            'activeDispatchedStaffIds' => $activeDispatchedStaffIds,
            'dispatchLogs' => $dispatchLogs,
            'headquartersLanes' => $headquartersLanes,
            'headquartersPool' => $headquartersPool,
            'targetDispatchLanes' => $orderedLanes->reject(fn (EditionLane $el): bool => $el->isHeadquarters())->values(),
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
     * 班への固定メンバー追加（開催回次共通）
     */
    public function attachFixedStaff(FestivalEdition $edition, EditionLane $editionLane, int $staffId): void
    {
        if ((int) $editionLane->festival_edition_id !== (int) $edition->id) {
            throw new DomainException('指定された担当班はこの開催回次に属していません。');
        }

        $staff = $this->staffRepository->findOrFail($staffId);
        if (! $staff->is_active) {
            throw new DomainException("スタッフ「{$staff->name}」は現在無効化されているため配置できません。");
        }

        $this->editionLaneRepository->syncFixedStaffWithoutDetaching($editionLane, [$staffId]);
    }

    /**
     * 班からの固定メンバー解除（開催回次共通）
     */
    public function detachFixedStaff(FestivalEdition $edition, EditionLane $editionLane, int $staffId): void
    {
        if ((int) $editionLane->festival_edition_id !== (int) $edition->id) {
            throw new DomainException('指定された担当班はこの開催回次に属していません。');
        }

        if ($editionLane->lead_staff_id !== null && (int) $editionLane->lead_staff_id === $staffId) {
            throw new DomainException('班長・主担当は固定メンバーから直接解除できません。先に担当班体制で班長・主担当を変更してください。');
        }

        if ($this->dispatchRepository->hasActiveForStaffInEdition((int) $edition->id, $staffId, (int) $editionLane->lane_id)) {
            throw new DomainException('現在他班へ一時応援派遣中のメンバーです。先に本部へ帰任させてから解除してください。');
        }

        $this->editionLaneRepository->detachFixedStaff($editionLane, $staffId);
    }

    /**
     * 本部固定メンバーを他班へ一時応援派遣する（実施日ベース）
     *
     * @param  array<int, int|string>  $staffIds
     * @return Collection<int, LaneDispatch>
     */
    public function dispatchFromHeadquarters(
        FestivalEdition $edition,
        Carbon|string $targetDate,
        int $sourceLaneId,
        int $targetLaneId,
        array $staffIds,
        ?int $laneRequestId = null,
        ?string $notes = null,
        ?int $userId = null,
    ): Collection {
        $cleanStaffIds = array_values(array_unique(array_map('intval', array_filter($staffIds))));
        if ($cleanStaffIds === []) {
            throw new DomainException('応援派遣する本部メンバーを1名以上選択してください。');
        }

        $dateStr = $targetDate instanceof Carbon ? $targetDate->toDateString() : substr($targetDate, 0, 10);

        return DB::transaction(function () use (
            $edition,
            $dateStr,
            $sourceLaneId,
            $targetLaneId,
            $cleanStaffIds,
            $laneRequestId,
            $notes,
            $userId,
        ): Collection {
            $sourceEditionLane = $this->editionLaneRepository->findForEditionByLaneId($edition, $sourceLaneId);
            if (! $sourceEditionLane) {
                throw new DomainException('指定された派遣元班はこの開催回次の体制に含まれていません。');
            }

            if (! $sourceEditionLane->isHeadquarters()) {
                throw new DomainException('一時応援派遣の派遣元は「本部」属性の担当班のみ指定できます。');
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

            $hqMemberIdSet = [];
            if ($sourceEditionLane->lead_staff_id !== null) {
                $hqMemberIdSet[(int) $sourceEditionLane->lead_staff_id] = true;
            }
            foreach ($sourceEditionLane->fixedStaff as $fs) {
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
                    throw new DomainException("スタッフ「{$staff->name}」は派遣元班（{$sourceEditionLane->name}）の固定メンバーではありません。");
                }

                $existingActive = $this->dispatchRepository->findActiveForStaffOnDate($dateStr, $staffId);
                if ($existingActive !== null) {
                    throw new DomainException("スタッフ「{$staff->name}」はすでに別班へ応援派遣中です。先に本部へ帰任させてください。");
                }

                $dispatch = $this->dispatchRepository->create([
                    'festival_edition_id' => $edition->id,
                    'target_date' => $dateStr,
                    'source_lane_id' => $sourceLaneId,
                    'target_lane_id' => $targetLaneId,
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
     * 一時応援派遣中のスタッフを本部へ帰任させる
     */
    public function returnToHeadquarters(LaneDispatch $dispatch): LaneDispatch
    {
        if (! $dispatch->isDispatched()) {
            throw new DomainException('この応援派遣はすでに本部へ帰任済みです。');
        }

        $this->dispatchRepository->markReturned($dispatch, now());

        return $dispatch->fresh(['staff', 'sourceLane', 'targetLane']) ?? $dispatch;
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
