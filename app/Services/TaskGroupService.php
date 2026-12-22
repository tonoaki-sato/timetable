<?php

namespace App\Services;

use App\Models\Lane;
use App\Models\TaskGroup;
use App\Repositories\Contracts\LaneRepositoryInterface;
use App\Repositories\Contracts\TaskGroupRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Illuminate\Support\Facades\DB;

class TaskGroupService
{
    public function __construct(
        protected TaskGroupRepositoryInterface $taskGroupRepository,
        protected TaskRepositoryInterface $taskRepository,
        protected LaneRepositoryInterface $laneRepository,
    ) {}

    /**
     * タスクグループを新規作成（担当班は未割当可）
     *
     * @param  array<string, mixed>  $data
     */
    public function createTaskGroup(array $data): TaskGroup
    {
        return DB::transaction(function () use ($data): TaskGroup {
            $payload = [
                'lane_id' => isset($data['lane_id']) && $data['lane_id'] !== '' ? (int) $data['lane_id'] : null,
                'name' => (string) $data['name'],
                'color' => (string) ($data['color'] ?? 'slate'),
                'icon' => $data['icon'] !== '' ? ($data['icon'] ?? null) : null,
                'description' => $data['description'] !== '' ? ($data['description'] ?? null) : null,
                'display_order' => $this->taskGroupRepository->getMaxDisplayOrder() + 10,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ];

            return $this->taskGroupRepository->create($payload);
        });
    }

    /**
     * タスクグループ情報を更新（担当班変更時は必要に応じてスポットへ正規化）
     *
     * @param  array<string, mixed>  $data
     */
    public function updateTaskGroup(TaskGroup $taskGroup, array $data): TaskGroup
    {
        return DB::transaction(function () use ($taskGroup, $data): TaskGroup {
            $payload = [
                'name' => (string) $data['name'],
                'color' => (string) ($data['color'] ?? $taskGroup->color),
                'icon' => array_key_exists('icon', $data) ? ($data['icon'] !== '' ? $data['icon'] : null) : $taskGroup->icon,
                'description' => array_key_exists('description', $data) ? ($data['description'] !== '' ? $data['description'] : null) : $taskGroup->description,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : (bool) $taskGroup->is_active,
            ];

            $laneChanged = false;
            $targetLane = null;
            if (array_key_exists('lane_id', $data)) {
                $newLaneId = ($data['lane_id'] !== null && $data['lane_id'] !== '') ? (int) $data['lane_id'] : null;
                $payload['lane_id'] = $newLaneId;
                $laneChanged = $newLaneId !== $taskGroup->lane_id;
                $targetLane = $newLaneId !== null ? $this->laneRepository->findById($newLaneId) : null;
            }

            $this->taskGroupRepository->update($taskGroup, $payload);

            if ($laneChanged && $targetLane !== null && $targetLane->isTimeSlot()) {
                $this->taskRepository->normalizeRoutineToSpotForTaskGroup($taskGroup);
            }

            return $taskGroup->fresh(['lane'])?->loadCount('tasks') ?? $taskGroup;
        });
    }

    /**
     * タスクグループへ担当班を後付け割当・変更・解除する
     */
    public function assignLane(TaskGroup $taskGroup, ?int $laneId): array
    {
        return DB::transaction(function () use ($taskGroup, $laneId): array {
            /** @var Lane|null $lane */
            $lane = ($laneId !== null && $laneId > 0) ? $this->laneRepository->findById($laneId) : null;

            $updated = $this->taskGroupRepository->assignLane($taskGroup, $lane);

            $normalizedCount = 0;
            if ($lane !== null && $lane->isTimeSlot()) {
                $normalizedCount = $this->taskRepository->normalizeRoutineToSpotForTaskGroup($updated);
            }

            return [
                'task_group' => $updated->fresh(['lane'])?->loadCount('tasks') ?? $updated,
                'normalized_count' => $normalizedCount,
            ];
        });
    }

    /**
     * タスクグループの表示順を一括更新
     *
     * @param  array<int, int>  $taskGroupIds
     */
    public function reorderTaskGroups(array $taskGroupIds): void
    {
        $this->taskGroupRepository->reorder($taskGroupIds);
    }

    /**
     * 削除方針（タスク移行・カスケード削除・空確認）に応じてタスクグループ削除を実行
     *
     * @return array{status: string, message: string, task_count: int}
     */
    public function deleteTaskGroupWithStrategy(
        TaskGroup $taskGroup,
        ?int $migrateToGroupId,
        bool $cascadeDeleteTasks,
    ): array {
        $groupName = $taskGroup->name;
        $taskCount = $this->taskRepository->countByTaskGroup($taskGroup);

        if ($migrateToGroupId !== null && $migrateToGroupId > 0) {
            $targetGroup = $this->taskGroupRepository->findById($migrateToGroupId);

            if ($targetGroup === null || $targetGroup->id === $taskGroup->id) {
                return [
                    'status' => 'invalid_target',
                    'message' => '有効な移行先タスクグループを選択してください。',
                    'task_count' => $taskCount,
                ];
            }

            DB::transaction(function () use ($taskGroup, $targetGroup): void {
                $this->taskRepository->migrateGroupTasks($taskGroup, $targetGroup);
                $this->taskGroupRepository->delete($taskGroup);
            });

            return [
                'status' => 'migrated',
                'message' => "タスクグループ「{$groupName}」のタスク {$taskCount} 件を「{$targetGroup->name}」へ移行し、グループを削除しました。",
                'task_count' => $taskCount,
            ];
        }

        if ($cascadeDeleteTasks) {
            DB::transaction(function () use ($taskGroup): void {
                $this->taskRepository->deleteByTaskGroup($taskGroup);
                $this->taskGroupRepository->delete($taskGroup);
            });

            return [
                'status' => 'cascaded',
                'message' => "タスクグループ「{$groupName}」および配下のタスク {$taskCount} 件をすべて削除しました。",
                'task_count' => $taskCount,
            ];
        }

        if ($taskCount > 0) {
            return [
                'status' => 'blocked',
                'message' => "タスクグループ「{$groupName}」には {$taskCount} 件のタスクが属しているため削除できません。移行先を選択するか、配下タスクを含めて削除してください。",
                'task_count' => $taskCount,
            ];
        }

        $this->taskGroupRepository->delete($taskGroup);

        return [
            'status' => 'deleted',
            'message' => "タスクグループ「{$groupName}」を削除しました。",
            'task_count' => 0,
        ];
    }
}
