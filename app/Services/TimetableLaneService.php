<?php

namespace App\Services;

use App\Models\Lane;
use App\Models\LaneRequest;
use App\Models\Staff;
use App\Models\Task;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Repositories\Contracts\LaneRepositoryInterface;
use App\Repositories\Contracts\LaneRequestRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Repositories\Contracts\TimetableLaneRepositoryInterface;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TimetableLaneService
{
    public function __construct(
        protected TimetableLaneRepositoryInterface $timetableLaneRepository,
        protected LaneRepositoryInterface $laneRepository,
        protected TaskRepositoryInterface $taskRepository,
        protected StaffRepositoryInterface $staffRepository,
        protected LaneRequestRepositoryInterface $laneRequestRepository,
    ) {}

    /**
     * 指定タイムテーブルに紐づく運行日別担当班編成一覧を2階層ツリー順（親班直下に子班）で取得
     *
     * @return Collection<int, TimetableLane>
     */
    public function getTimetableLanesForTimetable(Timetable $timetable): Collection
    {
        return self::orderIntoTree($this->timetableLaneRepository->getForTimetable($timetable));
    }

    /**
     * 運行日別担当班編成コレクションを親班→直下子班の2階層ツリー順に整列
     *
     * @param  Collection<int, TimetableLane>  $timetableLanes
     * @return Collection<int, TimetableLane>
     */
    public static function orderIntoTree(Collection $timetableLanes): Collection
    {
        if ($timetableLanes->isEmpty()) {
            return new Collection;
        }

        $byId = $timetableLanes->keyBy('id');
        $childrenByParentId = [];
        $topLevel = [];

        foreach ($timetableLanes as $lane) {
            if ($lane->parent_timetable_lane_id !== null && $byId->has($lane->parent_timetable_lane_id)) {
                $childrenByParentId[$lane->parent_timetable_lane_id][] = $lane;
            } else {
                $topLevel[] = $lane;
            }
        }

        $ordered = new Collection;
        foreach ($topLevel as $parent) {
            $ordered->push($parent);
            foreach ($childrenByParentId[$parent->id] ?? [] as $child) {
                $ordered->push($child);
            }
        }

        return $ordered;
    }

    /**
     * 同一運行日内の親班候補（終日担当トップレベル班）を取得
     *
     * @return Collection<int, TimetableLane>
     */
    public function getParentCandidates(Timetable $timetable, ?int $excludeTimetableLaneId = null): Collection
    {
        return $this->timetableLaneRepository->getParentCandidatesForTimetable($timetable, $excludeTimetableLaneId);
    }

    /**
     * 指定タイムテーブルで未追加の有効担当班マスター一覧を取得
     *
     * @return Collection<int, Lane>
     */
    public function getAvailableMasterLanes(Timetable $timetable): Collection
    {
        return $this->laneRepository->getAvailableForTimetable($timetable);
    }

    /**
     * 稼働可能なスタッフを所属・氏名順で取得
     *
     * @return Collection<int, Staff>
     */
    public function getActiveStaffOrderedByAffiliation(): Collection
    {
        return $this->staffRepository->getActiveOrderedByAffiliation();
    }

    /**
     * 詳細取得
     */
    public function findWithDetails(Timetable $timetable, int $timetableLaneId): ?TimetableLane
    {
        return $this->timetableLaneRepository->findWithDetails($timetable, $timetableLaneId);
    }

    /**
     * 単一の担当班を当該運行日の編成へ追加および固定スタッフの同期
     *
     * @param  array<string, mixed>  $data
     */
    public function createTimetableLane(Timetable $timetable, array $data): TimetableLane
    {
        $fixedStaffIds = $data['fixed_staff_ids'] ?? [];
        unset($data['fixed_staff_ids']);

        $parentId = isset($data['parent_timetable_lane_id']) && $data['parent_timetable_lane_id'] !== null
            ? (int) $data['parent_timetable_lane_id']
            : null;
        $data['parent_timetable_lane_id'] = $this->resolveValidatedParentId($timetable, $parentId, null);

        if (! isset($data['display_order']) || $data['display_order'] === null) {
            $data['display_order'] = $this->timetableLaneRepository->getMaxDisplayOrder($timetable) + 10;
        }

        $timetableLane = $this->timetableLaneRepository->create($timetable, $data);

        if ($timetableLane->lead_staff_id && ! in_array((int) $timetableLane->lead_staff_id, array_map('intval', $fixedStaffIds), true)) {
            $fixedStaffIds[] = (int) $timetableLane->lead_staff_id;
        }

        if (! empty($fixedStaffIds)) {
            $cleanFixedIds = array_values(array_unique(array_map('intval', array_filter($fixedStaffIds))));
            $this->timetableLaneRepository->syncFixedStaff($timetableLane, $cleanFixedIds);
        }

        return $timetableLane->fresh(['lane', 'leadStaff', 'fixedStaff', 'parentTimetableLane.lane', 'childTimetableLanes.lane'])
            ?->loadCount(['childTimetableLanes']) ?? $timetableLane;
    }

    /**
     * 担当班マスターから複数の班を当該運行日へ一括追加する
     *
     * @param  array<int, int|string>  $laneIds
     * @return Collection<int, TimetableLane>
     */
    public function bulkCreateFromMasters(Timetable $timetable, array $laneIds, ?int $parentTimetableLaneId = null): Collection
    {
        $cleanLaneIds = array_values(array_unique(array_map('intval', array_filter($laneIds))));
        if ($cleanLaneIds === []) {
            return new Collection;
        }

        $validatedParentId = $this->resolveValidatedParentId($timetable, $parentTimetableLaneId, null);

        return DB::transaction(function () use ($timetable, $cleanLaneIds, $validatedParentId): Collection {
            $existingMasterIds = $timetable->timetableLanes()
                ->pluck('lane_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $targetMasterIds = array_values(array_diff($cleanLaneIds, $existingMasterIds));
            if ($targetMasterIds === []) {
                return new Collection;
            }

            $masters = $this->laneRepository->getActiveOrdered()
                ->whereIn('id', $targetMasterIds)
                ->values();

            $order = $this->timetableLaneRepository->getMaxDisplayOrder($timetable) + 10;
            $created = new Collection;

            foreach ($masters as $master) {
                $timetableLane = $this->timetableLaneRepository->create($timetable, [
                    'lane_id' => $master->id,
                    'parent_timetable_lane_id' => $validatedParentId,
                    'lead_staff_id' => null,
                    'display_order' => $order,
                    'notes' => null,
                ]);
                $order += 10;
                $created->push($timetableLane);
            }

            return $created;
        });
    }

    /**
     * 運行日別担当班編成情報の更新および班長・固定スタッフの同期
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateTimetableLane(TimetableLane $timetableLane, array $validated, bool $hasFixedStaffInput): TimetableLane
    {
        $fixedStaffIds = $validated['fixed_staff_ids'] ?? [];
        unset($validated['fixed_staff_ids']);

        if (array_key_exists('parent_timetable_lane_id', $validated)) {
            $newParentId = $validated['parent_timetable_lane_id'] !== null
                ? (int) $validated['parent_timetable_lane_id']
                : null;
            $timetableLane->loadMissing('timetable');
            $validated['parent_timetable_lane_id'] = $this->resolveValidatedParentId(
                $timetableLane->timetable,
                $newParentId,
                $timetableLane
            );
        }

        $this->timetableLaneRepository->update($timetableLane, $validated);

        if ($timetableLane->lead_staff_id) {
            $this->timetableLaneRepository->syncFixedStaffWithoutDetaching($timetableLane, [(int) $timetableLane->lead_staff_id]);
        }

        if ($hasFixedStaffInput) {
            if ($timetableLane->lead_staff_id && ! in_array((int) $timetableLane->lead_staff_id, array_map('intval', $fixedStaffIds), true)) {
                $fixedStaffIds[] = (int) $timetableLane->lead_staff_id;
            }
            $cleanIds = array_values(array_unique(array_map('intval', array_filter($fixedStaffIds))));
            $this->timetableLaneRepository->syncFixedStaff($timetableLane, $cleanIds);
        }

        return $timetableLane->fresh(['lane', 'leadStaff', 'fixedStaff', 'parentTimetableLane.lane', 'childTimetableLanes.lane'])
            ?->loadCount(['childTimetableLanes']) ?? $timetableLane;
    }

    /**
     * 親班IDの整合性ルール（同一運行日・終日担当トップレベル・自己参照禁止・3階層禁止）を検証
     */
    protected function resolveValidatedParentId(
        Timetable $timetable,
        ?int $parentTimetableLaneId,
        ?TimetableLane $targetLane
    ): ?int {
        if ($parentTimetableLaneId === null || $parentTimetableLaneId <= 0) {
            return null;
        }

        if ($targetLane !== null) {
            if ($parentTimetableLaneId === $targetLane->id) {
                throw new DomainException('自分自身を親班として指定することはできません。');
            }

            if ($this->timetableLaneRepository->countChildren($targetLane) > 0) {
                throw new DomainException("担当班「{$targetLane->name}」には配下の子班が存在するため、他の親班配下へ変更できません。");
            }
        }

        $parent = $this->timetableLaneRepository->findForTimetableById($timetable, $parentTimetableLaneId);
        if (! $parent) {
            throw new DomainException('指定された親班はこの運行日に編成されていません。');
        }

        if ($parent->parent_timetable_lane_id !== null) {
            throw new DomainException('子班を親班として指定することはできません（最大2階層まで）。');
        }

        if (! $parent->isFullDay()) {
            throw new DomainException('個別時間帯担当の班を親班として指定することはできません。');
        }

        return $parent->id;
    }

    /**
     * 当該運行日に各担当班IDへ紐づくタスクマップを取得（詳細モーダル参考表示用）
     *
     * @return array<int, \Illuminate\Support\Collection<int, Task>>
     */
    public function getDayTasksByLaneId(Timetable $timetable): array
    {
        if (! $timetable->target_date) {
            return [];
        }

        $tasks = $this->taskRepository->getOverlappingDate($timetable->target_date);
        $map = [];
        foreach ($tasks as $task) {
            $laneId = $task->taskGroup?->lane_id;
            if ($laneId !== null) {
                $map[(int) $laneId] ??= collect();
                $map[(int) $laneId]->push($task);
            }
        }

        return $map;
    }

    /**
     * 運行日別担当班編成の表示順を一括更新
     *
     * @param  array<int, int>  $timetableLaneIds
     */
    public function reorderTimetableLanes(Timetable $timetable, array $timetableLaneIds): void
    {
        $this->timetableLaneRepository->reorder($timetable, $timetableLaneIds);
    }

    /**
     * 同一タイムテーブル内の日別編成を解除・削除（タスクは独立管理のため影響しない）
     *
     * @return array{status: string, message: string}
     */
    public function deleteTimetableLaneWithStrategy(
        Timetable $timetable,
        TimetableLane $timetableLane,
    ): array {
        $timetableLane->loadMissing('lane');
        $laneName = $timetableLane->name;
        $childrenCount = $this->timetableLaneRepository->countChildren($timetableLane);

        if ($childrenCount > 0) {
            return [
                'status' => 'blocked_has_children',
                'message' => "担当班「{$laneName}」には配下の子班が {$childrenCount} 件紐づいているため解除できません。先に子班の親班設定を解除または別の親班へ移動してください。",
            ];
        }

        $this->timetableLaneRepository->delete($timetableLane);

        return [
            'status' => 'deleted',
            'message' => "担当班「{$laneName}」の編成を解除しました。",
        ];
    }

    /**
     * 班長からの応援要請・機材申請ステータスを更新
     */
    public function updateLaneRequestStatus(LaneRequest $laneRequest, string $status, ?int $userId): LaneRequest
    {
        $this->laneRequestRepository->update($laneRequest, [
            'status' => $status,
            'resolved_by_user_id' => $userId,
            'resolved_at' => in_array($status, ['approved', 'resolved', 'rejected'], true) ? now() : null,
        ]);

        return $laneRequest;
    }

    /**
     * 全体および対象運行日の未対応現場要請件数を取得
     *
     * @return array{global: int, timetable: int}
     */
    public function getPendingLaneRequestCounts(?int $timetableId): array
    {
        return [
            'global' => $this->laneRequestRepository->countPendingGlobal(),
            'timetable' => $timetableId ? $this->laneRequestRepository->countPendingForTimetable($timetableId) : 0,
        ];
    }
}
