<?php

namespace App\Repositories\Eloquent;

use App\Enums\ScheduleCategory;
use App\Models\Schedule;
use App\Models\Timetable;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Support\TableQueryOptions;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Override;

class ScheduleRepository implements ScheduleRepositoryInterface
{
    #[Override]
    public function paginateFiltered(
        ?string $category = null,
        ?string $status = null,
        ?string $search = null,
        ?int $staffId = null,
        ?string $tab = null,
        int $perPage = 15,
        ?string $sort = null,
        ?string $direction = null,
    ): LengthAwarePaginator {
        $query = Schedule::with(['assignee', 'creator', 'timetable']);

        if ($tab === 'upcoming') {
            $query->upcoming();
        } elseif ($tab === 'past') {
            $query->past();
        } elseif ($tab === 'all') {
            $query->orderBy('start_date', 'asc')->orderBy('start_time', 'asc');
        } else {
            $query->orderBy('start_date', 'asc')->orderBy('start_time', 'asc');
        }

        if ($category) {
            $query->category($category);
        }

        if ($status) {
            $query->status($status);
        }

        if ($staffId) {
            $query->assignee($staffId);
        }

        if ($search) {
            $query->search($search);
        }

        if ($sort !== null && $sort !== '') {
            $resolved = TableQueryOptions::resolveSort(
                $sort,
                $direction,
                ['start_date', 'title', 'location'],
                'start_date',
                $tab === 'past' ? 'desc' : 'asc',
            );
            $query->reorder($resolved['sort'], $resolved['direction']);
            if ($resolved['sort'] === 'start_date') {
                $query->orderBy('start_time', $resolved['direction']);
            }
            $query->orderBy('id', 'asc');
        }

        return $query->paginate($perPage)->withQueryString();
    }

    #[Override]
    public function getFilteredForPdf(
        ?array $categories = null,
        ?string $status = null,
        ?string $search = null,
        ?int $staffId = null,
        ?string $tab = null
    ): Collection {
        if ($categories !== null && $categories === []) {
            return new Collection;
        }

        $query = Schedule::with(['assignee', 'creator']);

        if ($tab === 'upcoming') {
            $query->upcoming();
        } elseif ($tab === 'past') {
            $query->past();
        } else {
            $query->orderBy('start_date', 'asc')->orderBy('start_time', 'asc');
        }

        if ($categories !== null) {
            $hasTimetable = in_array('timetable', $categories, true);
            $plainCategories = array_values(array_diff($categories, ['timetable']));

            $query->where(function (Builder $q) use ($hasTimetable, $plainCategories): void {
                if ($hasTimetable && $plainCategories !== []) {
                    $q->whereNotNull('timetable_id')
                        ->orWhere(function (Builder $sub) use ($plainCategories): void {
                            $sub->whereNull('timetable_id')
                                ->whereIn('category', $plainCategories);
                        });
                } elseif ($hasTimetable) {
                    $q->whereNotNull('timetable_id');
                } else {
                    $q->whereNull('timetable_id')
                        ->whereIn('category', $plainCategories);
                }
            });
        }

        if ($status) {
            $query->status($status);
        }

        if ($staffId) {
            $query->assignee($staffId);
        }

        if ($search) {
            $query->search($search);
        }

        return $query->get();
    }

    #[Override]
    public function getForMonth(
        int $year,
        int $month,
        ?string $category = null,
        ?string $status = null,
        ?int $staffId = null,
        ?string $search = null
    ): Collection {
        $startOfMonth = sprintf('%04d-%02d-01', $year, $month);
        $endOfMonth = date('Y-m-t', strtotime($startOfMonth));

        $query = Schedule::with(['assignee', 'creator'])
            ->where(function ($q) use ($startOfMonth, $endOfMonth): void {
                $q->whereBetween('start_date', [$startOfMonth, $endOfMonth])
                    ->orWhere(function ($sub) use ($startOfMonth, $endOfMonth): void {
                        $sub->whereNotNull('end_date')
                            ->where('start_date', '<=', $endOfMonth)
                            ->where('end_date', '>=', $startOfMonth);
                    });
            });

        if ($category) {
            $query->category($category);
        }

        if ($status) {
            $query->status($status);
        }

        if ($staffId) {
            $query->assignee($staffId);
        }

        if ($search) {
            $query->search($search);
        }

        return $query->orderBy('start_date')->orderBy('start_time')->get();
    }

    #[Override]
    public function getUpcomingMeetings(int $limit = 3): Collection
    {
        return Schedule::with(['assignee'])
            ->meetings()
            ->upcoming()
            ->limit($limit)
            ->get();
    }

    #[Override]
    public function getUpcomingPermits(int $limit = 3): Collection
    {
        return Schedule::with(['assignee'])
            ->where('category', ScheduleCategory::Permit->value)
            ->upcoming()
            ->limit($limit)
            ->get();
    }

    #[Override]
    public function findNextUpcomingTask(string $todayStr): ?Schedule
    {
        return Schedule::where('start_date', '>=', $todayStr)
            ->where('status', '!=', 'completed')
            ->orderBy('start_date', 'asc')
            ->first();
    }

    #[Override]
    public function countPendingInMonthsAndYear(array $months, int $year): int
    {
        if (empty($months)) {
            return 0;
        }

        return Schedule::where(function ($query) use ($months, $year): void {
            foreach ($months as $m) {
                $monthInt = (int) $m;
                if ($monthInt < 1 || $monthInt > 12) {
                    continue;
                }

                $startOfMonth = sprintf('%04d-%02d-01', $year, $monthInt);
                $nextMonthStart = Carbon::createFromDate($year, $monthInt, 1)->addMonth()->format('Y-m-d');

                $query->orWhere(function ($sub) use ($startOfMonth, $nextMonthStart): void {
                    $sub->where('start_date', '>=', $startOfMonth)
                        ->where('start_date', '<', $nextMonthStart);
                });
            }
        })
            ->where('status', '!=', 'completed')
            ->count();
    }

    #[Override]
    public function getStatusSummary(): array
    {
        $counts = Schedule::query()
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status');

        $planned = (int) ($counts['planned'] ?? 0);
        $inProgress = (int) ($counts['in_progress'] ?? 0);
        $completed = (int) ($counts['completed'] ?? 0);

        return [
            'total' => (int) $counts->sum(),
            'planned' => $planned,
            'in_progress' => $inProgress,
            'completed' => $completed,
        ];
    }

    #[Override]
    public function searchQuick(string $keyword, int $limit = 5): Collection
    {
        return Schedule::with(['assignee', 'timetable'])
            ->search($keyword)
            ->orderBy('start_date', 'desc')
            ->limit($limit)
            ->get();
    }

    #[Override]
    public function create(array $attributes): Schedule
    {
        return Schedule::create($attributes);
    }

    #[Override]
    public function update(Schedule $schedule, array $attributes): bool
    {
        return $schedule->update($attributes);
    }

    #[Override]
    public function delete(Schedule $schedule): bool
    {
        return (bool) $schedule->delete();
    }

    #[Override]
    public function syncForTimetable(Timetable $timetable): Schedule
    {
        $statusMap = [
            'draft' => 'planned',
            'active' => 'in_progress',
            'completed' => 'completed',
        ];

        $targetDate = $timetable->target_date instanceof \DateTimeInterface
            ? $timetable->target_date->format('Y-m-d')
            : (is_string($timetable->target_date) ? substr($timetable->target_date, 0, 10) : null);

        return Schedule::updateOrCreate(
            ['timetable_id' => $timetable->id],
            [
                'title' => $timetable->name,
                'category' => 'operation',
                'start_date' => $targetDate,
                'end_date' => $targetDate,
                'start_time' => $timetable->start_time,
                'end_time' => $timetable->end_time,
                'location' => '会場一帯',
                'status' => $statusMap[$timetable->status] ?? 'planned',
                'description' => $timetable->description,
                'created_by' => $timetable->created_by,
            ]
        );
    }

    #[Override]
    public function deleteForTimetable(int $timetableId): bool
    {
        return (bool) Schedule::where('timetable_id', $timetableId)->delete();
    }
}
