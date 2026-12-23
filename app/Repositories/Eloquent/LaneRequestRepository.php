<?php

namespace App\Repositories\Eloquent;

use App\Enums\LaneRequestStatus;
use App\Enums\LaneRequestType;
use App\Models\LaneRequest;
use App\Repositories\Contracts\LaneRequestRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Override;

class LaneRequestRepository implements LaneRequestRepositoryInterface
{
    #[Override]
    public function getPendingForDate(Carbon|string $date, int $limit = 6): Collection
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : substr($date, 0, 10);

        return LaneRequest::with(['lane', 'requestedByStaff', 'festivalEdition'])
            ->whereDate('target_date', $dateStr)
            ->whereIn('status', [LaneRequestStatus::Pending->value, LaneRequestStatus::Approved->value])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    #[Override]
    public function getPendingStaffingForDate(Carbon|string $date): Collection
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : substr($date, 0, 10);

        return LaneRequest::with(['lane', 'requestedByStaff', 'festivalEdition'])
            ->whereDate('target_date', $dateStr)
            ->where('request_type', LaneRequestType::Staffing->value)
            ->whereIn('status', [LaneRequestStatus::Pending->value, LaneRequestStatus::Approved->value])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();
    }

    #[Override]
    public function getForDateAndLaneIds(Carbon|string $date, array $laneIds): Collection
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $laneIds))));
        if ($cleanIds === []) {
            return new Collection;
        }

        $dateStr = $date instanceof Carbon ? $date->toDateString() : substr($date, 0, 10);

        return LaneRequest::with(['lane', 'requestedByStaff'])
            ->whereDate('target_date', $dateStr)
            ->whereIn('lane_id', $cleanIds)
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
    public function countPendingGlobal(): int
    {
        return LaneRequest::whereIn('status', [LaneRequestStatus::Pending->value, LaneRequestStatus::Approved->value])->count();
    }

    #[Override]
    public function countPendingForDate(Carbon|string $date): int
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : substr($date, 0, 10);

        return LaneRequest::query()
            ->whereDate('target_date', $dateStr)
            ->whereIn('status', [LaneRequestStatus::Pending->value, LaneRequestStatus::Approved->value])
            ->count();
    }

    #[Override]
    public function getRecentPendingGlobal(int $limit = 8): Collection
    {
        return LaneRequest::with(['festivalEdition', 'lane', 'requestedByStaff'])
            ->whereIn('status', [LaneRequestStatus::Pending->value, LaneRequestStatus::Approved->value])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
