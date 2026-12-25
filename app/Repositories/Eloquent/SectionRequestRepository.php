<?php

namespace App\Repositories\Eloquent;

use App\Enums\SectionRequestStatus;
use App\Enums\SectionRequestType;
use App\Models\SectionRequest;
use App\Repositories\Contracts\SectionRequestRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Override;

class SectionRequestRepository implements SectionRequestRepositoryInterface
{
    #[Override]
    public function getPendingForDate(Carbon|string $date, int $limit = 6): Collection
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : substr($date, 0, 10);

        return SectionRequest::with(['section', 'requestedByStaff', 'festivalEdition'])
            ->whereDate('target_date', $dateStr)
            ->whereIn('status', [SectionRequestStatus::Pending->value, SectionRequestStatus::Approved->value])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    #[Override]
    public function getPendingStaffingForDate(Carbon|string $date): Collection
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : substr($date, 0, 10);

        return SectionRequest::with(['section', 'requestedByStaff', 'festivalEdition'])
            ->whereDate('target_date', $dateStr)
            ->where('request_type', SectionRequestType::Staffing->value)
            ->whereIn('status', [SectionRequestStatus::Pending->value, SectionRequestStatus::Approved->value])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->get();
    }

    #[Override]
    public function getForDateAndSectionIds(Carbon|string $date, array $sectionIds): Collection
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $sectionIds))));
        if ($cleanIds === []) {
            return new Collection;
        }

        $dateStr = $date instanceof Carbon ? $date->toDateString() : substr($date, 0, 10);

        return SectionRequest::with(['section', 'requestedByStaff'])
            ->whereDate('target_date', $dateStr)
            ->whereIn('section_id', $cleanIds)
            ->orderByDesc('id')
            ->get();
    }

    #[Override]
    public function findById(int $id): ?SectionRequest
    {
        return SectionRequest::find($id);
    }

    #[Override]
    public function create(array $attributes): SectionRequest
    {
        return SectionRequest::create($attributes);
    }

    #[Override]
    public function update(SectionRequest $sectionRequest, array $attributes): bool
    {
        return $sectionRequest->update($attributes);
    }

    #[Override]
    public function countPendingGlobal(): int
    {
        return SectionRequest::whereIn('status', [SectionRequestStatus::Pending->value, SectionRequestStatus::Approved->value])->count();
    }

    #[Override]
    public function countPendingForDate(Carbon|string $date): int
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : substr($date, 0, 10);

        return SectionRequest::query()
            ->whereDate('target_date', $dateStr)
            ->whereIn('status', [SectionRequestStatus::Pending->value, SectionRequestStatus::Approved->value])
            ->count();
    }

    #[Override]
    public function getRecentPendingGlobal(int $limit = 8): Collection
    {
        return SectionRequest::with(['festivalEdition', 'section', 'requestedByStaff'])
            ->whereIn('status', [SectionRequestStatus::Pending->value, SectionRequestStatus::Approved->value])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
