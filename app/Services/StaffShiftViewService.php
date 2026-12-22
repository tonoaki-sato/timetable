<?php

namespace App\Services;

use App\DTOs\Staff\MyShiftLaneFilterOptionDTO;
use App\DTOs\Staff\MyShiftTimetableOptionDTO;
use App\DTOs\Staff\MyShiftViewDataDTO;
use App\Models\Staff;
use App\Models\Task;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableLaneDispatch;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Collection as SupportCollection;

class StaffShiftViewService
{
    public function __construct(
        protected StaffRepositoryInterface $staffRepository,
        protected ?TaskRepositoryInterface $taskRepository = null,
    ) {
        $this->taskRepository ??= app(TaskRepositoryInterface::class);
    }

    /**
     * 現場マイタイムテーブル画面表示用データを構築（所属班＋本部一時応援派遣ベース、日時×lane_id 疎結合）
     */
    public function getMyShiftViewData(Staff $staff, ?string $timetableFilter = null): MyShiftViewDataDTO
    {
        $allLedLanes = $this->staffRepository->loadShiftRelationsAndGetLedTimetableLanes($staff)
            ->filter(fn (TimetableLane $lane): bool => $lane->timetable !== null && ! $lane->timetable->isCompleted())
            ->values();

        $allFixedLanes = $staff->fixedTimetableLanes
            ->filter(fn (TimetableLane $lane): bool => $lane->timetable !== null && ! $lane->timetable->isCompleted())
            ->values();

        $allActiveDispatches = $staff->laneDispatches
            ->filter(fn (TimetableLaneDispatch $d): bool => $d->isDispatched()
                && $d->targetTimetableLane !== null
                && $d->targetTimetableLane->timetable !== null
                && ! $d->targetTimetableLane->timetable->isCompleted())
            ->values();

        $allAffiliatedLanes = $this->mergeUniqueLanes($allLedLanes, $allFixedLanes, $allActiveDispatches);

        // 班長配下子班も含めた全対象班の (target_date, lane_id) から最小クエリで一括取得
        $allRelevantLanes = collect();
        foreach ($allAffiliatedLanes as $lane) {
            $allRelevantLanes->put($lane->id, $lane);
        }
        foreach ($allLedLanes as $ledLane) {
            foreach ($ledLane->childTimetableLanes as $childLane) {
                if (! $childLane->relationLoaded('timetable') && $ledLane->timetable) {
                    $childLane->setRelation('timetable', $ledLane->timetable);
                }
                $allRelevantLanes->put($childLane->id, $childLane);
            }
        }

        $tasksByTimetableLaneId = $this->loadTasksByTimetableLane($allRelevantLanes->values());

        $allTasks = $this->collectSortedTasksForLanes($allAffiliatedLanes, $tasksByTimetableLaneId);

        $timetables = $this->collectSortedTimetablesForShift($allAffiliatedLanes);

        $showAllTimetables = $timetableFilter === 'all' && $timetables->isNotEmpty();
        $activeTimetable = $showAllTimetables
            ? null
            : $this->resolveSelectedTimetable($timetables, $timetableFilter);

        $canOperateActiveTimetable = ! $showAllTimetables
            && $activeTimetable !== null
            && $activeTimetable->canOperateOnMyShift();
        $isBeforeOperationDayActiveTimetable = ! $showAllTimetables
            && $activeTimetable !== null
            && ! $activeTimetable->canOperateOnMyShift();
        $allTimetablesReadOnly = $timetables->isNotEmpty()
            && $timetables->every(fn (Timetable $t): bool => ! $t->canOperateOnMyShift());

        $timetableFilterValue = $showAllTimetables
            ? 'all'
            : ($activeTimetable ? (string) $activeTimetable->id : 'all');

        $timetableOptions = $this->buildTimetableOptions(
            $timetables,
            $allTasks,
            $allLedLanes,
            $activeTimetable?->id
        );

        $affiliatedLanes = $this->filterByTimetable($allAffiliatedLanes, $activeTimetable, $showAllTimetables);
        $activeDispatches = $this->filterDispatchesByTimetable($allActiveDispatches, $activeTimetable, $showAllTimetables);
        $tasks = $this->filterTasksByTimetable($allTasks, $activeTimetable, $showAllTimetables);
        $ledLanes = $this->filterByTimetable($allLedLanes, $activeTimetable, $showAllTimetables);

        $resolvedTasks = $this->resolveNowAndNextTasks($tasks);
        $groupedTasks = $tasks->groupBy(function (Task $task): string {
            $timetable = $task->getAttribute('context_timetable');
            if ($timetable instanceof Timetable && $timetable->target_date) {
                $weekday = $timetable->presenter()->weekdayLabel();

                return $timetable->target_date->format('Y年n月j日').($weekday !== '' ? "（{$weekday}）" : '');
            }

            if ($task->start_at) {
                return $task->presenter()->dateLabel();
            }

            return '日付未設定';
        });
        $laneFilters = $this->buildLaneFilters($tasks, $affiliatedLanes);

        $pendingRequestIds = [];
        foreach ($ledLanes as $lane) {
            foreach ($lane->laneRequests->where('status', 'pending') as $req) {
                $pendingRequestIds[(int) $req->id] = true;
            }
            foreach ($lane->childTimetableLanes as $childLane) {
                foreach ($childLane->laneRequests->where('status', 'pending') as $childReq) {
                    $pendingRequestIds[(int) $childReq->id] = true;
                }
            }
        }
        $pendingLeaderRequestCount = count($pendingRequestIds);

        return new MyShiftViewDataDTO(
            staff: $staff,
            timetableOptions: $timetableOptions,
            activeTimetable: $activeTimetable,
            canOperateActiveTimetable: $canOperateActiveTimetable,
            isBeforeOperationDayActiveTimetable: $isBeforeOperationDayActiveTimetable,
            allTimetablesReadOnly: $allTimetablesReadOnly,
            showAllTimetables: $showAllTimetables,
            timetableFilterValue: $timetableFilterValue,
            affiliatedLanes: $affiliatedLanes,
            activeDispatches: $activeDispatches,
            tasks: $tasks,
            groupedTasks: $groupedTasks,
            laneFilters: $laneFilters,
            currentTask: $resolvedTasks['current_task'],
            nextTask: $resolvedTasks['next_task'],
            ledLanes: $ledLanes,
            totalTaskCount: $tasks->count(),
            pendingLeaderRequestCount: $pendingLeaderRequestCount,
            tasksByTimetableLaneId: $tasksByTimetableLaneId,
        );
    }

    /**
     * 所属班・応援先班のタスク一覧から現在日時に基づく Now & Next タスクを判定
     *
     * @param  iterable<Task>  $tasks
     * @return array{
     *     current_task: ?Task,
     *     next_task: ?Task
     * }
     */
    public function resolveNowAndNextTasks(iterable $tasks, ?Carbon $now = null): array
    {
        $now = $now ?? now();

        $currentTask = null;
        $nextTask = null;

        foreach ($tasks as $task) {
            if (! $task->start_at || ! $task->end_at) {
                continue;
            }

            $isMatchNow = $task->start_at->equalTo($task->end_at)
                ? $task->start_at->equalTo($now)
                : ($task->start_at->lte($now) && $now->lt($task->end_at));

            if ($isMatchNow) {
                if (! $currentTask) {
                    $currentTask = $task;
                }
            } elseif ($task->start_at->gt($now)) {
                if (! $nextTask) {
                    $nextTask = $task;
                }
            }
        }

        return [
            'current_task' => $currentTask,
            'next_task' => $nextTask,
        ];
    }

    /**
     * 対象 TimetableLane 集合の (target_date, lane_id) に合致するタスクを一括取得
     *
     * @param  SupportCollection<int, TimetableLane>  $lanes
     * @return array<int, SupportCollection<int, Task>>
     */
    protected function loadTasksByTimetableLane(SupportCollection $lanes): array
    {
        $map = [];
        $validLanes = $lanes->filter(fn (TimetableLane $l): bool => $l->timetable?->target_date !== null);
        if ($validLanes->isEmpty()) {
            return $map;
        }

        $minDate = $validLanes->min(fn (TimetableLane $l): string => $l->timetable->target_date->toDateString());
        $maxDate = $validLanes->max(fn (TimetableLane $l): string => $l->timetable->target_date->toDateString());
        $laneIds = $validLanes->pluck('lane_id')->unique()->map(fn ($id): int => (int) $id)->values()->all();

        $allCandidates = $this->taskRepository->getOverlappingDateRange(
            Carbon::parse((string) $minDate)->startOfDay(),
            Carbon::parse((string) $maxDate)->addDay()->startOfDay(),
            $laneIds
        );

        foreach ($validLanes as $tl) {
            $dStart = $tl->timetable->target_date->copy()->startOfDay();
            $dEnd = $dStart->copy()->addDay();

            $map[(int) $tl->id] = $allCandidates
                ->filter(function (Task $task) use ($tl, $dStart, $dEnd): bool {
                    if ($task->taskGroup?->lane_id === null || (int) $task->taskGroup->lane_id !== (int) $tl->lane_id) {
                        return false;
                    }
                    if (! $task->start_at || ! $task->end_at) {
                        return false;
                    }
                    if ($task->start_at->equalTo($task->end_at)) {
                        return $task->start_at->gte($dStart) && $task->start_at->lt($dEnd);
                    }

                    return $task->start_at->lt($dEnd) && $task->end_at->gt($dStart);
                })
                ->sortBy([
                    fn (Task $a, Task $b): int => ($a->start_at?->getTimestamp() ?? 0) <=> ($b->start_at?->getTimestamp() ?? 0),
                    fn (Task $a, Task $b): int => ($a->end_at?->getTimestamp() ?? 0) <=> ($b->end_at?->getTimestamp() ?? 0),
                    fn (Task $a, Task $b): int => $a->id <=> $b->id,
                ])
                ->values();
        }

        return $map;
    }

    /**
     * @param  SupportCollection<int, TimetableLane>  $ledLanes
     * @param  SupportCollection<int, TimetableLane>  $fixedLanes
     * @param  SupportCollection<int, TimetableLaneDispatch>  $dispatches
     * @return SupportCollection<int, TimetableLane>
     */
    protected function mergeUniqueLanes(
        SupportCollection $ledLanes,
        SupportCollection $fixedLanes,
        SupportCollection $dispatches,
    ): SupportCollection {
        /** @var SupportCollection<int, TimetableLane> $byId */
        $byId = collect();

        foreach ([$ledLanes, $fixedLanes] as $collection) {
            foreach ($collection as $lane) {
                if (! $byId->has($lane->id)) {
                    $byId->put($lane->id, $lane);
                }
            }
        }

        foreach ($dispatches as $dispatch) {
            $targetLane = $dispatch->targetTimetableLane;
            if ($targetLane && ! $byId->has($targetLane->id)) {
                $byId->put($targetLane->id, $targetLane);
            }
        }

        return $byId->sortBy([
            fn (TimetableLane $a, TimetableLane $b): int => ($a->timetable?->target_date?->format('Y-m-d') ?? '9999-12-31')
                <=> ($b->timetable?->target_date?->format('Y-m-d') ?? '9999-12-31'),
            fn (TimetableLane $a, TimetableLane $b): int => (int) $a->display_order <=> (int) $b->display_order,
            fn (TimetableLane $a, TimetableLane $b): int => (int) $a->id <=> (int) $b->id,
        ])->values();
    }

    /**
     * 所属班に紐づく全タスクを重複排除して時系列ソート（表示コンテキスト属性を付与）
     *
     * @param  SupportCollection<int, TimetableLane>  $lanes
     * @param  array<int, SupportCollection<int, Task>>  $tasksByTimetableLaneId
     * @return SupportCollection<int, Task>
     */
    protected function collectSortedTasksForLanes(SupportCollection $lanes, array $tasksByTimetableLaneId): SupportCollection
    {
        /** @var SupportCollection<string, Task> $entries */
        $entries = collect();

        foreach ($lanes as $lane) {
            $laneTasks = $tasksByTimetableLaneId[(int) $lane->id] ?? collect();
            foreach ($laneTasks as $task) {
                $key = "{$lane->timetable_id}-{$task->id}";
                if (! $entries->has($key)) {
                    $cloned = clone $task;
                    $cloned->setAttribute('context_timetable_id', (int) $lane->timetable_id);
                    $cloned->setAttribute('context_timetable_lane_id', (int) $lane->id);
                    $cloned->setAttribute('context_timetable', $lane->timetable);
                    $cloned->setAttribute('context_timetable_lane', $lane);
                    $entries->put($key, $cloned);
                }
            }
        }

        return $entries->sortBy([
            fn (Task $a, Task $b): int => ($a->start_at?->getTimestamp() ?? 0) <=> ($b->start_at?->getTimestamp() ?? 0),
            fn (Task $a, Task $b): int => ($a->end_at?->getTimestamp() ?? 0) <=> ($b->end_at?->getTimestamp() ?? 0),
            fn (Task $a, Task $b): int => $a->id <=> $b->id,
        ])->values();
    }

    /**
     * @param  SupportCollection<int, TimetableLane>  $lanes
     * @return SupportCollection<int, Timetable>
     */
    protected function collectSortedTimetablesForShift(SupportCollection $lanes): SupportCollection
    {
        /** @var SupportCollection<int, Timetable> $byId */
        $byId = collect();

        foreach ($lanes as $lane) {
            $timetable = $lane->timetable;
            if ($timetable && ! $timetable->isCompleted() && ! $byId->has($timetable->id)) {
                $byId->put($timetable->id, $timetable);
            }
        }

        return $byId->sortBy([
            fn (Timetable $a, Timetable $b): int => ($a->target_date?->format('Y-m-d') ?? '9999-12-31')
                <=> ($b->target_date?->format('Y-m-d') ?? '9999-12-31'),
            fn (Timetable $a, Timetable $b): int => $a->id <=> $b->id,
        ])->values();
    }

    /**
     * @param  SupportCollection<int, Timetable>  $timetables
     */
    protected function resolveSelectedTimetable(SupportCollection $timetables, ?string $timetableFilter): ?Timetable
    {
        if ($timetables->isEmpty()) {
            return null;
        }

        if ($timetableFilter !== null && ctype_digit($timetableFilter)) {
            $matched = $timetables->firstWhere('id', (int) $timetableFilter);
            if ($matched) {
                return $matched;
            }
        }

        $todayDate = now()->format('Y-m-d');

        $todayMatch = $timetables->first(
            fn (Timetable $t): bool => $t->target_date?->format('Y-m-d') === $todayDate
        );
        if ($todayMatch) {
            return $todayMatch;
        }

        $futureMatch = $timetables->first(
            fn (Timetable $t): bool => $t->target_date !== null && $t->target_date->format('Y-m-d') > $todayDate
        );
        if ($futureMatch) {
            return $futureMatch;
        }

        return $timetables->last(
            fn (Timetable $t): bool => $t->target_date !== null && $t->target_date->format('Y-m-d') < $todayDate
        ) ?? $timetables->first();
    }

    /**
     * @param  SupportCollection<int, Timetable>  $timetables
     * @param  SupportCollection<int, Task>  $allTasks
     * @param  SupportCollection<int, TimetableLane>  $allLedLanes
     * @return SupportCollection<int, MyShiftTimetableOptionDTO>
     */
    protected function buildTimetableOptions(
        SupportCollection $timetables,
        SupportCollection $allTasks,
        SupportCollection $allLedLanes,
        ?int $selectedTimetableId
    ): SupportCollection {
        $todayDate = now()->format('Y-m-d');

        $taskCounts = $allTasks
            ->groupBy(fn (Task $t): int => (int) ($t->getAttribute('context_timetable_id') ?? 0))
            ->map->count();

        $ledLaneCounts = $allLedLanes
            ->groupBy(fn (TimetableLane $lane): int => (int) $lane->timetable_id)
            ->map->count();

        return $timetables->map(function (Timetable $timetable) use (
            $todayDate,
            $taskCounts,
            $ledLaneCounts,
            $selectedTimetableId
        ): MyShiftTimetableOptionDTO {
            $dateStr = $timetable->target_date?->format('Y-m-d');
            [$temporalStatus, $temporalLabel] = match (true) {
                $dateStr === null => ['unset', '未定'],
                $dateStr === $todayDate => ['today', '本日'],
                $dateStr > $todayDate => ['future', '予定'],
                default => ['past', '過去'],
            };

            $weekday = $timetable->presenter()->weekdayLabel();
            $dateLabel = $timetable->target_date
                ? $timetable->target_date->format('Y年n月j日').($weekday !== '' ? "（{$weekday}）" : '')
                : '日付未設定';
            $shortDateLabel = $timetable->target_date
                ? $timetable->target_date->format('n/j').($weekday !== '' ? "({$weekday})" : '')
                : '未定';

            return new MyShiftTimetableOptionDTO(
                id: $timetable->id,
                name: $timetable->name,
                dateLabel: $dateLabel,
                shortDateLabel: $shortDateLabel,
                weekdayLabel: $weekday,
                temporalStatus: $temporalStatus,
                temporalLabel: $temporalLabel,
                taskCount: (int) ($taskCounts->get($timetable->id) ?? 0),
                ledLaneCount: (int) ($ledLaneCounts->get($timetable->id) ?? 0),
                isSelected: $selectedTimetableId === $timetable->id,
            );
        })->values();
    }

    /**
     * @param  SupportCollection<int, TimetableLane>  $lanes
     * @return SupportCollection<int, TimetableLane>
     */
    protected function filterByTimetable(
        SupportCollection $lanes,
        ?Timetable $activeTimetable,
        bool $showAllTimetables
    ): SupportCollection {
        if ($showAllTimetables || ! $activeTimetable) {
            return $lanes;
        }

        return $lanes
            ->filter(fn (TimetableLane $lane): bool => (int) $lane->timetable_id === $activeTimetable->id)
            ->values();
    }

    /**
     * @param  SupportCollection<int, TimetableLaneDispatch>  $dispatches
     * @return SupportCollection<int, TimetableLaneDispatch>
     */
    protected function filterDispatchesByTimetable(
        SupportCollection $dispatches,
        ?Timetable $activeTimetable,
        bool $showAllTimetables
    ): SupportCollection {
        if ($showAllTimetables || ! $activeTimetable) {
            return $dispatches;
        }

        return $dispatches
            ->filter(fn (TimetableLaneDispatch $d): bool => (int) $d->timetable_id === $activeTimetable->id)
            ->values();
    }

    /**
     * @param  SupportCollection<int, Task>  $tasks
     * @return SupportCollection<int, Task>
     */
    protected function filterTasksByTimetable(
        SupportCollection $tasks,
        ?Timetable $activeTimetable,
        bool $showAllTimetables
    ): SupportCollection {
        if ($showAllTimetables || ! $activeTimetable) {
            return $tasks;
        }

        return $tasks
            ->filter(fn (Task $t): bool => (int) ($t->getAttribute('context_timetable_id') ?? 0) === $activeTimetable->id)
            ->values();
    }

    /**
     * @param  SupportCollection<int, Task>  $tasks
     * @param  SupportCollection<int, TimetableLane>  $affiliatedLanes
     * @return SupportCollection<int, MyShiftLaneFilterOptionDTO>
     */
    protected function buildLaneFilters(SupportCollection $tasks, SupportCollection $affiliatedLanes): SupportCollection
    {
        $laneMeta = [];
        $laneLookup = $affiliatedLanes->keyBy('id');

        foreach ($tasks as $task) {
            $tlId = (int) ($task->getAttribute('context_timetable_lane_id') ?? 0);
            $lane = $task->getAttribute('context_timetable_lane') ?? $laneLookup->get($tlId);
            if (! $lane instanceof TimetableLane) {
                continue;
            }

            if (! isset($laneMeta[$lane->id])) {
                $laneMeta[$lane->id] = [
                    'lane' => $lane,
                    'count' => 0,
                ];
            }
            $laneMeta[$lane->id]['count']++;
        }

        return collect($laneMeta)
            ->sortBy(fn (array $item): int => (int) $item['lane']->display_order)
            ->map(fn (array $item): MyShiftLaneFilterOptionDTO => new MyShiftLaneFilterOptionDTO(
                id: $item['lane']->id,
                name: $item['lane']->name,
                icon: $item['lane']->icon ?: '📋',
                taskCount: $item['count'],
            ))
            ->values();
    }
}
