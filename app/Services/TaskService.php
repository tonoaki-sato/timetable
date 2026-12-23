<?php

namespace App\Services;

use App\DTOs\Task\CreateCommonTaskDTO;
use App\DTOs\Task\TaskFilterDTO;
use App\DTOs\Task\TaskLaneFilterOptionDTO;
use App\DTOs\Task\TaskLaneSectionDTO;
use App\DTOs\WorkspaceContextDTO;
use App\Enums\TaskType;
use App\Models\Lane;
use App\Models\Task;
use App\Models\TaskGroup;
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
     * 日時・担当班別 作業タスク管理画面用データを取得
     *
     * @return array<string, mixed>
     */
    public function getTasksIndexViewData(TaskFilterDTO $filter, WorkspaceContextDTO $workspaceContext): array
    {
        $allGroups = $this->taskGroupRepository->getAllOrderedWithLaneAndCounts();
        $activeLanes = $this->laneRepository->getActiveOrdered();

        // 担当班フィルター適用前のタスクを取得して、トグルOFF時でも各班の件数が表示できるようにする
        $filterWithoutLanes = new TaskFilterDTO(
            dateFrom: $filter->dateFrom,
            dateTo: $filter->dateTo,
            taskGroupId: $filter->taskGroupId,
            selectedLaneTokens: null,
            keyword: $filter->keyword,
        );
        $tasksWithoutLaneFilter = $this->taskRepository->getFiltered($filterWithoutLanes);

        // 実際に表示するタスク集合（全選択時はクエリを再実行せず再利用）
        $tasks = $filter->isAllLanesSelected()
            ? $tasksWithoutLaneFilter
            : $this->taskRepository->getFiltered($filter);

        // 担当班トークン別のタスク件数・グループ一覧を集計
        $laneTokenTaskCounts = [];
        foreach ($tasksWithoutLaneFilter as $taskItem) {
            $token = $this->resolveLaneTokenForLaneId($taskItem->taskGroup?->lane_id);
            $laneTokenTaskCounts[$token] = ($laneTokenTaskCounts[$token] ?? 0) + 1;
        }

        $allGroupsByLaneToken = $allGroups->groupBy(
            fn (TaskGroup $group): string => $this->resolveLaneTokenForLaneId($group->lane_id)
        );

        // 担当班トグルチップ一覧（未割当あり時は先頭、以降は表示順）
        $laneFilterOptions = $this->buildLaneFilterOptions(
            $filter,
            $activeLanes,
            $allGroupsByLaneToken,
            $laneTokenTaskCounts,
        );

        // グループ別タスクマップ（空グループも保持してカード表示できるようにする）
        $tasksByGroup = $tasks->groupBy(fn (Task $t): int => (int) $t->task_group_id);

        // 表示対象のタスクグループをフィルタ条件に整合させて構築
        $visibleGroups = $allGroups->filter(function (TaskGroup $group) use ($filter): bool {
            if ($filter->taskGroupId !== null && (int) $group->id !== $filter->taskGroupId) {
                return false;
            }
            if ($filter->isNoLanesSelected()) {
                return false;
            }
            $groupToken = $this->resolveLaneTokenForLaneId($group->lane_id);
            if (! $filter->isLaneTokenSelected($groupToken)) {
                return false;
            }

            return true;
        })->values();

        // キーワード絞り込み時でも、グループ名・担当班名に一致すれば表示できるよう残す
        if ($filter->keyword !== null && trim($filter->keyword) !== '') {
            $kw = mb_strtolower(trim((string) $filter->keyword));
            $visibleGroups = $visibleGroups->filter(function (TaskGroup $group) use ($tasksByGroup, $kw): bool {
                $hasMatchingTasks = ($tasksByGroup->get($group->id)?->isNotEmpty() ?? false);
                $matchesGroupName = str_contains(mb_strtolower($group->name), $kw);
                $matchesLaneName = $group->lane !== null && str_contains(mb_strtolower($group->lane->name), $kw);

                return $hasMatchingTasks || $matchesGroupName || $matchesLaneName;
            })->values();
        }

        // 担当班別セクションを構築
        $laneSections = $this->buildLaneSections($visibleGroups, $activeLanes, $tasksByGroup);

        // グループ選択セレクト用（担当班別 <optgroup>）
        $groupsByLaneForSelect = $this->buildGroupsByLaneForSelect($allGroups, $activeLanes);

        $groupOrderMap = [];
        $suggestedStartByGroup = [];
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
        $totalLaneOptionsCount = count($laneFilterOptions);
        $selectedLaneOptionsCount = count(array_filter(
            $laneFilterOptions,
            fn (TaskLaneFilterOptionDTO $opt): bool => $opt->isSelected
        ));
        $totalLanesWithGroupsCount = count(array_filter(
            $laneFilterOptions,
            fn (TaskLaneFilterOptionDTO $opt): bool => ! $opt->isUnassigned && $opt->groupCount > 0
        ));

        $defaultTaskDate = $filter->dateFrom?->toDateString()
            ?? $workspaceContext->timetable?->target_date?->toDateString()
            ?? Carbon::today()->toDateString();

        return [
            'filter' => $filter,
            'workspaceContext' => $workspaceContext,
            'allGroups' => $allGroups,
            'visibleGroups' => $visibleGroups,
            'laneFilterOptions' => $laneFilterOptions,
            'laneSections' => $laneSections,
            'groupsByLaneForSelect' => $groupsByLaneForSelect,
            'tasks' => $tasks,
            'tasksByGroup' => $tasksByGroup,
            'activeLanes' => $activeLanes,
            'groupOrderMap' => $groupOrderMap,
            'suggestedStartByGroup' => $suggestedStartByGroup,
            'dbRoutineCounts' => $dbRoutineCounts,
            'totalLanesWithGroupsCount' => $totalLanesWithGroupsCount,
            'totalLaneOptionsCount' => $totalLaneOptionsCount,
            'selectedLaneOptionsCount' => $selectedLaneOptionsCount,
            'totalGroupsCount' => $totalGroupsCount,
            'unassignedGroupsCount' => $unassignedGroupsCount,
            'totalTasksCount' => $totalTasksCount,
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
     * 担当班IDをトグルフィルター用トークン文字列へ変換
     */
    protected function resolveLaneTokenForLaneId(?int $laneId): string
    {
        return $laneId !== null ? (string) $laneId : 'unassigned';
    }

    /**
     * 担当班複数選択トグルチップ一覧を構築
     *
     * @param  Collection<int, Lane>  $activeLanes
     * @param  \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, TaskGroup>>  $allGroupsByLaneToken
     * @param  array<string, int>  $laneTokenTaskCounts
     * @return list<TaskLaneFilterOptionDTO>
     */
    protected function buildLaneFilterOptions(
        TaskFilterDTO $filter,
        Collection $activeLanes,
        \Illuminate\Support\Collection $allGroupsByLaneToken,
        array $laneTokenTaskCounts,
    ): array {
        $options = [];
        $explicitTokens = $filter->selectedLaneTokens ?? [];

        $unassignedGroups = $allGroupsByLaneToken->get('unassigned', collect());
        if ($unassignedGroups->isNotEmpty() || in_array('unassigned', $explicitTokens, true)) {
            $options[] = new TaskLaneFilterOptionDTO(
                token: 'unassigned',
                laneId: null,
                name: '担当班未設定',
                icon: '⚠️',
                color: 'amber',
                isUnassigned: true,
                isSelected: $filter->isLaneTokenSelected('unassigned'),
                groupCount: $unassignedGroups->count(),
                taskCount: (int) ($laneTokenTaskCounts['unassigned'] ?? 0),
            );
        }

        $handledTokens = ['unassigned' => true];
        foreach ($activeLanes as $lane) {
            $token = (string) $lane->id;
            $handledTokens[$token] = true;
            $laneGroups = $allGroupsByLaneToken->get($token, collect());

            if ($laneGroups->isEmpty() && ! in_array($token, $explicitTokens, true)) {
                continue;
            }

            $options[] = new TaskLaneFilterOptionDTO(
                token: $token,
                laneId: (int) $lane->id,
                name: (string) $lane->name,
                icon: $lane->presenter()->iconLabel(),
                color: (string) $lane->color,
                isUnassigned: false,
                isSelected: $filter->isLaneTokenSelected($token),
                groupCount: $laneGroups->count(),
                taskCount: (int) ($laneTokenTaskCounts[$token] ?? 0),
            );
        }

        // 無効化された担当班に属するタスクグループがある場合もチップに表示して取りこぼしを防止
        foreach ($allGroupsByLaneToken as $token => $laneGroups) {
            $tokenStr = (string) $token;
            if (isset($handledTokens[$tokenStr]) || $laneGroups->isEmpty()) {
                continue;
            }
            $lane = $laneGroups->first()?->lane;
            if ($lane === null) {
                continue;
            }

            $options[] = new TaskLaneFilterOptionDTO(
                token: $tokenStr,
                laneId: (int) $lane->id,
                name: (string) $lane->name,
                icon: $lane->presenter()->iconLabel(),
                color: (string) $lane->color,
                isUnassigned: false,
                isSelected: $filter->isLaneTokenSelected($tokenStr),
                groupCount: $laneGroups->count(),
                taskCount: (int) ($laneTokenTaskCounts[$tokenStr] ?? 0),
            );
        }

        return $options;
    }

    /**
     * 担当班別のメイン一覧セクション DTO 配列を構築
     *
     * @param  \Illuminate\Support\Collection<int, TaskGroup>  $visibleGroups
     * @param  Collection<int, Lane>  $activeLanes
     * @param  \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, Task>>  $tasksByGroup
     * @return list<TaskLaneSectionDTO>
     */
    protected function buildLaneSections(
        \Illuminate\Support\Collection $visibleGroups,
        Collection $activeLanes,
        \Illuminate\Support\Collection $tasksByGroup,
    ): array {
        $sections = [];
        $groupsByToken = $visibleGroups->groupBy(
            fn (TaskGroup $group): string => $this->resolveLaneTokenForLaneId($group->lane_id)
        );

        $countSectionTasks = static fn (\Illuminate\Support\Collection $groups): int => (int) $groups->sum(
            fn (TaskGroup $group): int => ($tasksByGroup->get($group->id)?->count() ?? 0)
        );

        $unassignedGroups = $groupsByToken->get('unassigned', collect())->values();
        if ($unassignedGroups->isNotEmpty()) {
            $sections[] = new TaskLaneSectionDTO(
                token: 'unassigned',
                lane: null,
                title: '担当班未設定',
                icon: '⚠️',
                color: 'amber',
                laneTypeShortLabel: '未割当',
                laneTypeIcon: '⚠️',
                laneTypeBadgeClasses: 'bg-amber-50 text-amber-800 border-amber-300 border-dashed',
                description: '各グループの「担当班未設定（割当）」ボタンから担当班を割り当てられます。',
                isUnassigned: true,
                groups: $unassignedGroups,
                taskCount: $countSectionTasks($unassignedGroups),
                isSingleSameNameGroup: false,
            );
        }

        $handledTokens = ['unassigned' => true];
        foreach ($activeLanes as $lane) {
            $token = (string) $lane->id;
            $handledTokens[$token] = true;
            $laneGroups = $groupsByToken->get($token, collect())->values();
            if ($laneGroups->isEmpty()) {
                continue;
            }

            $sections[] = $this->makeAssignedLaneSection($lane, $laneGroups, $countSectionTasks($laneGroups));
        }

        foreach ($groupsByToken as $token => $laneGroups) {
            $tokenStr = (string) $token;
            if (isset($handledTokens[$tokenStr]) || $laneGroups->isEmpty()) {
                continue;
            }
            $lane = $laneGroups->first()?->lane;
            if ($lane === null) {
                continue;
            }

            $sections[] = $this->makeAssignedLaneSection($lane, $laneGroups->values(), $countSectionTasks($laneGroups));
        }

        return $sections;
    }

    /**
     * 担当班割当済みセクション DTO を生成
     *
     * @param  \Illuminate\Support\Collection<int, TaskGroup>  $laneGroups
     */
    protected function makeAssignedLaneSection(
        Lane $lane,
        \Illuminate\Support\Collection $laneGroups,
        int $taskCount,
    ): TaskLaneSectionDTO {
        $presenter = $lane->presenter();
        $isSingleSameName = $laneGroups->count() === 1 && $laneGroups->first()?->name === $lane->name;

        return new TaskLaneSectionDTO(
            token: (string) $lane->id,
            lane: $lane,
            title: (string) $lane->name,
            icon: $presenter->iconLabel(),
            color: (string) $lane->color,
            laneTypeShortLabel: $presenter->laneTypeShortLabel(),
            laneTypeIcon: $presenter->laneTypeIcon(),
            laneTypeBadgeClasses: $presenter->laneTypeBadgeClasses(),
            description: $lane->description,
            isUnassigned: false,
            groups: $laneGroups,
            taskCount: $taskCount,
            isSingleSameNameGroup: $isSingleSameName,
        );
    }

    /**
     * グループ絞り込みセレクト用に担当班別でグルーピングした選択肢配列を生成
     *
     * @param  Collection<int, TaskGroup>  $allGroups
     * @param  Collection<int, Lane>  $activeLanes
     * @return list<array{label: string, groups: \Illuminate\Support\Collection<int, TaskGroup>}>
     */
    protected function buildGroupsByLaneForSelect(Collection $allGroups, Collection $activeLanes): array
    {
        $result = [];
        $grouped = $allGroups->groupBy(
            fn (TaskGroup $group): string => $this->resolveLaneTokenForLaneId($group->lane_id)
        );

        $unassigned = $grouped->get('unassigned', collect());
        if ($unassigned->isNotEmpty()) {
            $result[] = [
                'label' => '⚠️ 担当班未設定',
                'groups' => $unassigned->values(),
            ];
        }

        $handled = ['unassigned' => true];
        foreach ($activeLanes as $lane) {
            $token = (string) $lane->id;
            $handled[$token] = true;
            $laneGroups = $grouped->get($token, collect());
            if ($laneGroups->isEmpty()) {
                continue;
            }
            $result[] = [
                'label' => $lane->presenter()->iconLabel().' '.$lane->name,
                'groups' => $laneGroups->values(),
            ];
        }

        foreach ($grouped as $token => $laneGroups) {
            $tokenStr = (string) $token;
            if (isset($handled[$tokenStr]) || $laneGroups->isEmpty()) {
                continue;
            }
            $lane = $laneGroups->first()?->lane;
            if ($lane === null) {
                continue;
            }
            $result[] = [
                'label' => $lane->presenter()->iconLabel().' '.$lane->name,
                'groups' => $laneGroups->values(),
            ];
        }

        return $result;
    }
}
