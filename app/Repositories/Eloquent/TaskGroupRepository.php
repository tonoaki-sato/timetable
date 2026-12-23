<?php

namespace App\Repositories\Eloquent;

use App\Models\Section;
use App\Models\TaskGroup;
use App\Repositories\Contracts\TaskGroupRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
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
    public function findById(int $id): ?TaskGroup
    {
        return TaskGroup::with(['section'])->withCount('tasks')->find($id);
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
