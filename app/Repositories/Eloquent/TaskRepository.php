<?php

namespace App\Repositories\Eloquent;

use App\DTOs\Task\TaskFilterDTO;
use App\Enums\TaskType;
use App\Models\Section;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Override;

class TaskRepository implements TaskRepositoryInterface
{
    #[Override]
    public function findById(int $id): ?Task
    {
        return Task::with(['taskGroup.section'])->find($id);
    }

    #[Override]
    public function getFiltered(TaskFilterDTO $filter): Collection
    {
        if ($filter->isNoSectionsSelected()) {
            return new Collection;
        }

        $query = Task::query()->with(['taskGroup.section']);

        if ($filter->dateFrom !== null && $filter->dateTo !== null) {
            $query->overlappingRange($filter->dateFrom->copy()->startOfDay(), $filter->dateTo->copy()->addDay()->startOfDay());
        } elseif ($filter->dateFrom !== null) {
            $query->where('end_at', '>', $filter->dateFrom->copy()->startOfDay());
        } elseif ($filter->dateTo !== null) {
            $query->where('start_at', '<', $filter->dateTo->copy()->addDay()->startOfDay());
        }

        if ($filter->taskGroupId !== null && $filter->taskGroupId > 0) {
            $query->where('task_group_id', $filter->taskGroupId);
        }

        if (! $filter->isAllSectionsSelected()) {
            $sectionIds = $filter->selectedSectionIds();
            $includeUnassigned = $filter->includesUnassignedSection();

            $query->whereHas('taskGroup', function (Builder $gq) use ($sectionIds, $includeUnassigned): void {
                $gq->where(function (Builder $inner) use ($sectionIds, $includeUnassigned): void {
                    if ($sectionIds !== []) {
                        $inner->whereIn('section_id', $sectionIds);
                    }
                    if ($includeUnassigned) {
                        if ($sectionIds !== []) {
                            $inner->orWhereNull('section_id');
                        } else {
                            $inner->whereNull('section_id');
                        }
                    }
                });
            });
        }

        if ($filter->keyword !== null && trim($filter->keyword) !== '') {
            $kw = trim($filter->keyword);
            $query->where(function (Builder $q) use ($kw): void {
                $q->where('title', 'like', "%{$kw}%")
                    ->orWhere('content', 'like', "%{$kw}%")
                    ->orWhere('location', 'like', "%{$kw}%")
                    ->orWhereHas('taskGroup', function (Builder $gq) use ($kw): void {
                        $gq->where('name', 'like', "%{$kw}%")
                            ->orWhereHas('section', function (Builder $lq) use ($kw): void {
                                $lq->where('name', 'like', "%{$kw}%");
                            });
                    });
            });
        }

        return $query->orderedBySchedule()->get();
    }

    #[Override]
    public function getOverlappingDate(Carbon|string $date, ?array $sectionIds = null): Collection
    {
        $query = Task::query()
            ->with(['taskGroup.section'])
            ->overlappingDate($date);

        if ($sectionIds !== null) {
            $query->forSectionIds($sectionIds);
        }

        return $query->orderedBySchedule()->get();
    }

    #[Override]
    public function getOverlappingDateRange(Carbon $from, Carbon $to, ?array $sectionIds = null): Collection
    {
        $query = Task::query()
            ->with(['taskGroup.section'])
            ->overlappingRange($from, $to);

        if ($sectionIds !== null) {
            $query->forSectionIds($sectionIds);
        }

        return $query->orderedBySchedule()->get();
    }

    #[Override]
    public function getOngoingAt(Carbon $now): Collection
    {
        return Task::query()
            ->with(['taskGroup.section'])
            ->where(function (Builder $q) use ($now): void {
                $q->where(function (Builder $normal) use ($now): void {
                    $normal->where('start_at', '<=', $now)
                        ->where('end_at', '>', $now);
                })->orWhere(function (Builder $point) use ($now): void {
                    $point->whereColumn('start_at', 'end_at')
                        ->where('start_at', '=', $now);
                });
            })
            ->orderedBySchedule()
            ->get();
    }

    #[Override]
    public function getUpcomingAfter(Carbon $now, Carbon $until, int $limit = 0): Collection
    {
        $query = Task::query()
            ->with(['taskGroup.section'])
            ->where('start_at', '>', $now)
            ->where('start_at', '<=', $until)
            ->orderedBySchedule();

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query->get();
    }

    #[Override]
    public function countByDateRangeGroupedByDate(Carbon $from, Carbon $to): array
    {
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->addDay()->startOfDay();

        $tasks = Task::query()
            ->with('taskGroup:id,section_id')
            ->overlappingRange($start, $end)
            ->get(['id', 'task_group_id', 'start_at', 'end_at']);

        $result = [];
        $cursor = $start->copy();
        while ($cursor->lt($end)) {
            $dateStr = $cursor->toDateString();
            $result[$dateStr] = [
                'count' => 0,
                'unassigned_count' => 0,
                'unassigned_group_ids' => [],
            ];
            $cursor->addDay();
        }

        foreach ($tasks as $task) {
            if (! $task->start_at || ! $task->end_at) {
                continue;
            }

            $taskDayStart = $task->start_at->copy()->startOfDay();
            $isPoint = $task->start_at->equalTo($task->end_at);
            $effectiveEnd = $isPoint ? $task->end_at->copy()->addSecond() : $task->end_at;
            $taskDayEnd = $effectiveEnd->copy()->subSecond()->startOfDay();

            $iter = $taskDayStart->lt($start) ? $start->copy() : $taskDayStart->copy();
            $last = $taskDayEnd->gt($to->copy()->startOfDay()) ? $to->copy()->startOfDay() : $taskDayEnd;

            while ($iter->lte($last)) {
                $dStr = $iter->toDateString();
                if (isset($result[$dStr])) {
                    $result[$dStr]['count']++;
                    if ($task->taskGroup?->section_id === null) {
                        $result[$dStr]['unassigned_count']++;
                        $result[$dStr]['unassigned_group_ids'][(int) $task->task_group_id] = (int) $task->task_group_id;
                    }
                }
                $iter->addDay();
            }
        }

        foreach ($result as $dStr => $stats) {
            $result[$dStr]['unassigned_group_ids'] = array_values($stats['unassigned_group_ids']);
        }

        return $result;
    }

    #[Override]
    public function countByTaskGroup(TaskGroup $taskGroup): int
    {
        return $taskGroup->tasks()->count();
    }

    #[Override]
    public function migrateGroupTasks(TaskGroup $source, TaskGroup $target): int
    {
        $target->loadMissing('section');
        $payload = ['task_group_id' => $target->id];
        if ($target->isTimeSlotSection()) {
            $payload['task_type'] = TaskType::Spot->value;
        }

        return $source->tasks()->update($payload);
    }

    #[Override]
    public function deleteByTaskGroup(TaskGroup $taskGroup): int
    {
        return $taskGroup->tasks()->delete();
    }

    #[Override]
    public function normalizeRoutineToSpotForTaskGroup(TaskGroup $taskGroup): int
    {
        return $taskGroup->tasks()
            ->where('task_type', TaskType::Routine->value)
            ->update(['task_type' => TaskType::Spot->value]);
    }

    #[Override]
    public function normalizeRoutineToSpotForSectionMaster(Section $section): int
    {
        return Task::query()
            ->whereIn('task_group_id', $section->taskGroups()->select('id'))
            ->where('task_type', TaskType::Routine->value)
            ->update(['task_type' => TaskType::Spot->value]);
    }

    #[Override]
    public function create(array $attributes): Task
    {
        return Task::create($attributes);
    }

    #[Override]
    public function createMany(array $tasksAttributes): Collection
    {
        return DB::transaction(function () use ($tasksAttributes): Collection {
            $createdTasks = new Collection;

            foreach ($tasksAttributes as $attributes) {
                $createdTasks->push(Task::create($attributes));
            }

            return $createdTasks;
        });
    }

    #[Override]
    public function update(Task $task, array $attributes): bool
    {
        return $task->update($attributes);
    }

    #[Override]
    public function delete(Task $task): bool
    {
        return (bool) $task->delete();
    }

    #[Override]
    public function searchQuick(string $keyword, int $limit = 5): Collection
    {
        return Task::with(['taskGroup.section'])
            ->where(function (Builder $q) use ($keyword): void {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('content', 'like', "%{$keyword}%")
                    ->orWhere('location', 'like', "%{$keyword}%")
                    ->orWhereHas('taskGroup', function (Builder $gq) use ($keyword): void {
                        $gq->where('name', 'like', "%{$keyword}%");
                    });
            })
            ->orderByDesc('start_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
