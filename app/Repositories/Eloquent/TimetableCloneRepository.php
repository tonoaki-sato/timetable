<?php

namespace App\Repositories\Eloquent;

use App\Models\Task;
use App\Models\TimetableLane;
use App\Repositories\Contracts\TimetableCloneRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Override;

class TimetableCloneRepository implements TimetableCloneRepositoryInterface
{
    #[Override]
    public function getLanesWithFixedStaff(int $timetableId): Collection
    {
        return TimetableLane::with(['fixedStaff', 'lane'])
            ->where('timetable_id', $timetableId)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function createTimetableLane(array $attributes, array $fixedStaffIds = []): TimetableLane
    {
        $lane = TimetableLane::create($attributes);

        if ($fixedStaffIds !== []) {
            $lane->fixedStaff()->sync($fixedStaffIds);
        }

        return $lane;
    }

    #[Override]
    public function updateTimetableLaneParent(TimetableLane $timetableLane, int $parentTimetableLaneId): void
    {
        $timetableLane->update([
            'parent_timetable_lane_id' => $parentTimetableLaneId,
        ]);
    }

    #[Override]
    public function getTasksForDateAndLaneIds(Carbon|string $date, array $laneIds): Collection
    {
        if ($laneIds === []) {
            return new Collection;
        }

        return Task::query()
            ->with(['taskGroup.lane'])
            ->overlappingDate($date)
            ->forLaneIds($laneIds)
            ->orderedBySchedule()
            ->get();
    }

    #[Override]
    public function createTask(array $attributes): Task
    {
        return Task::create($attributes);
    }
}
