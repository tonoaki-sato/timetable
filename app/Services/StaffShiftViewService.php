<?php

namespace App\Services;

use App\DTOs\Staff\MyShiftLaneFilterOptionDTO;
use App\DTOs\Staff\MyShiftTimetableOptionDTO;
use App\DTOs\Staff\MyShiftViewDataDTO;
use App\Models\EditionLane;
use App\Models\FestivalEdition;
use App\Models\LaneDispatch;
use App\Models\Staff;
use App\Models\Task;
use App\Models\Timetable;
use App\Repositories\Contracts\EditionLaneRepositoryInterface;
use App\Repositories\Contracts\LaneDispatchRepositoryInterface;
use App\Repositories\Contracts\LaneRequestRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Collection as SupportCollection;

class StaffShiftViewService
{
    protected EditionLaneRepositoryInterface $editionLaneRepository;

    protected LaneDispatchRepositoryInterface $dispatchRepository;

    protected LaneRequestRepositoryInterface $laneRequestRepository;

    public function __construct(
        protected StaffRepositoryInterface $staffRepository,
        protected ?TaskRepositoryInterface $taskRepository = null,
        ?EditionLaneRepositoryInterface $editionLaneRepository = null,
        ?LaneDispatchRepositoryInterface $dispatchRepository = null,
        ?LaneRequestRepositoryInterface $laneRequestRepository = null,
    ) {
        $this->taskRepository ??= app(TaskRepositoryInterface::class);
        $this->editionLaneRepository = $editionLaneRepository ?? app(EditionLaneRepositoryInterface::class);
        $this->dispatchRepository = $dispatchRepository ?? app(LaneDispatchRepositoryInterface::class);
        $this->laneRequestRepository = $laneRequestRepository ?? app(LaneRequestRepositoryInterface::class);
    }

    /**
     * 現場マイタイムテーブル画面表示用データを構築（開催回次体制＋日付ベース応援派遣・要請）
     */
    public function getMyShiftViewData(Staff $staff, ?string $timetableFilter = null): MyShiftViewDataDTO
    {
        $allLedEditionLanes = $this->staffRepository->loadShiftRelationsAndGetLedEditionLanes($staff);
        $allLaneAssignments = $staff->editionLaneAssignments;
        $allTgAssignments = $staff->editionTaskGroupAssignments;
        $allActiveDispatches = $staff->laneDispatches->filter(fn (LaneDispatch $d): bool => $d->isDispatched())->values();

        // 所属する開催回次ID群（班長・班メンバー・タスクグループ担当）および応援派遣対象日から、未完了の運行日（Timetable）を収集
        $editionIds = $allLedEditionLanes->pluck('festival_edition_id')
            ->concat($allLaneAssignments->map(static fn ($a): ?int => $a->editionLane?->festival_edition_id))
            ->concat($allTgAssignments->pluck('festival_edition_id'))
            ->filter()
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $dispatchDates = $allActiveDispatches
            ->map(static fn (LaneDispatch $d): ?string => $d->target_date?->toDateString())
            ->filter()
            ->unique()
            ->values()
            ->all();

        $today = Carbon::now()->toDateString();
        $timetables = Timetable::query()
            ->whereDate('target_date', '>=', $today)
            ->where(function ($query) use ($editionIds, $dispatchDates): void {
                if ($editionIds !== []) {
                    $query->orWhereIn('festival_edition_id', $editionIds);
                }
                if ($dispatchDates !== []) {
                    $query->orWhereIn('target_date', $dispatchDates);
                }
                if ($editionIds === [] && $dispatchDates === []) {
                    $query->whereRaw('1 = 0');
                }
            })
            ->orderBy('target_date')
            ->orderBy('id')
            ->get();

        // 所属班（回次別）のユニーク集合
        $allAffiliatedByKey = collect();
        $allMemberEditionLanes = $allLaneAssignments
            ->map(static fn ($a): ?EditionLane => $a->editionLane)
            ->filter();
        foreach ($allLedEditionLanes->concat($allMemberEditionLanes) as $el) {
            $key = "{$el->festival_edition_id}-{$el->lane_id}";
            if (! $allAffiliatedByKey->has($key)) {
                $allAffiliatedByKey->put($key, $el);
            }
        }
        $allAffiliatedEditionLanes = $allAffiliatedByKey->values();

        // 回次別全班マップ（班長コンソールでの親班・子班解決用）
        $editionLanesByEditionAndLane = [];
        $childEditionLanesByEditionAndParent = [];
        foreach ($timetables->pluck('festival_edition_id')->filter()->unique() as $edId) {
            $edition = $allAffiliatedEditionLanes->firstWhere('festival_edition_id', (int) $edId)?->festivalEdition
                ?? FestivalEdition::find((int) $edId);
            if ($edition === null) {
                continue;
            }
            $edLanes = $this->editionLaneRepository->getForEdition($edition);
            foreach ($edLanes as $el) {
                $editionLanesByEditionAndLane[(int) $edId][(int) $el->lane_id] = $el;
                if ($el->lane?->parent_lane_id !== null) {
                    $childEditionLanesByEditionAndParent[(int) $edId][(int) $el->lane->parent_lane_id][] = $el;
                }
            }
        }

        // 各運行日における対象 lane_id 集合（所属班＋当日応援先班＋班長管轄子班）
        $taskLaneIds = [];
        foreach ($allAffiliatedEditionLanes as $el) {
            $taskLaneIds[(int) $el->lane_id] = (int) $el->lane_id;
        }
        foreach ($allActiveDispatches as $d) {
            $taskLaneIds[(int) $d->target_lane_id] = (int) $d->target_lane_id;
        }
        foreach ($allLedEditionLanes as $ledEl) {
            foreach ($childEditionLanesByEditionAndParent[(int) $ledEl->festival_edition_id][(int) $ledEl->lane_id] ?? [] as $childEl) {
                $taskLaneIds[(int) $childEl->lane_id] = (int) $childEl->lane_id;
            }
        }
        // タスクグループ年次担当として紐づく task_group_id 群（班未所属・班未割当タスクグループにも対応）
        $assignedTaskGroupIds = $allTgAssignments->pluck('task_group_id')->map(static fn ($id): int => (int) $id)->unique()->values()->all();

        $allCandidates = collect();
        if ($timetables->isNotEmpty() && ($taskLaneIds !== [] || $assignedTaskGroupIds !== [])) {
            $minDate = $timetables->min(static fn (Timetable $t): string => $t->target_date->toDateString());
            $maxDate = $timetables->max(static fn (Timetable $t): string => $t->target_date->toDateString());
            $rangeFrom = Carbon::parse((string) $minDate)->startOfDay();
            $rangeTo = Carbon::parse((string) $maxDate)->addDay()->startOfDay();

            $laneCandidates = $taskLaneIds !== []
                ? $this->taskRepository->getOverlappingDateRange($rangeFrom, $rangeTo, array_values($taskLaneIds))
                : collect();

            $tgCandidates = $assignedTaskGroupIds !== []
                ? Task::query()
                    ->with(['taskGroup.lane'])
                    ->whereIn('task_group_id', $assignedTaskGroupIds)
                    ->overlappingRange($rangeFrom, $rangeTo)
                    ->orderedBySchedule()
                    ->get()
                : collect();

            $allCandidates = $laneCandidates->concat($tgCandidates)->unique('id')->values();
        }

        // 運行日ごとのタスク・所属班展開
        $allTasksEntries = collect();
        $tasksByTimetableAndLane = [];
        $affiliatedLanesByTimetableId = [];
        $ledLanesByTimetableId = [];

        foreach ($timetables as $timetable) {
            $edId = (int) $timetable->festival_edition_id;
            $dStart = $timetable->target_date->copy()->startOfDay();
            $dEnd = $dStart->copy()->addDay();
            $dStr = $dStart->toDateString();

            $dayDispatches = $allActiveDispatches->filter(
                static fn (LaneDispatch $d): bool => $d->target_date?->toDateString() === $dStr
            );

            $dayAffiliatedByKey = collect();
            foreach ($allLedEditionLanes->filter(static fn (EditionLane $el): bool => (int) $el->festival_edition_id === $edId) as $ledEl) {
                $dayAffiliatedByKey->put((int) $ledEl->lane_id, $ledEl);
            }
            foreach ($allLaneAssignments as $la) {
                $el = $la->editionLane;
                if ($el === null || (int) $el->festival_edition_id !== $edId) {
                    continue;
                }
                if (! $la->appliesToDate($dStr)) {
                    continue;
                }
                $dayAffiliatedByKey->put((int) $el->lane_id, $el);
            }
            $dayAffiliated = $dayAffiliatedByKey->values();

            // 当日に有効なタスクグループ担当マップ
            $dayTgRoleByGroupId = [];
            foreach ($allTgAssignments as $tga) {
                if ((int) $tga->festival_edition_id !== $edId || ! $tga->appliesToDate($dStr)) {
                    continue;
                }
                $dayTgRoleByGroupId[(int) $tga->task_group_id] = $tga->role_enum->shortLabel();
            }

            // 応援先班が所属班リストに無ければ EditionLane を追加
            foreach ($dayDispatches as $dispatch) {
                $targetLaneId = (int) $dispatch->target_lane_id;
                if (! $dayAffiliated->contains('lane_id', $targetLaneId)) {
                    $targetEl = $editionLanesByEditionAndLane[$edId][$targetLaneId] ?? null;
                    if ($targetEl !== null) {
                        $dayAffiliated->push($targetEl);
                    }
                }
            }
            $dayAffiliated = $dayAffiliated->sortBy(static fn (EditionLane $el): array => [$el->display_order, (int) $el->lane_id])->values();
            $affiliatedLanesByTimetableId[$timetable->id] = $dayAffiliated;

            $dayLed = $allLedEditionLanes
                ->filter(static fn (EditionLane $el): bool => (int) $el->festival_edition_id === $edId)
                ->values();
            $ledLanesByTimetableId[$timetable->id] = $dayLed;

            $dayLaneLookup = $dayAffiliated->keyBy('lane_id');
            foreach ($dayLed as $ledEl) {
                foreach ($childEditionLanesByEditionAndParent[$edId][(int) $ledEl->lane_id] ?? [] as $childEl) {
                    $dayLaneLookup->put($childEl->lane_id, $childEl);
                }
            }

            foreach ($allCandidates as $task) {
                $laneId = $task->taskGroup?->lane_id;
                $groupId = (int) $task->task_group_id;
                $isAssignedGroup = isset($dayTgRoleByGroupId[$groupId]);
                $inDayLane = $laneId !== null && $dayLaneLookup->has((int) $laneId);

                if (! $inDayLane && ! $isAssignedGroup) {
                    continue;
                }
                if (! $task->start_at || ! $task->end_at) {
                    continue;
                }
                $overlaps = $task->start_at->equalTo($task->end_at)
                    ? ($task->start_at->gte($dStart) && $task->start_at->lt($dEnd))
                    : ($task->start_at->lt($dEnd) && $task->end_at->gt($dStart));

                if (! $overlaps) {
                    continue;
                }

                if ($inDayLane) {
                    $tasksByTimetableAndLane[$timetable->id][(int) $laneId] ??= collect();
                    $tasksByTimetableAndLane[$timetable->id][(int) $laneId]->push($task);
                }

                // マイシフトタイムラインには所属・応援先班のタスク、および自分の年次担当タスクグループのタスクを追加
                if (($laneId !== null && $dayAffiliated->contains('lane_id', (int) $laneId)) || $isAssignedGroup) {
                    $key = "{$timetable->id}-{$task->id}";
                    if (! $allTasksEntries->has($key)) {
                        $cloned = clone $task;
                        $cloned->setAttribute('context_timetable_id', (int) $timetable->id);
                        $cloned->setAttribute('context_timetable', $timetable);
                        $cloned->setAttribute('context_lane_id', $laneId !== null ? (int) $laneId : 0);
                        $cloned->setAttribute('context_edition_lane', $laneId !== null ? $dayAffiliated->firstWhere('lane_id', (int) $laneId) : null);
                        $cloned->setAttribute('is_assigned_task_group', $isAssignedGroup);
                        $cloned->setAttribute('assigned_task_group_role_label', $dayTgRoleByGroupId[$groupId] ?? null);
                        $allTasksEntries->put($key, $cloned);
                    }
                }
            }
        }

        $allTasks = $allTasksEntries->sortBy([
            static fn (Task $a, Task $b): int => ($a->start_at?->getTimestamp() ?? 0) <=> ($b->start_at?->getTimestamp() ?? 0),
            static fn (Task $a, Task $b): int => ($a->end_at?->getTimestamp() ?? 0) <=> ($b->end_at?->getTimestamp() ?? 0),
            static fn (Task $a, Task $b): int => $a->id <=> $b->id,
        ])->values();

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
            && $timetables->every(static fn (Timetable $t): bool => ! $t->canOperateOnMyShift());

        $timetableFilterValue = $showAllTimetables
            ? 'all'
            : ($activeTimetable ? (string) $activeTimetable->id : 'all');

        $timetableOptions = $this->buildTimetableOptions(
            $timetables,
            $allTasks,
            $ledLanesByTimetableId,
            $activeTimetable?->id
        );

        $affiliatedLanes = $showAllTimetables
            ? $allAffiliatedEditionLanes
            : ($activeTimetable ? ($affiliatedLanesByTimetableId[$activeTimetable->id] ?? collect()) : collect());

        $ledLanes = $showAllTimetables
            ? $allLedEditionLanes
            : ($activeTimetable ? ($ledLanesByTimetableId[$activeTimetable->id] ?? collect()) : collect());

        $activeDispatches = $showAllTimetables
            ? $allActiveDispatches
            : ($activeTimetable?->target_date
                ? $allActiveDispatches->filter(
                    static fn (LaneDispatch $d): bool => $d->target_date?->toDateString() === $activeTimetable->target_date->toDateString()
                )->values()
                : collect());

        $tasks = $showAllTimetables
            ? $allTasks
            : ($activeTimetable
                ? $allTasks->filter(static fn (Task $t): bool => (int) ($t->getAttribute('context_timetable_id') ?? 0) === $activeTimetable->id)->values()
                : collect());

        // 班長コンソール用データ（選択運行日ベース）
        $tasksByLaneId = [];
        $childEditionLanesByParentLaneId = [];
        $parentEditionLaneByLaneId = [];
        $incomingDispatchesByLaneId = [];
        $requestsByLaneId = [];

        $consoleDate = $activeTimetable?->target_date ?? $timetables->first()?->target_date;
        if ($activeTimetable !== null) {
            foreach ($tasksByTimetableAndLane[$activeTimetable->id] ?? [] as $laneId => $laneTasks) {
                $tasksByLaneId[(int) $laneId] = $laneTasks->sortBy([
                    static fn (Task $a, Task $b): int => ($a->start_at?->getTimestamp() ?? 0) <=> ($b->start_at?->getTimestamp() ?? 0),
                    static fn (Task $a, Task $b): int => $a->id <=> $b->id,
                ])->values();
            }
        }

        $relevantLaneIdsForConsole = [];
        foreach ($ledLanes as $ledEl) {
            $edId = (int) $ledEl->festival_edition_id;
            $laneId = (int) $ledEl->lane_id;
            $relevantLaneIdsForConsole[$laneId] = $laneId;

            $parentId = $ledEl->lane?->parent_lane_id;
            if ($parentId !== null && isset($editionLanesByEditionAndLane[$edId][(int) $parentId])) {
                $parentEditionLaneByLaneId[$laneId] = $editionLanesByEditionAndLane[$edId][(int) $parentId];
            }

            $children = collect($childEditionLanesByEditionAndParent[$edId][$laneId] ?? []);
            if ($children->isNotEmpty()) {
                $childEditionLanesByParentLaneId[$laneId] = $children;
                foreach ($children as $childEl) {
                    $relevantLaneIdsForConsole[(int) $childEl->lane_id] = (int) $childEl->lane_id;
                }
            }
        }

        if ($consoleDate !== null && $relevantLaneIdsForConsole !== []) {
            $dayRequests = $this->laneRequestRepository->getForDateAndLaneIds($consoleDate, array_values($relevantLaneIdsForConsole));
            foreach ($dayRequests as $req) {
                $requestsByLaneId[(int) $req->lane_id] ??= collect();
                $requestsByLaneId[(int) $req->lane_id]->push($req);
            }

            $dayIncoming = $this->dispatchRepository->getActiveForDate($consoleDate);
            foreach ($dayIncoming as $d) {
                $incomingDispatchesByLaneId[(int) $d->target_lane_id] ??= collect();
                $incomingDispatchesByLaneId[(int) $d->target_lane_id]->push($d);
            }
        }

        $pendingRequestIds = [];
        foreach ($ledLanes as $ledEl) {
            $laneId = (int) $ledEl->lane_id;
            foreach (($requestsByLaneId[$laneId] ?? collect())->where('status', 'pending') as $r) {
                $pendingRequestIds[(int) $r->id] = true;
            }
            foreach ($childEditionLanesByParentLaneId[$laneId] ?? [] as $childEl) {
                foreach (($requestsByLaneId[(int) $childEl->lane_id] ?? collect())->where('status', 'pending') as $cr) {
                    $pendingRequestIds[(int) $cr->id] = true;
                }
            }
        }

        $resolvedTasks = $this->resolveNowAndNextTasks($tasks);
        $groupedTasks = $tasks->groupBy(static function (Task $task): string {
            $timetable = $task->getAttribute('context_timetable');
            if ($timetable instanceof Timetable && $timetable->target_date) {
                $weekday = $timetable->presenter()->weekdayLabel();

                return $timetable->target_date->format('Y年n月j日').($weekday !== '' ? "（{$weekday}）" : '');
            }

            return $task->start_at ? $task->presenter()->dateLabel() : '日付未設定';
        });
        $laneFilters = $this->buildLaneFilters($tasks, $affiliatedLanes);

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
            pendingLeaderRequestCount: count($pendingRequestIds),
            tasksByLaneId: $tasksByLaneId,
            childEditionLanesByParentLaneId: $childEditionLanesByParentLaneId,
            parentEditionLaneByLaneId: $parentEditionLaneByLaneId,
            incomingDispatchesByLaneId: $incomingDispatchesByLaneId,
            requestsByLaneId: $requestsByLaneId,
        );
    }

    /**
     * 所属班・応援先班のタスク一覧から現在日時に基づく Now & Next タスクを判定
     *
     * @param  iterable<Task>  $tasks
     * @return array{current_task: ?Task, next_task: ?Task}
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
            static fn (Timetable $t): bool => $t->target_date?->format('Y-m-d') === $todayDate
        );
        if ($todayMatch) {
            return $todayMatch;
        }

        $futureMatch = $timetables->first(
            static fn (Timetable $t): bool => $t->target_date !== null && $t->target_date->format('Y-m-d') > $todayDate
        );
        if ($futureMatch) {
            return $futureMatch;
        }

        return $timetables->last(
            static fn (Timetable $t): bool => $t->target_date !== null && $t->target_date->format('Y-m-d') < $todayDate
        ) ?? $timetables->first();
    }

    /**
     * @param  SupportCollection<int, Timetable>  $timetables
     * @param  SupportCollection<int, Task>  $allTasks
     * @param  array<int, SupportCollection<int, EditionLane>>  $ledLanesByTimetableId
     * @return SupportCollection<int, MyShiftTimetableOptionDTO>
     */
    protected function buildTimetableOptions(
        SupportCollection $timetables,
        SupportCollection $allTasks,
        array $ledLanesByTimetableId,
        ?int $selectedTimetableId
    ): SupportCollection {
        $todayDate = now()->format('Y-m-d');

        $taskCounts = $allTasks
            ->groupBy(static fn (Task $t): int => (int) ($t->getAttribute('context_timetable_id') ?? 0))
            ->map->count();

        return $timetables->map(function (Timetable $timetable) use (
            $todayDate,
            $taskCounts,
            $ledLanesByTimetableId,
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
                ledLaneCount: ($ledLanesByTimetableId[$timetable->id] ?? collect())->count(),
                isSelected: $selectedTimetableId === $timetable->id,
            );
        })->values();
    }

    /**
     * @param  SupportCollection<int, Task>  $tasks
     * @param  SupportCollection<int, EditionLane>  $affiliatedLanes
     * @return SupportCollection<int, MyShiftLaneFilterOptionDTO>
     */
    protected function buildLaneFilters(SupportCollection $tasks, SupportCollection $affiliatedLanes): SupportCollection
    {
        $laneMeta = [];
        $laneLookup = $affiliatedLanes->keyBy('lane_id');

        foreach ($tasks as $task) {
            $laneId = (int) ($task->getAttribute('context_lane_id') ?? 0);
            $lane = $task->getAttribute('context_edition_lane') ?? $laneLookup->get($laneId);
            if (! $lane instanceof EditionLane) {
                continue;
            }

            if (! isset($laneMeta[$laneId])) {
                $laneMeta[$laneId] = [
                    'lane' => $lane,
                    'count' => 0,
                ];
            }
            $laneMeta[$laneId]['count']++;
        }

        return collect($laneMeta)
            ->sortBy(static fn (array $item): int => $item['lane']->display_order)
            ->map(static fn (array $item): MyShiftLaneFilterOptionDTO => new MyShiftLaneFilterOptionDTO(
                id: (int) $item['lane']->lane_id,
                name: $item['lane']->name,
                icon: $item['lane']->icon ?: '📋',
                taskCount: $item['count'],
            ))
            ->values();
    }
}
