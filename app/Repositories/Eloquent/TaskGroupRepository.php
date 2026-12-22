<?php

namespace App\Repositories\Eloquent;

use App\Models\Lane;
use App\Models\TaskGroup;
use App\Repositories\Contracts\TaskGroupRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Override;

class TaskGroupRepository implements TaskGroupRepositoryInterface
{
    #[Override]
    public function getAllOrderedWithLaneAndCounts(): Collection
    {
        return TaskGroup::query()
            ->with(['lane'])
            ->withCount('tasks')
            ->ordered()
            ->get();
    }

    #[Override]
    public function getActiveOrderedWithLane(): Collection
    {
        return TaskGroup::query()
            ->active()
            ->with(['lane'])
            ->withCount('tasks')
            ->ordered()
            ->get();
    }

    #[Override]
    public function findById(int $id): ?TaskGroup
    {
        return TaskGroup::with(['lane'])->withCount('tasks')->find($id);
    }

    #[Override]
    public function findWithTasks(int $id): ?TaskGroup
    {
        return TaskGroup::with(['lane', 'tasks'])->withCount('tasks')->find($id);
    }

    #[Override]
    public function getUnassigned(): Collection
    {
        return TaskGroup::query()
            ->unassigned()
            ->withCount('tasks')
            ->ordered()
            ->get();
    }

    #[Override]
    public function countByLane(Lane $lane): int
    {
        return $lane->taskGroups()->count();
    }

    #[Override]
    public function assignLane(TaskGroup $taskGroup, ?Lane $lane): TaskGroup
    {
        $taskGroup->update(['lane_id' => $lane?->id]);

        return $taskGroup->fresh(['lane'])?->loadCount('tasks') ?? $taskGroup;
    }

    #[Override]
    public function getMaxDisplayOrder(): int
    {
        return (int) (TaskGroup::max('display_order') ?? 0);
    }

    #[Override]
    public function reorder(array $taskGroupIds): void
    {
        $cleanIds = array_values(array_unique(array_map('intval', $taskGroupIds)));
        if ($cleanIds === []) {
            return;
        }

        $cases = [];
        $order = 10;
        foreach ($cleanIds as $id) {
            $cases[] = "WHEN {$id} THEN {$order}";
            $order += 10;
        }
        $caseSql = 'CASE id '.implode(' ', $cases).' ELSE display_order END';

        DB::transaction(function () use ($cleanIds, $caseSql): void {
            TaskGroup::whereIn('id', $cleanIds)->update([
                'display_order' => DB::raw($caseSql),
            ]);
        });
    }

    #[Override]
    public function create(array $attributes): TaskGroup
    {
        $group = TaskGroup::create($attributes);

        return $group->fresh(['lane'])?->loadCount('tasks') ?? $group;
    }

    #[Override]
    public function update(TaskGroup $taskGroup, array $attributes): bool
    {
        return $taskGroup->update($attributes);
    }

    #[Override]
    public function delete(TaskGroup $taskGroup): bool
    {
        return (bool) $taskGroup->delete();
    }
}
