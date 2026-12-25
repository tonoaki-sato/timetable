<?php

namespace App\Repositories\Eloquent;

use App\Enums\TimetableStatus;
use App\Models\Timetable;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Support\NavigationCache;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Override;

class TimetableRepository implements TimetableRepositoryInterface
{
    #[Override]
    public function findById(int $id): ?Timetable
    {
        return Timetable::find($id);
    }

    #[Override]
    public function findOrFail(int $id): Timetable
    {
        return Timetable::findOrFail($id);
    }

    #[Override]
    public function findFirstActiveOrEarliest(?Carbon $now = null): ?Timetable
    {
        $selectable = $this->getSelectableTimetables();

        if ($selectable->isEmpty()) {
            return Timetable::orderBy('target_date', 'desc')->first()
                ?? Timetable::orderBy('target_date', 'asc')->first();
        }

        $now ??= Carbon::now();

        return $selectable->sortBy(function (Timetable $t) use ($now): int {
            return $this->calculateTimeDistanceToNow($t, $now);
        })->first();
    }

    #[Override]
    public function getSelectableTimetables(): Collection
    {
        return app(NavigationCache::class)->getNavTimetables(function (): Collection {
            return Timetable::whereDate('target_date', '>=', Carbon::now()->toDateString())
                ->orderBy('target_date', 'asc')
                ->orderBy('start_time', 'asc')
                ->get();
        });
    }

    #[Override]
    public function getCompletedTimetables(): Collection
    {
        return app(NavigationCache::class)->getCompletedTimetables(function (): Collection {
            return Timetable::whereDate('target_date', '<', Carbon::now()->toDateString())
                ->orderBy('target_date', 'desc')
                ->orderBy('start_time', 'desc')
                ->get();
        });
    }

    /**
     * 運行情報と現在日時との時間差（距離・秒数）を算出
     */
    protected function calculateTimeDistanceToNow(Timetable $timetable, Carbon $now): int
    {
        $targetDateStr = $timetable->target_date?->format('Y-m-d') ?? (string) $timetable->target_date;
        $startDateTime = Carbon::parse($targetDateStr.' '.$timetable->start_time);
        $endDateTime = Carbon::parse($targetDateStr.' '.$timetable->end_time);

        if ($timetable->status === TimetableStatus::Active->value || ($now->gte($startDateTime) && $now->lte($endDateTime))) {
            return 0;
        }

        return min(
            abs($now->diffInSeconds($startDateTime, false)),
            abs($now->diffInSeconds($endDateTime, false))
        );
    }

    #[Override]
    public function getAll(): Collection
    {
        return Timetable::orderBy('target_date', 'asc')
            ->get();
    }

    #[Override]
    public function getFiltered(?string $status = null): Collection
    {
        $query = Timetable::query()
            ->with('festivalEdition')
            ->orderBy('target_date', 'asc');

        if ($status) {
            $query->status($status);
        }

        return $query->get();
    }

    #[Override]
    public function findEarliestForDate(string $dateStr): ?Timetable
    {
        $nextDayStr = Carbon::parse($dateStr)->addDay()->format('Y-m-d');

        return Timetable::where('target_date', '>=', $dateStr)
            ->where('target_date', '<', $nextDayStr)
            ->orderBy('id')
            ->first();
    }

    #[Override]
    public function findWithDetails(int $id): ?Timetable
    {
        return Timetable::with([
            'creator',
            'festivalEdition',
        ])->find($id);
    }

    #[Override]
    public function create(array $attributes): Timetable
    {
        return Timetable::create($attributes);
    }

    #[Override]
    public function update(Timetable $timetable, array $attributes): bool
    {
        return $timetable->update($attributes);
    }

    #[Override]
    public function getUpcomingForEditionsOrDates(string $fromDate, array $editionIds, array $targetDates): Collection
    {
        return Timetable::query()
            ->whereDate('target_date', '>=', $fromDate)
            ->where(function ($query) use ($editionIds, $targetDates): void {
                if ($editionIds !== []) {
                    $query->orWhereIn('festival_edition_id', $editionIds);
                }
                if ($targetDates !== []) {
                    $query->orWhereIn('target_date', $targetDates);
                }
                if ($editionIds === [] && $targetDates === []) {
                    $query->whereRaw('1 = 0');
                }
            })
            ->orderBy('target_date')
            ->orderBy('id')
            ->get();
    }

    #[Override]
    public function getEditionDayNumber(Timetable $timetable): ?int
    {
        if ($timetable->festival_edition_id === null) {
            return null;
        }

        $orderedIds = Timetable::query()
            ->where('festival_edition_id', $timetable->festival_edition_id)
            ->orderBy('target_date')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $index = array_search((int) $timetable->id, array_map('intval', $orderedIds), true);

        return $index === false ? null : ($index + 1);
    }

    #[Override]
    public function delete(Timetable $timetable): bool
    {
        return DB::transaction(function () use ($timetable): bool {
            $deleted = (bool) $timetable->delete();

            $cache = app(NavigationCache::class);
            $cache->forgetTimetables();
            $cache->forgetPendingSectionRequests();

            return $deleted;
        });
    }
}
