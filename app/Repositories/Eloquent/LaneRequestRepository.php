<?php

namespace App\Repositories\Eloquent;

use App\Enums\LaneRequestStatus;
use App\Enums\LaneRequestType;
use App\Models\LaneRequest;
use App\Repositories\Contracts\LaneRequestRepositoryInterface;
use App\Support\NavigationCache;
use Illuminate\Database\Eloquent\Collection;
use Override;

class LaneRequestRepository implements LaneRequestRepositoryInterface
{
    #[Override]
    public function getPendingForLanes(array $timetableLaneIds, int $limit = 6): Collection
    {
        if (empty($timetableLaneIds)) {
            return new Collection;
        }

        return LaneRequest::with(['timetableLane.lane', 'requestedByStaff'])
            ->whereIn('timetable_lane_id', $timetableLaneIds)
            ->whereIn('status', [LaneRequestStatus::Pending->value, LaneRequestStatus::Approved->value])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    #[Override]
    public function getPendingStaffingForTimetable(int $timetableId): Collection
    {
        return LaneRequest::with(['timetableLane.lane', 'requestedByStaff'])
            ->where('timetable_id', $timetableId)
            ->where('request_type', LaneRequestType::Staffing->value)
            ->whereIn('status', [LaneRequestStatus::Pending->value, LaneRequestStatus::Approved->value])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();
    }

    #[Override]
    public function create(array $attributes): LaneRequest
    {
        return LaneRequest::create($attributes);
    }

    #[Override]
    public function update(LaneRequest $laneRequest, array $attributes): bool
    {
        return $laneRequest->update($attributes);
    }

    #[Override]
    public function deleteByTimetableId(int $timetableId): int
    {
        $deleted = LaneRequest::where('timetable_id', $timetableId)->delete();
        app(NavigationCache::class)->forgetPendingLaneRequests();

        return $deleted;
    }

    #[Override]
    public function countPendingGlobal(): int
    {
        return LaneRequest::whereIn('status', [LaneRequestStatus::Pending->value, LaneRequestStatus::Approved->value])->count();
    }

    #[Override]
    public function countPendingForTimetable(int $timetableId): int
    {
        return LaneRequest::query()
            ->where(function ($query) use ($timetableId): void {
                $query->where('timetable_id', $timetableId)
                    ->orWhereHas('timetableLane', fn ($lq) => $lq->where('timetable_id', $timetableId));
            })
            ->whereIn('status', [LaneRequestStatus::Pending->value, LaneRequestStatus::Approved->value])
            ->count();
    }

    #[Override]
    public function getRecentPendingGlobal(int $limit = 8): Collection
    {
        return LaneRequest::with(['timetable', 'timetableLane.lane', 'requestedByStaff'])
            ->whereIn('status', [LaneRequestStatus::Pending->value, LaneRequestStatus::Approved->value])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
