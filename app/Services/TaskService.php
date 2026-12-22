<?php

namespace App\Services;

use App\DTOs\Task\CreateCommonTaskDTO;
use App\DTOs\Task\TaskFilterDTO;
use App\DTOs\WorkspaceContextDTO;
use App\Enums\TaskType;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Presenters\LanePresenter;
use App\Repositories\Contracts\LaneRepositoryInterface;
use App\Repositories\Contracts\TaskGroupRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TaskService
{
    public function __construct(
        protected TaskRepositoryInterface $taskRepository,
        protected TaskGroupRepositoryInterface $taskGroupRepository,
        protected LaneRepositoryInterface $laneRepository,
    ) {}

    /**
     * 日時・グループベース作業タスク管理画面用データを取得
     *
     * @return array<string, mixed>
     */
    public function getTasksIndexViewData(TaskFilterDTO $filter, WorkspaceContextDTO $workspaceContext): array
    {
        $allGroups = $this->taskGroupRepository->getAllOrderedWithLaneAndCounts();
        $activeLanes = $this->laneRepository->getActiveOrdered();
        $tasks = $this->taskRepository->getFiltered($filter);

        // 表示対象のタスクグループをフィルタ条件に整合させて構築
        $visibleGroups = $allGroups->filter(function (TaskGroup $group) use ($filter): bool {
            if ($filter->taskGroupId !== null && (int) $group->id !== $filter->taskGroupId) {
                return false;
            }
            if ($filter->isUnassignedLaneFilter() && ! $group->isUnassigned()) {
                return false;
            }
            if (($laneId = $filter->laneIdFilter()) !== null && (int) $group->lane_id !== $laneId) {
                return false;
            }

            return true;
        })->values();

        // グループ別タスクマップ（空グループも保持してカード表示できるようにする）
        $tasksByGroup = $tasks->groupBy(fn (Task $t): int => (int) $t->task_group_id);

        // キーワードまたは日付絞り込み時でも、新規作成直後の空グループが閲覧できるよう管理ルールを設定
        if ($filter->keyword !== null && trim($filter->keyword) !== '') {
            $visibleGroups = $visibleGroups->filter(function (TaskGroup $group) use ($tasksByGroup, $filter): bool {
                $kw = mb_strtolower(trim((string) $filter->keyword));
                $hasMatchingTasks = ($tasksByGroup->get($group->id)?->isNotEmpty() ?? false);
                $matchesGroupName = str_contains(mb_strtolower($group->name), $kw);
                $matchesLaneName = $group->lane !== null && str_contains(mb_strtolower($group->lane->name), $kw);

                return $hasMatchingTasks || $matchesGroupName || $matchesLaneName;
            })->values();
        }

        $groupOrderMap = [];
        $suggestedStartByGroup = [];
        $routineCountByGroup = [];
        foreach ($allGroups as $index => $group) {
            $groupOrderMap[(int) $group->id] = $index;
            $gTasks = $tasksByGroup->get($group->id, collect());
            $latestTask = $gTasks->sortByDesc(fn (Task $t): int => $t->end_at?->getTimestamp() ?? 0)->first();
            $suggestedStartByGroup[(int) $group->id] = $latestTask?->end_at
                ? [
                    'date' => $latestTask->end_at->toDateString(),
                    'time' => $latestTask->end_at->format('H:i'),
                ]
                : [
                    'date' => $filter->dateFrom?->toDateString() ?? $workspaceContext->timetable?->target_date?->toDateString() ?? Carbon::today()->toDateString(),
                    'time' => '08:00',
                ];
            $routineCountByGroup[(int) $group->id] = $gTasks->filter(fn (Task $t): bool => $t->isRoutine())->count();
        }

        // 全DB基準での各グループの定常タスク数（担当班変更モーダル警告用）
        $dbRoutineCounts = Task::query()
            ->where('task_type', TaskType::Routine->value)
            ->selectRaw('task_group_id, COUNT(*) as cnt')
            ->groupBy('task_group_id')
            ->pluck('cnt', 'task_group_id')
            ->all();

        $totalGroupsCount = $allGroups->count();
        $unassignedGroupsCount = $allGroups->filter(fn (TaskGroup $g): bool => $g->isUnassigned())->count();
        $totalTasksCount = $tasks->count();

        // 選択中開催回次の運行日一覧からクイック日付チップを構築
        $quickDates = $this->buildQuickDateChips($workspaceContext, $filter);
        $defaultTaskDate = $filter->dateFrom?->toDateString()
            ?? $workspaceContext->timetable?->target_date?->toDateString()
            ?? Carbon::today()->toDateString();

        return [
            'filter' => $filter,
            'workspaceContext' => $workspaceContext,
            'allGroups' => $allGroups,
            'visibleGroups' => $visibleGroups,
            'tasks' => $tasks,
            'tasksByGroup' => $tasksByGroup,
            'activeLanes' => $activeLanes,
            'groupOrderMap' => $groupOrderMap,
            'suggestedStartByGroup' => $suggestedStartByGroup,
            'dbRoutineCounts' => $dbRoutineCounts,
            'totalGroupsCount' => $totalGroupsCount,
            'unassignedGroupsCount' => $unassignedGroupsCount,
            'totalTasksCount' => $totalTasksCount,
            'quickDates' => $quickDates,
            'defaultTaskDate' => $defaultTaskDate,
            'colorOptions' => LanePresenter::COLOR_OPTIONS,
            'colorPaletteMap' => LanePresenter::COLOR_PALETTE_MAP,
            'emojiPresets' => LanePresenter::EMOJI_PRESETS,
        ];
    }

    /**
     * 単一作業タスクの新規登録
     *
     * @param  array<string, mixed>  $data
     */
    public function createTask(array $data): Task
    {
        return DB::transaction(function () use ($data): Task {
            $attributes = $this->normalizeTaskAttributesForGroup($data);
            $task = $this->taskRepository->create($attributes);

            return $task->fresh(['taskGroup.lane']) ?? $task;
        });
    }

    /**
     * 単一作業タスクの更新（グループ移動・個別時間帯スポット正規化対応）
     *
     * @param  array<string, mixed>  $data
     */
    public function updateTask(Task $task, array $data): Task
    {
        return DB::transaction(function () use ($task, $data): Task {
            $targetGroupId = (int) ($data['task_group_id'] ?? $task->task_group_id);
            $attributes = $this->normalizeTaskAttributesForGroup($data, $targetGroupId);
            $this->taskRepository->update($task, $attributes);

            return $task->fresh(['taskGroup.lane']) ?? $task;
        });
    }

    /**
     * 複数のタスクグループへ共通タスクを一括作成する
     *
     * @return Collection<int, Task>
     */
    public function createCommonTasksForGroups(CreateCommonTaskDTO $dto): Collection
    {
        return DB::transaction(function () use ($dto): Collection {
            $groups = TaskGroup::query()
                ->with('lane')
                ->whereIn('id', $dto->taskGroupIds)
                ->ordered()
                ->get();

            if ($groups->isEmpty()) {
                return new Collection;
            }

            $baseAttributes = $dto->toTaskAttributes();
            $attributesList = [];
            foreach ($groups as $group) {
                $groupTaskType = $group->isTimeSlotLane()
                    ? TaskType::Spot->value
                    : $dto->taskType;

                $attributesList[] = array_merge($baseAttributes, [
                    'task_group_id' => $group->id,
                    'task_type' => $groupTaskType,
                ]);
            }

            return $this->taskRepository->createMany($attributesList);
        });
    }

    /**
     * タスク削除
     */
    public function deleteTask(Task $task): bool
    {
        return $this->taskRepository->delete($task);
    }

    /**
     * 所属タスクグループの割当班区分に応じてタスク種別（TimeSlot班は常にspot）を正規化
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeTaskAttributesForGroup(array $data, ?int $fallbackGroupId = null): array
    {
        $attributes = $data;
        $groupId = (int) ($attributes['task_group_id'] ?? $fallbackGroupId ?? 0);

        if ($groupId > 0) {
            $group = $this->taskGroupRepository->findById($groupId);
            if ($group !== null && $group->isTimeSlotLane()) {
                $attributes['task_type'] = TaskType::Spot->value;
            }
        }

        return $attributes;
    }

    /**
     * 選択中開催回次の運行日・前後日・期間・全期間のクイック日付フィルタ配列を生成
     *
     * @return array<int, array{key: string, label: string, date_from: ?string, date_to: ?string, scope: ?string, is_active: bool}>
     */
    protected function buildQuickDateChips(WorkspaceContextDTO $context, TaskFilterDTO $filter): array
    {
        $chips = [];
        $timetables = $context->editionTimetables
            ->filter(fn (Timetable $t): bool => $t->target_date !== null)
            ->sortBy(fn (Timetable $t): string => $t->target_date->toDateString())
            ->values();

        if ($timetables->isNotEmpty()) {
            /** @var Timetable $first */
            $first = $timetables->first();
            /** @var Timetable $last */
            $last = $timetables->last();

            $prevDay = $first->target_date->copy()->subDay();
            $nextDay = $last->target_date->copy()->addDay();

            $chips[] = [
                'key' => 'prev_day',
                'label' => '前日 '.$prevDay->format('n/j'),
                'date_from' => $prevDay->toDateString(),
                'date_to' => $prevDay->toDateString(),
                'scope' => null,
                'is_active' => $filter->dateFrom?->toDateString() === $prevDay->toDateString()
                    && $filter->dateTo?->toDateString() === $prevDay->toDateString(),
            ];

            foreach ($timetables as $index => $timetable) {
                $dStr = $timetable->target_date->toDateString();
                $weekday = $timetable->presenter()->weekdayLabel();
                $dayLabel = ($index + 1).'日目 '.$timetable->target_date->format('n/j').($weekday !== '' ? "({$weekday})" : '');

                $chips[] = [
                    'key' => 'tt_'.$timetable->id,
                    'label' => $dayLabel,
                    'date_from' => $dStr,
                    'date_to' => $dStr,
                    'scope' => null,
                    'is_active' => $filter->dateFrom?->toDateString() === $dStr
                        && $filter->dateTo?->toDateString() === $dStr,
                ];
            }

            $chips[] = [
                'key' => 'next_day',
                'label' => '翌日 '.$nextDay->format('n/j'),
                'date_from' => $nextDay->toDateString(),
                'date_to' => $nextDay->toDateString(),
                'scope' => null,
                'is_active' => $filter->dateFrom?->toDateString() === $nextDay->toDateString()
                    && $filter->dateTo?->toDateString() === $nextDay->toDateString(),
            ];

            if ($timetables->count() >= 2) {
                $rangeFrom = $first->target_date->toDateString();
                $rangeTo = $last->target_date->toDateString();
                $chips[] = [
                    'key' => 'edition',
                    'label' => '回次期間',
                    'date_from' => $rangeFrom,
                    'date_to' => $rangeTo,
                    'scope' => null,
                    'is_active' => $filter->dateFrom?->toDateString() === $rangeFrom
                        && $filter->dateTo?->toDateString() === $rangeTo,
                ];
            }
        }

        $chips[] = [
            'key' => 'all',
            'label' => '全期間',
            'date_from' => null,
            'date_to' => null,
            'scope' => 'all',
            'is_active' => ! $filter->hasDateRange(),
        ];

        return $chips;
    }
}
