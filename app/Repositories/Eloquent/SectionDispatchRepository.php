<?php

namespace App\Repositories\Eloquent;

use App\Enums\SectionDispatchStatus;
use App\Models\SectionDispatch;
use App\Repositories\Contracts\SectionDispatchRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Override;

class SectionDispatchRepository implements SectionDispatchRepositoryInterface
{
    #[Override]
    public function getForDate(Carbon|string $date): Collection
    {
        return SectionDispatch::with([
            'sourceSection',
            'targetSection',
            'targetTaskGroup',
            'staff',
            'sectionRequest',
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
        return SectionDispatch::with([
            'sourceSection',
            'targetSection',
            'targetTaskGroup',
            'staff',
            'sectionRequest',
        ])
            ->forDate($date)
            ->active()
            ->orderByDesc('dispatched_at')
            ->orderByDesc('id')
            ->get();
    }

    #[Override]
    public function findActiveForStaffOnDate(Carbon|string $date, int $staffId): ?SectionDispatch
    {
        return SectionDispatch::query()
            ->forDate($date)
            ->where('staff_id', $staffId)
            ->active()
            ->first();
    }

    #[Override]
    public function hasActiveForStaffInEdition(int $festivalEditionId, int $staffId, ?int $sourceSectionId = null): bool
    {
        $query = SectionDispatch::query()
            ->where('festival_edition_id', $festivalEditionId)
            ->where('staff_id', $staffId)
            ->active();

        if ($sourceSectionId !== null) {
            $query->where('source_section_id', $sourceSectionId);
        }

        return $query->exists();
    }

    #[Override]
    public function getActiveDispatchedStaffIdsForDate(Carbon|string $date): array
    {
        return SectionDispatch::query()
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
        return SectionDispatch::query()
            ->forDate($date)
            ->active()
            ->count();
    }

    #[Override]
    public function create(array $attributes): SectionDispatch
    {
        return SectionDispatch::create($attributes);
    }

    #[Override]
    public function markReturned(SectionDispatch $dispatch, Carbon $returnedAt): bool
    {
        return $dispatch->update([
            'status' => SectionDispatchStatus::Returned->value,
            'returned_at' => $returnedAt,
        ]);
    }
}
