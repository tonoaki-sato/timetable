<?php

namespace App\Repositories\Eloquent;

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

        if ($timetable->status === 'active' || ($now->gte($startDateTime) && $now->lte($endDateTime))) {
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
    public function getForNavigation(): Collection
    {
        return $this->getSelectableTimetables();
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
    public function findForDatePrioritizingActive(string $dateStr): ?Timetable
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
    public function findByDate(string $date): ?Timetable
    {
        return Timetable::where('target_date', $date)->first();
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

    #[Override]
    public function findForClone(int $id): ?Timetable
    {
        return Timetable::find($id);
    }
}
