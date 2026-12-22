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
     * 担当班マスター一覧画面用データを取得
     *
     * @return array{
     *     lanes: Collection<int, Lane>,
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
        $lanes = $this->laneRepository->getAllWithCountsAndTimetables();

        return [
            'lanes' => $lanes,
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
        $payload = [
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

        if ($becomingTimeSlot && $this->laneRepository->hasChildTimetableLanes($lane)) {
            throw new DomainException("担当班「{$lane->name}」は運行計画で配下に子班を持つ親班として使用されているため、個別時間帯担当へ変更できません。先に運行日別の編成から子班の親班設定を解除・変更してください。");
        }

        $payload = [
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
     * 担当班マスターを削除（運行計画またはタスクグループで使用中の場合はブロック）
     */
    public function deleteLane(Lane $lane): void
    {
        if ($this->laneRepository->countTimetableLanes($lane) > 0) {
            throw new DomainException("担当班「{$lane->name}」は運行計画で使用中のため削除できません。不要な場合は無効化してください。");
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
}
