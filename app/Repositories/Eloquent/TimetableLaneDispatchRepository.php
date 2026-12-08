<?php

namespace App\Repositories\Eloquent;

use App\Enums\LaneDispatchStatus;
use App\Models\TimetableLaneDispatch;
use App\Repositories\Contracts\TimetableLaneDispatchRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Override;

class TimetableLaneDispatchRepository implements TimetableLaneDispatchRepositoryInterface
{
    #[Override]
    public function getForTimetable(int $timetableId): Collection
    {
        return TimetableLaneDispatch::query()
            ->with([
                'staff',
                'sourceTimetableLane.lane',
                'targetTimetableLane.lane',
                'targetTimetableLane.leadStaff',
                'laneRequest',
                'dispatchedByUser',
            ])
            ->where('timetable_id', $timetableId)
            ->orderByDesc('dispatched_at')
            ->orderByDesc('id')
            ->get();
    }

    #[Override]
    public function getActiveForTimetable(int $timetableId): Collection
    {
        return TimetableLaneDispatch::query()
            ->with([
                'staff',
                'sourceTimetableLane.lane',
                'targetTimetableLane.lane',
                'targetTimetableLane.leadStaff',
                'laneRequest',
            ])
            ->where('timetable_id', $timetableId)
            ->active()
            ->orderByDesc('dispatched_at')
            ->orderByDesc('id')
            ->get();
    }

    #[Override]
    public function getActiveDispatchedStaffIds(int $timetableId): array
    {
        return TimetableLaneDispatch::query()
            ->where('timetable_id', $timetableId)
            ->active()
            ->pluck('staff_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    #[Override]
    public function findActiveForStaff(int $timetableId, int $staffId): ?TimetableLaneDispatch
    {
        return TimetableLaneDispatch::query()
            ->where('timetable_id', $timetableId)
            ->where('staff_id', $staffId)
            ->active()
            ->first();
    }

    #[Override]
    public function findOrFail(int $id): TimetableLaneDispatch
    {
        return TimetableLaneDispatch::findOrFail($id);
    }

    #[Override]
    public function create(array $attributes): TimetableLaneDispatch
    {
        return TimetableLaneDispatch::create($attributes);
    }

    #[Override]
    public function markReturned(TimetableLaneDispatch $dispatch, CarbonInterface $returnedAt): bool
    {
        return $dispatch->update([
            'status' => LaneDispatchStatus::Returned->value,
            'returned_at' => $returnedAt,
        ]);
    }

    #[Override]
    public function countActiveForTimetable(int $timetableId): int
    {
        return TimetableLaneDispatch::query()
            ->where('timetable_id', $timetableId)
            ->active()
            ->count();
    }
}
