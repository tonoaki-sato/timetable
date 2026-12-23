<?php

namespace App\Repositories\Eloquent;

use App\Enums\LaneDispatchStatus;
use App\Models\LaneDispatch;
use App\Repositories\Contracts\LaneDispatchRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Override;

class LaneDispatchRepository implements LaneDispatchRepositoryInterface
{
    #[Override]
    public function getForDate(Carbon|string $date): Collection
    {
        return LaneDispatch::with([
            'sourceLane',
            'targetLane',
            'targetTaskGroup',
            'staff',
            'laneRequest',
            'dispatchedByUser',
        ])
            ->forDate($date)
            ->orderByDesc('dispatched_at')
            ->orderByDesc('id')
            ->get();
    }

    #[Override]
    public function getActiveForDate(Carbon|string $date): Collection
    {
        return LaneDispatch::with([
            'sourceLane',
            'targetLane',
            'targetTaskGroup',
            'staff',
            'laneRequest',
        ])
            ->forDate($date)
            ->active()
            ->orderByDesc('dispatched_at')
            ->orderByDesc('id')
            ->get();
    }

    #[Override]
    public function findActiveForStaffOnDate(Carbon|string $date, int $staffId): ?LaneDispatch
    {
        return LaneDispatch::query()
            ->forDate($date)
            ->where('staff_id', $staffId)
            ->active()
            ->first();
    }

    #[Override]
    public function hasActiveForStaffInEdition(int $festivalEditionId, int $staffId, ?int $sourceLaneId = null): bool
    {
        $query = LaneDispatch::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->where('staff_id', $staffId)
            ->active();

        if ($sourceLaneId !== null) {
            $query->where('source_lane_id', $sourceLaneId);
        }

        return $query->exists();
    }

    #[Override]
    public function getActiveDispatchedStaffIdsForDate(Carbon|string $date): array
    {
        return LaneDispatch::query()
            ->forDate($date)
            ->active()
            ->pluck('staff_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    #[Override]
    public function countActiveForDate(Carbon|string $date): int
    {
        return LaneDispatch::query()
            ->forDate($date)
            ->active()
            ->count();
    }

    #[Override]
    public function create(array $attributes): LaneDispatch
    {
        return LaneDispatch::create($attributes);
    }

    #[Override]
    public function markReturned(LaneDispatch $dispatch, Carbon $returnedAt): bool
    {
        return $dispatch->update([
            'status' => LaneDispatchStatus::Returned->value,
            'returned_at' => $returnedAt,
        ]);
    }
}
