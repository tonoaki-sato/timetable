<?php

namespace App\Repositories\Eloquent;

use App\Enums\TimetableTaskType;
use App\Models\Lane;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
use App\Repositories\Contracts\TimetableTaskRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Override;

class TimetableTaskRepository implements TimetableTaskRepositoryInterface
{
    #[Override]
    public function findById(int $id): ?TimetableTask
    {
        return TimetableTask::with(['timetable', 'timetableLane.lane', 'timetableLane.leadStaff'])->find($id);
    }

    #[Override]
    public function getByTimetableId(int $timetableId): Collection
    {
        return TimetableTask::query()
            ->with(['timetableLane.lane'])
            ->where('timetable_id', $timetableId)
            ->orderBy('start_time')
            ->orderBy('end_time')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function getWithLaneByTimetableId(int $timetableId): Collection
    {
        return TimetableTask::with(['timetableLane.lane', 'timetableLane.leadStaff'])
            ->where('timetable_id', $timetableId)
            ->orderBy('start_time')
            ->orderBy('end_time')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function getForLaneExcludingIds(int $laneId, array $ignoredTaskIds = []): Collection
    {
        return TimetableTask::where('timetable_lane_id', $laneId)
            ->when(! empty($ignoredTaskIds), function ($query) use ($ignoredTaskIds): void {
                $query->whereNotIn('id', $ignoredTaskIds);
            })
            ->orderBy('start_time')
            ->get();
    }

    #[Override]
    public function countByTimetableLane(TimetableLane $timetableLane): int
    {
        return $timetableLane->tasks()->count();
    }

    #[Override]
    public function migrateTimetableLaneTasks(TimetableLane $sourceTimetableLane, TimetableLane $targetTimetableLane): int
    {
        $targetTimetableLane->loadMissing('lane');
        $payload = ['timetable_lane_id' => $targetTimetableLane->id];
        if ($targetTimetableLane->isTimeSlot()) {
            $payload['task_type'] = TimetableTaskType::Spot->value;
        }

        return $sourceTimetableLane->tasks()->update($payload);
    }

    #[Override]
    public function normalizeRoutineToSpotForLaneMaster(Lane $lane): int
    {
        return TimetableTask::query()
            ->whereIn('timetable_lane_id', $lane->timetableLanes()->select('id'))
            ->where('task_type', TimetableTaskType::Routine->value)
            ->update(['task_type' => TimetableTaskType::Spot->value]);
    }

    #[Override]
    public function deleteByTimetableLane(TimetableLane $timetableLane): int
    {
        return $timetableLane->tasks()->delete();
    }

    #[Override]
    public function create(array $attributes): TimetableTask
    {
        return TimetableTask::create($attributes);
    }

    #[Override]
    public function createMany(array $tasksAttributes): Collection
    {
        return DB::transaction(function () use ($tasksAttributes): Collection {
            $createdTasks = new Collection;

            foreach ($tasksAttributes as $attributes) {
                $createdTasks->push(TimetableTask::create($attributes));
            }

            return $createdTasks;
        });
    }

    #[Override]
    public function update(TimetableTask $task, array $attributes): bool
    {
        return $task->update($attributes);
    }

    #[Override]
    public function delete(TimetableTask $task): bool
    {
        return (bool) $task->delete();
    }

    #[Override]
    public function searchQuick(string $keyword, int $limit = 5): Collection
    {
        return TimetableTask::with(['timetable', 'timetableLane.lane'])
            ->where(function ($q) use ($keyword): void {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('content', 'like', "%{$keyword}%")
                    ->orWhere('location', 'like', "%{$keyword}%");
            })
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
