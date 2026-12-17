<?php

namespace App\Repositories\Eloquent;

use App\Models\TimetableLane;
use App\Models\TimetableTask;
use App\Repositories\Contracts\TimetableCloneRepositoryInterface;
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
    public function getTasks(int $timetableId): Collection
    {
        return TimetableTask::query()
            ->where('timetable_id', $timetableId)
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function createTimetableTask(array $attributes): TimetableTask
    {
        return TimetableTask::create($attributes);
    }
}
