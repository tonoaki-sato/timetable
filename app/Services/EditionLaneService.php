<?php

namespace App\Services;

use App\Models\EditionLane;
use App\Models\FestivalEdition;
use App\Models\Lane;
use App\Models\LaneRequest;
use App\Models\Staff;
use App\Repositories\Contracts\EditionLaneRepositoryInterface;
use App\Repositories\Contracts\LaneRepositoryInterface;
use App\Repositories\Contracts\LaneRequestRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EditionLaneService
{
    public function __construct(
        protected EditionLaneRepositoryInterface $editionLaneRepository,
        protected LaneRepositoryInterface $laneRepository,
        protected StaffRepositoryInterface $staffRepository,
        protected LaneRequestRepositoryInterface $laneRequestRepository,
    ) {}

    /**
     * 指定開催回次に紐づく担当班体制一覧を2階層ツリー順（マスター表示順基準）で取得
     *
     * @return Collection<int, EditionLane>
     */
    public function getEditionLanesForEdition(FestivalEdition $edition): Collection
    {
        return self::orderIntoTree($this->editionLaneRepository->getForEditionWithDetails($edition));
    }

    /**
     * 開催回次別担当班体制コレクションを親班→直下子班の2階層ツリー順に整列
     *
     * @param  Collection<int, EditionLane>  $editionLanes
     * @return Collection<int, EditionLane>
     */
    public static function orderIntoTree(Collection $editionLanes): Collection
    {
        if ($editionLanes->isEmpty()) {
            return new Collection;
        }

        $sorted = $editionLanes->sortBy(
            static fn (EditionLane $el): array => [$el->display_order, (int) $el->lane_id]
        )->values();

        $byLaneId = $sorted->keyBy('lane_id');
        $childrenByParentLaneId = [];
        $topLevel = [];

        foreach ($sorted as $editionLane) {
            $parentLaneId = $editionLane->lane?->parent_lane_id;
            if ($parentLaneId !== null && $byLaneId->has($parentLaneId)) {
                $childrenByParentLaneId[(int) $parentLaneId][] = $editionLane;
            } else {
                $topLevel[] = $editionLane;
            }
        }

        $ordered = new Collection;
        foreach ($topLevel as $parent) {
            $ordered->push($parent);
            foreach ($childrenByParentLaneId[(int) $parent->lane_id] ?? [] as $child) {
                $ordered->push($child);
            }
        }

        return $ordered;
    }

    /**
     * 指定開催回次で未編成の有効担当班マスター一覧を取得
     *
     * @return Collection<int, Lane>
     */
    public function getAvailableMasterLanes(FestivalEdition $edition): Collection
    {
        return LaneService::orderIntoTree($this->laneRepository->getAvailableForEdition($edition));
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
     * 単一の担当班を開催回次体制へ追加および固定スタッフの同期
     *
     * @param  array<string, mixed>  $data
     */
    public function createEditionLane(FestivalEdition $edition, array $data): EditionLane
    {
        $fixedStaffIds = $data['fixed_staff_ids'] ?? [];
        unset($data['fixed_staff_ids']);

        $editionLane = $this->editionLaneRepository->create($edition, $data);

        if ($editionLane->lead_staff_id && ! in_array((int) $editionLane->lead_staff_id, array_map('intval', $fixedStaffIds), true)) {
            $fixedStaffIds[] = (int) $editionLane->lead_staff_id;
        }

        if (! empty($fixedStaffIds)) {
            $cleanFixedIds = array_values(array_unique(array_map('intval', array_filter($fixedStaffIds))));
            $this->editionLaneRepository->syncFixedStaff($editionLane, $cleanFixedIds);
        }

        return $editionLane->fresh(['festivalEdition', 'lane.parentLane', 'lane.childLanes', 'leadStaff', 'fixedStaff']) ?? $editionLane;
    }

    /**
     * 担当班マスターから複数の班を開催回次体制へ一括追加する
     *
     * @param  array<int, int|string>  $laneIds
     * @return Collection<int, EditionLane>
     */
    public function bulkCreateFromMasters(FestivalEdition $edition, array $laneIds): Collection
    {
        $cleanLaneIds = array_values(array_unique(array_map('intval', array_filter($laneIds))));
        if ($cleanLaneIds === []) {
            return new Collection;
        }

        return DB::transaction(function () use ($edition, $cleanLaneIds): Collection {
            $existingMasterIds = $edition->editionLanes()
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

            $created = new Collection;
            foreach ($masters as $master) {
                $created->push($this->editionLaneRepository->create($edition, [
                    'lane_id' => $master->id,
                    'lead_staff_id' => null,
                    'notes' => null,
                ]));
            }

            return $created;
        });
    }

    /**
     * 開催回次別担当班体制の更新および班長・固定スタッフの同期
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateEditionLane(EditionLane $editionLane, array $validated, bool $hasFixedStaffInput): EditionLane
    {
        $fixedStaffIds = $validated['fixed_staff_ids'] ?? [];
        unset($validated['fixed_staff_ids']);

        $this->editionLaneRepository->update($editionLane, $validated);

        if ($editionLane->lead_staff_id) {
            $this->editionLaneRepository->syncFixedStaffWithoutDetaching($editionLane, [(int) $editionLane->lead_staff_id]);
        }

        if ($hasFixedStaffInput) {
            if ($editionLane->lead_staff_id && ! in_array((int) $editionLane->lead_staff_id, array_map('intval', $fixedStaffIds), true)) {
                $fixedStaffIds[] = (int) $editionLane->lead_staff_id;
            }
            $cleanIds = array_values(array_unique(array_map('intval', array_filter($fixedStaffIds))));
            $this->editionLaneRepository->syncFixedStaff($editionLane, $cleanIds);
        }

        return $editionLane->fresh(['festivalEdition', 'lane.parentLane', 'lane.childLanes', 'leadStaff', 'fixedStaff']) ?? $editionLane;
    }

    /**
     * 開催回次別担当班体制の解除・削除
     *
     * @return array{status: string, message: string}
     */
    public function deleteEditionLane(EditionLane $editionLane): array
    {
        $editionLane->loadMissing('lane');
        $laneName = $editionLane->name;

        $this->editionLaneRepository->delete($editionLane);

        return [
            'status' => 'deleted',
            'message' => "担当班「{$laneName}」をこの開催回次の体制から解除しました。",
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
     * 全体および対象実施日の未対応現場要請件数を取得
     *
     * @return array{global: int, date: int}
     */
    public function getPendingLaneRequestCounts(Carbon|string|null $targetDate): array
    {
        return [
            'global' => $this->laneRequestRepository->countPendingGlobal(),
            'date' => $targetDate !== null ? $this->laneRequestRepository->countPendingForDate($targetDate) : 0,
        ];
    }
}
