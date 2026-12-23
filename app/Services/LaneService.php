<?php

namespace App\Services;

use App\Enums\LaneType;
use App\Models\Lane;
use App\Presenters\LanePresenter;
use App\Repositories\Contracts\LaneRepositoryInterface;
use App\Repositories\Contracts\TaskGroupRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class LaneService
{
    protected TaskRepositoryInterface $taskRepository;

    protected TaskGroupRepositoryInterface $taskGroupRepository;

    public function __construct(
        protected LaneRepositoryInterface $laneRepository,
        ?TaskRepositoryInterface $taskRepository = null,
        ?TaskGroupRepositoryInterface $taskGroupRepository = null,
    ) {
        $this->taskRepository = $taskRepository ?? app(TaskRepositoryInterface::class);
        $this->taskGroupRepository = $taskGroupRepository ?? app(TaskGroupRepositoryInterface::class);
    }

    /**
     * 担当班マスターコレクションを親班→直下子班の2階層ツリー順に整列
     *
     * @param  Collection<int, Lane>  $lanes
     * @return Collection<int, Lane>
     */
    public static function orderIntoTree(Collection $lanes): Collection
    {
        if ($lanes->isEmpty()) {
            return new Collection;
        }

        $byId = $lanes->keyBy('id');
        $childrenByParentId = [];
        $topLevel = [];

        foreach ($lanes as $lane) {
            if ($lane->parent_lane_id !== null && $byId->has($lane->parent_lane_id)) {
                $childrenByParentId[(int) $lane->parent_lane_id][] = $lane;
            } else {
                $topLevel[] = $lane;
            }
        }

        $ordered = new Collection;
        foreach ($topLevel as $parent) {
            $ordered->push($parent);
            foreach ($childrenByParentId[(int) $parent->id] ?? [] as $child) {
                $ordered->push($child);
            }
        }

        return $ordered;
    }

    /**
     * 担当班マスター一覧画面用データを取得
     *
     * @return array{
     *     lanes: Collection<int, Lane>,
     *     parentCandidates: Collection<int, Lane>,
     *     fullDayLanes: Collection<int, Lane>,
     *     timeSlotLanes: Collection<int, Lane>,
     *     laneTypeOptions: array<string, string>,
     *     colorOptions: array<string, string>,
     *     colorPaletteMap: array<string, array{btn: string, dot: string, badge: string}>,
     *     emojiPresets: array<int, string>
     * }
     */
    public function getIndexViewData(): array
    {
        $rawLanes = $this->laneRepository->getAllWithDetails();
        $lanes = self::orderIntoTree($rawLanes);

        return [
            'lanes' => $lanes,
            'parentCandidates' => $this->laneRepository->getParentCandidates(),
            'fullDayLanes' => $lanes->filter(fn (Lane $lane): bool => $lane->isFullDay())->values(),
            'timeSlotLanes' => $lanes->filter(fn (Lane $lane): bool => $lane->isTimeSlot())->values(),
            'laneTypeOptions' => LaneType::options(),
            'colorOptions' => LanePresenter::COLOR_OPTIONS,
            'colorPaletteMap' => LanePresenter::COLOR_PALETTE_MAP,
            'emojiPresets' => LanePresenter::EMOJI_PRESETS,
        ];
    }

    /**
     * 担当班マスターを新規登録
     *
     * @param  array<string, mixed>  $validated
     */
    public function createLane(array $validated): Lane
    {
        $parentId = isset($validated['parent_lane_id']) && $validated['parent_lane_id'] !== null
            ? (int) $validated['parent_lane_id']
            : null;
        $validatedParentId = $this->resolveValidatedParentId($parentId, null);

        $payload = [
            'parent_lane_id' => $validatedParentId,
            'name' => (string) $validated['name'],
            'lane_type' => (string) ($validated['lane_type'] ?? LaneType::FullDay->value),
            'is_headquarters' => (bool) ($validated['is_headquarters'] ?? false),
            'color' => (string) ($validated['color'] ?? 'slate'),
            'icon' => $validated['icon'] ?? null,
            'description' => $validated['description'] ?? null,
            'display_order' => $this->laneRepository->getMaxDisplayOrder() + 10,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ];

        return $this->laneRepository->create($payload);
    }

    /**
     * 担当班マスターを更新
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateLane(Lane $lane, array $validated): Lane
    {
        $newLaneType = (string) ($validated['lane_type'] ?? $lane->lane_type ?? LaneType::FullDay->value);
        $becomingTimeSlot = $lane->isFullDay() && $newLaneType === LaneType::TimeSlot->value;

        if ($becomingTimeSlot && $this->laneRepository->countChildLanes($lane) > 0) {
            throw new DomainException("担当班「{$lane->name}」は配下に子班を持つ親班として使用されているため、個別時間帯担当へ変更できません。先に子班の親班設定を解除・変更してください。");
        }

        $parentId = array_key_exists('parent_lane_id', $validated)
            ? ($validated['parent_lane_id'] !== null ? (int) $validated['parent_lane_id'] : null)
            : $lane->parent_lane_id;

        $validatedParentId = $this->resolveValidatedParentId($parentId, $lane);

        $payload = [
            'parent_lane_id' => $validatedParentId,
            'name' => (string) $validated['name'],
            'lane_type' => $newLaneType,
            'is_headquarters' => array_key_exists('is_headquarters', $validated)
                ? (bool) $validated['is_headquarters']
                : (bool) $lane->is_headquarters,
            'color' => (string) $validated['color'],
            'icon' => array_key_exists('icon', $validated) ? $validated['icon'] : $lane->icon,
            'description' => array_key_exists('description', $validated) ? $validated['description'] : $lane->description,
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : (bool) $lane->is_active,
        ];

        return DB::transaction(function () use ($lane, $payload, $becomingTimeSlot): Lane {
            $updated = $this->laneRepository->update($lane, $payload);

            if ($becomingTimeSlot) {
                $this->taskRepository->normalizeRoutineToSpotForLaneMaster($updated);
            }

            return $updated;
        });
    }

    /**
     * 担当班マスターを削除（開催回次体制・子班・タスクグループで使用中の場合はブロック）
     */
    public function deleteLane(Lane $lane): void
    {
        $childCount = $this->laneRepository->countChildLanes($lane);
        if ($childCount > 0) {
            throw new DomainException("担当班「{$lane->name}」には配下の子班が {$childCount} 件紐づいているため削除できません。先に子班の親班設定を解除・変更してください。");
        }

        if ($this->laneRepository->countEditionLanes($lane) > 0) {
            throw new DomainException("担当班「{$lane->name}」は開催回次の担当班体制で使用中のため削除できません。不要な場合は無効化してください。");
        }

        $groupCount = $this->taskGroupRepository->countByLane($lane);
        if ($groupCount > 0) {
            throw new DomainException("担当班「{$lane->name}」には {$groupCount} 件のタスクグループが割り当てられているため削除できません。先にタスクグループの担当班割当を解除・変更してください。");
        }

        $this->laneRepository->delete($lane);
    }

    /**
     * 担当班マスターの表示順を一括更新
     *
     * @param  array<int, int>  $laneIds
     */
    public function reorderLanes(array $laneIds): void
    {
        $this->laneRepository->reorder($laneIds);
    }

    /**
     * 親班IDの整合性ルール（自己参照禁止・最大2階層・終日担当のみ・子班あり班の親設定禁止）を検証
     */
    protected function resolveValidatedParentId(?int $parentLaneId, ?Lane $targetLane): ?int
    {
        if ($parentLaneId === null || $parentLaneId <= 0) {
            return null;
        }

        if ($targetLane !== null) {
            if ($parentLaneId === (int) $targetLane->id) {
                throw new DomainException('自分自身を親班として指定することはできません。');
            }

            if ($this->laneRepository->countChildLanes($targetLane) > 0) {
                throw new DomainException("担当班「{$targetLane->name}」には配下の子班が存在するため、他の親班配下へ変更できません。");
            }
        }

        $parent = $this->laneRepository->findById($parentLaneId);
        if (! $parent) {
            throw new DomainException('指定された親班が見つかりません。');
        }

        if ($parent->parent_lane_id !== null) {
            throw new DomainException('子班を親班として指定することはできません（最大2階層まで）。');
        }

        if (! $parent->isFullDay()) {
            throw new DomainException('個別時間帯担当の班を親班として指定することはできません。');
        }

        return (int) $parent->id;
    }
}
