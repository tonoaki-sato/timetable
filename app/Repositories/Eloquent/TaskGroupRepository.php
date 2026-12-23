<?php

namespace App\Repositories\Eloquent;

use App\Models\Section;
use App\Models\TaskGroup;
use App\Repositories\Contracts\TaskGroupRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Override;

class TaskGroupRepository implements TaskGroupRepositoryInterface
{
    #[Override]
    public function getAllOrderedWithSectionAndCounts(): Collection
    {
        return TaskGroup::query()
            ->with(['section'])
            ->withCount('tasks')
            ->ordered()
            ->get();
    }

    #[Override]
    public function getActiveOrderedWithSection(): Collection
    {
        return TaskGroup::query()
            ->active()
            ->with(['section'])
            ->withCount('tasks')
            ->ordered()
            ->get();
    }

    #[Override]
    public function findById(int $id): ?TaskGroup
    {
        return TaskGroup::with(['section'])->withCount('tasks')->find($id);
    }

    #[Override]
    public function findWithTasks(int $id): ?TaskGroup
    {
        return TaskGroup::with(['section', 'tasks'])->withCount('tasks')->find($id);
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
    public function countBySection(Section $section): int
    {
        return $section->taskGroups()->count();
    }

    #[Override]
    public function assignSection(TaskGroup $taskGroup, ?Section $section): TaskGroup
    {
        $taskGroup->update(['section_id' => $section?->id]);

        return $taskGroup->fresh(['section'])?->loadCount('tasks') ?? $taskGroup;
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

        return $group->fresh(['section'])?->loadCount('tasks') ?? $group;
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
