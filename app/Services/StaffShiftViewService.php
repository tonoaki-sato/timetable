<?php

namespace App\Services;

use App\DTOs\Staff\MyShiftLaneFilterOptionDTO;
use App\DTOs\Staff\MyShiftTimetableOptionDTO;
use App\DTOs\Staff\MyShiftViewDataDTO;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableLaneDispatch;
use App\Models\TimetableTask;
use App\Repositories\Contracts\StaffRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Collection as SupportCollection;

class StaffShiftViewService
{
    public function __construct(
        protected StaffRepositoryInterface $staffRepository,
    ) {}

    /**
     * 現場マイタイムテーブル画面表示用データを構築（所属班＋本部一時応援派遣ベース）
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
        $allTasks = $this->collectSortedTasksForLanes($allAffiliatedLanes);

        $timetables = $this->collectSortedTimetablesForShift($allAffiliatedLanes);

        $showAllTimetables = $timetableFilter === 'all' && $timetables->isNotEmpty();
        $activeTimetable = $showAllTimetables
            ? null
            : $this->resolveSelectedTimetable($timetables, $timetableFilter);

        $canOperateActiveTimetable = ! $showAllTimetables
            && $activeTimetable !== null
            && $activeTimetable->canOperateOnMyShift();
        $canCheckInActiveTimetable = $canOperateActiveTimetable;
        $isBeforeOperationDayActiveTimetable = ! $showAllTimetables
            && $activeTimetable !== null
            && ! $activeTimetable->canOperateOnMyShift();
        $allTimetablesReadOnly = $timetables->isNotEmpty()
            && $timetables->every(fn (Timetable $t): bool => ! $t->canOperateOnMyShift());
        $activeTimetableCheckIn = $canCheckInActiveTimetable
            ? $staff->checkInForTimetable($activeTimetable->id)
            : null;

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
        $groupedTasks = $tasks->groupBy(function (TimetableTask $task): string {
            $timetable = $task->timetableLane?->timetable ?? $task->timetable;
            if (! $timetable || ! $timetable->target_date) {
                return '日付未設定';
            }
            $weekday = $timetable->presenter()->weekdayLabel();

            return $timetable->target_date->format('Y年n月j日').($weekday !== '' ? "（{$weekday}）" : '');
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
            activeTimetableCheckIn: $activeTimetableCheckIn,
            canCheckInActiveTimetable: $canCheckInActiveTimetable,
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
        );
    }

    /**
     * 所属班・応援先班のタスク一覧から現在時刻に基づく Now & Next タスクを判定
     *
     * @param  iterable<TimetableTask>  $tasks
     * @return array{
     *     current_task: ?TimetableTask,
     *     next_task: ?TimetableTask
     * }
     */
    public function resolveNowAndNextTasks(iterable $tasks, ?Carbon $now = null): array
    {
        $now = $now ?? now();
        $todayDate = $now->format('Y-m-d');
        $currentTime = $now->format('H:i:s');

        $currentTask = null;
        $nextTask = null;

        foreach ($tasks as $task) {
            $timetable = $task->timetableLane?->timetable ?? $task->timetable;
            if (! $timetable) {
                continue;
            }

            $taskDate = $timetable->target_date?->format('Y-m-d');

            if ($taskDate === $todayDate) {
                $isMatchNow = ($task->start_time === $task->end_time)
                    ? ($task->start_time <= $currentTime && $currentTime <= $task->end_time)
                    : ($task->start_time <= $currentTime && $currentTime < $task->end_time);

                if ($isMatchNow) {
                    if (! $currentTask) {
                        $currentTask = $task;
                    }
                } elseif ($task->start_time > $currentTime) {
                    if (! $nextTask) {
                        $nextTask = $task;
                    }
                }
            } elseif ($taskDate > $todayDate && ! $currentTask && ! $nextTask) {
                $nextTask = $task;
            }
        }

        return [
            'current_task' => $currentTask,
            'next_task' => $nextTask,
        ];
    }

    /**
     * 班長・固定所属・一時応援先の班を重複排除して整列
     *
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
     * 所属班に紐づく全タスクを重複排除して時系列ソート
     *
     * @param  SupportCollection<int, TimetableLane>  $lanes
     * @return SupportCollection<int, TimetableTask>
     */
    protected function collectSortedTasksForLanes(SupportCollection $lanes): SupportCollection
    {
        /** @var SupportCollection<int, TimetableTask> $tasksById */
        $tasksById = collect();

        foreach ($lanes as $lane) {
            foreach ($lane->tasks as $task) {
                if (! $task->relationLoaded('timetableLane')) {
                    $task->setRelation('timetableLane', $lane);
                } elseif ($task->timetableLane && ! $task->timetableLane->relationLoaded('timetable') && $lane->timetable) {
                    $task->timetableLane->setRelation('timetable', $lane->timetable);
                }

                if (! $tasksById->has($task->id)) {
                    $tasksById->put($task->id, $task);
                }
            }
        }

        return $tasksById->sortBy([
            fn (TimetableTask $a, TimetableTask $b): int => ($a->timetableLane?->timetable?->target_date?->format('Y-m-d') ?? '9999-12-31')
                <=> ($b->timetableLane?->timetable?->target_date?->format('Y-m-d') ?? '9999-12-31'),
            fn (TimetableTask $a, TimetableTask $b): int => strcmp((string) $a->start_time, (string) $b->start_time),
            fn (TimetableTask $a, TimetableTask $b): int => strcmp((string) $a->end_time, (string) $b->end_time),
            fn (TimetableTask $a, TimetableTask $b): int => (int) $a->id <=> (int) $b->id,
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
     * 表示対象の運行日を決定（指定ID優先、未指定時は 本日 > 直近未来 > 直近過去）
     *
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

        $pastMatch = $timetables->last(
            fn (Timetable $t): bool => $t->target_date !== null && $t->target_date->format('Y-m-d') < $todayDate
        );

        return $pastMatch ?? $timetables->first();
    }

    /**
     * 運行日スイッチャー用の選択肢DTOリストを構築
     *
     * @param  SupportCollection<int, Timetable>  $timetables
     * @param  SupportCollection<int, TimetableTask>  $allTasks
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
            ->groupBy(fn (TimetableTask $t): int => (int) $t->timetable_id)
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
     * @param  SupportCollection<int, TimetableTask>  $tasks
     * @return SupportCollection<int, TimetableTask>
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
            ->filter(fn (TimetableTask $t): bool => (int) $t->timetable_id === $activeTimetable->id)
            ->values();
    }

    /**
     * 表示中タスクから担当班フィルター選択肢一覧を抽出
     *
     * @param  SupportCollection<int, TimetableTask>  $tasks
     * @param  SupportCollection<int, TimetableLane>  $affiliatedLanes
     * @return SupportCollection<int, MyShiftLaneFilterOptionDTO>
     */
    protected function buildLaneFilters(SupportCollection $tasks, SupportCollection $affiliatedLanes): SupportCollection
    {
        $laneMeta = [];
        $laneLookup = $affiliatedLanes->keyBy('id');

        foreach ($tasks as $task) {
            $lane = $task->timetableLane ?? $laneLookup->get($task->timetable_lane_id);
            if (! $lane) {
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
