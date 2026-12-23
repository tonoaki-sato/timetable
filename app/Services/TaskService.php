<?php

namespace App\Services;

use App\DTOs\Task\CreateCommonTaskDTO;
use App\DTOs\Task\TaskFilterDTO;
use App\DTOs\Task\TaskSectionFilterOptionDTO;
use App\DTOs\Task\TaskSectionGroupDTO;
use App\DTOs\WorkspaceContextDTO;
use App\Enums\TaskType;
use App\Models\Section;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Presenters\SectionPresenter;
use App\Repositories\Contracts\SectionRepositoryInterface;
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
        protected SectionRepositoryInterface $sectionRepository,
    ) {}

    /**
     * 日時・担当班別 作業タスク管理画面用データを取得
     *
     * @return array<string, mixed>
     */
    public function getTasksIndexViewData(TaskFilterDTO $filter, WorkspaceContextDTO $workspaceContext): array
    {
        $allGroups = $this->taskGroupRepository->getAllOrderedWithSectionAndCounts();
        $activeSections = $this->sectionRepository->getActiveOrdered();

        // 担当班フィルター適用前のタスクを取得して、トグルOFF時でも各班の件数が表示できるようにする
        $filterWithoutSections = new TaskFilterDTO(
            dateFrom: $filter->dateFrom,
            dateTo: $filter->dateTo,
            taskGroupId: $filter->taskGroupId,
            selectedSectionTokens: null,
            keyword: $filter->keyword,
        );
        $tasksWithoutSectionFilter = $this->taskRepository->getFiltered($filterWithoutSections);

        // 実際に表示するタスク集合（全選択時はクエリを再実行せず再利用）
        $tasks = $filter->isAllSectionsSelected()
            ? $tasksWithoutSectionFilter
            : $this->taskRepository->getFiltered($filter);

        // 担当班トークン別のタスク件数・グループ一覧を集計
        $sectionTokenTaskCounts = [];
        foreach ($tasksWithoutSectionFilter as $taskItem) {
            $token = $this->resolveSectionTokenForSectionId($taskItem->taskGroup?->section_id);
            $sectionTokenTaskCounts[$token] = ($sectionTokenTaskCounts[$token] ?? 0) + 1;
        }

        $allGroupsBySectionToken = $allGroups->groupBy(
            fn (TaskGroup $group): string => $this->resolveSectionTokenForSectionId($group->section_id)
        );

        // 担当班トグルチップ一覧（未割当あり時は先頭、以降は表示順）
        $sectionFilterOptions = $this->buildSectionFilterOptions(
            $filter,
            $activeSections,
            $allGroupsBySectionToken,
            $sectionTokenTaskCounts,
        );

        // グループ別タスクマップ（空グループも保持してカード表示できるようにする）
        $tasksByGroup = $tasks->groupBy(fn (Task $t): int => (int) $t->task_group_id);

        // 表示対象のタスクグループをフィルタ条件に整合させて構築
        $visibleGroups = $allGroups->filter(function (TaskGroup $group) use ($filter): bool {
            if ($filter->taskGroupId !== null && (int) $group->id !== $filter->taskGroupId) {
                return false;
            }
            if ($filter->isNoSectionsSelected()) {
                return false;
            }
            $groupToken = $this->resolveSectionTokenForSectionId($group->section_id);
            if (! $filter->isSectionTokenSelected($groupToken)) {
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
                $matchesSectionName = $group->section !== null && str_contains(mb_strtolower($group->section->name), $kw);

                return $hasMatchingTasks || $matchesGroupName || $matchesSectionName;
            })->values();
        }

        // 担当班別セクションを構築
        $sectionGroups = $this->buildSectionGroups($visibleGroups, $activeSections, $tasksByGroup);

        // グループ選択セレクト用（担当班別 <optgroup>）
        $groupsBySectionForSelect = $this->buildGroupsBySectionForSelect($allGroups, $activeSections);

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
        $totalSectionOptionsCount = count($sectionFilterOptions);
        $selectedSectionOptionsCount = count(array_filter(
            $sectionFilterOptions,
            fn (TaskSectionFilterOptionDTO $opt): bool => $opt->isSelected
        ));
        $totalSectionsWithGroupsCount = count(array_filter(
            $sectionFilterOptions,
            fn (TaskSectionFilterOptionDTO $opt): bool => ! $opt->isUnassigned && $opt->groupCount > 0
        ));

        $defaultTaskDate = $filter->dateFrom?->toDateString()
            ?? $workspaceContext->timetable?->target_date?->toDateString()
            ?? Carbon::today()->toDateString();

        return [
            'filter' => $filter,
            'workspaceContext' => $workspaceContext,
            'allGroups' => $allGroups,
            'visibleGroups' => $visibleGroups,
            'sectionFilterOptions' => $sectionFilterOptions,
            'sectionGroups' => $sectionGroups,
            'groupsBySectionForSelect' => $groupsBySectionForSelect,
            'tasks' => $tasks,
            'tasksByGroup' => $tasksByGroup,
            'activeSections' => $activeSections,
            'groupOrderMap' => $groupOrderMap,
            'suggestedStartByGroup' => $suggestedStartByGroup,
            'dbRoutineCounts' => $dbRoutineCounts,
            'totalSectionsWithGroupsCount' => $totalSectionsWithGroupsCount,
            'totalSectionOptionsCount' => $totalSectionOptionsCount,
            'selectedSectionOptionsCount' => $selectedSectionOptionsCount,
            'totalGroupsCount' => $totalGroupsCount,
            'unassignedGroupsCount' => $unassignedGroupsCount,
            'totalTasksCount' => $totalTasksCount,
            'defaultTaskDate' => $defaultTaskDate,
            'colorOptions' => SectionPresenter::COLOR_OPTIONS,
            'colorPaletteMap' => SectionPresenter::COLOR_PALETTE_MAP,
            'emojiPresets' => SectionPresenter::EMOJI_PRESETS,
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

            return $task->fresh(['taskGroup.section']) ?? $task;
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

            return $task->fresh(['taskGroup.section']) ?? $task;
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
                ->with('section')
                ->whereIn('id', $dto->taskGroupIds)
                ->ordered()
                ->get();

            if ($groups->isEmpty()) {
                return new Collection;
            }

            $baseAttributes = $dto->toTaskAttributes();
            $attributesList = [];
            foreach ($groups as $group) {
                $groupTaskType = $group->isTimeSlotSection()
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
            if ($group !== null && $group->isTimeSlotSection()) {
                $attributes['task_type'] = TaskType::Spot->value;
            }
        }

        return $attributes;
    }

    /**
     * 担当班IDをトグルフィルター用トークン文字列へ変換
     */
    protected function resolveSectionTokenForSectionId(?int $sectionId): string
    {
        return $sectionId !== null ? (string) $sectionId : 'unassigned';
    }

    /**
     * 担当班複数選択トグルチップ一覧を構築
     *
     * @param  Collection<int, Section>  $activeSections
     * @param  \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, TaskGroup>>  $allGroupsBySectionToken
     * @param  array<string, int>  $sectionTokenTaskCounts
     * @return list<TaskSectionFilterOptionDTO>
     */
    protected function buildSectionFilterOptions(
        TaskFilterDTO $filter,
        Collection $activeSections,
        \Illuminate\Support\Collection $allGroupsBySectionToken,
        array $sectionTokenTaskCounts,
    ): array {
        $options = [];
        $explicitTokens = $filter->selectedSectionTokens ?? [];

        $unassignedGroups = $allGroupsBySectionToken->get('unassigned', collect());
        if ($unassignedGroups->isNotEmpty() || in_array('unassigned', $explicitTokens, true)) {
            $options[] = new TaskSectionFilterOptionDTO(
                token: 'unassigned',
                sectionId: null,
                name: '担当班未設定',
                icon: '⚠️',
                color: 'amber',
                isUnassigned: true,
                isSelected: $filter->isSectionTokenSelected('unassigned'),
                groupCount: $unassignedGroups->count(),
                taskCount: (int) ($sectionTokenTaskCounts['unassigned'] ?? 0),
            );
        }

        $handledTokens = ['unassigned' => true];
        foreach ($activeSections as $section) {
            $token = (string) $section->id;
            $handledTokens[$token] = true;
            $sectionGroups = $allGroupsBySectionToken->get($token, collect());

            if ($sectionGroups->isEmpty() && ! in_array($token, $explicitTokens, true)) {
                continue;
            }

            $options[] = new TaskSectionFilterOptionDTO(
                token: $token,
                sectionId: (int) $section->id,
                name: (string) $section->name,
                icon: $section->presenter()->iconLabel(),
                color: (string) $section->color,
                isUnassigned: false,
                isSelected: $filter->isSectionTokenSelected($token),
                groupCount: $sectionGroups->count(),
                taskCount: (int) ($sectionTokenTaskCounts[$token] ?? 0),
            );
        }

        // 無効化された担当班に属するタスクグループがある場合もチップに表示して取りこぼしを防止
        foreach ($allGroupsBySectionToken as $token => $sectionGroups) {
            $tokenStr = (string) $token;
            if (isset($handledTokens[$tokenStr]) || $sectionGroups->isEmpty()) {
                continue;
            }
            $section = $sectionGroups->first()?->section;
            if ($section === null) {
                continue;
            }

            $options[] = new TaskSectionFilterOptionDTO(
                token: $tokenStr,
                sectionId: (int) $section->id,
                name: (string) $section->name,
                icon: $section->presenter()->iconLabel(),
                color: (string) $section->color,
                isUnassigned: false,
                isSelected: $filter->isSectionTokenSelected($tokenStr),
                groupCount: $sectionGroups->count(),
                taskCount: (int) ($sectionTokenTaskCounts[$tokenStr] ?? 0),
            );
        }

        return $options;
    }

    /**
     * 担当班別のメイン一覧セクション DTO 配列を構築
     *
     * @param  \Illuminate\Support\Collection<int, TaskGroup>  $visibleGroups
     * @param  Collection<int, Section>  $activeSections
     * @param  \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, Task>>  $tasksByGroup
     * @return list<TaskSectionGroupDTO>
     */
    protected function buildSectionGroups(
        \Illuminate\Support\Collection $visibleGroups,
        Collection $activeSections,
        \Illuminate\Support\Collection $tasksByGroup,
    ): array {
        $sections = [];
        $groupsByToken = $visibleGroups->groupBy(
            fn (TaskGroup $group): string => $this->resolveSectionTokenForSectionId($group->section_id)
        );

        $countSectionTasks = static fn (\Illuminate\Support\Collection $groups): int => (int) $groups->sum(
            fn (TaskGroup $group): int => ($tasksByGroup->get($group->id)?->count() ?? 0)
        );

        $unassignedGroups = $groupsByToken->get('unassigned', collect())->values();
        if ($unassignedGroups->isNotEmpty()) {
            $sections[] = new TaskSectionGroupDTO(
                token: 'unassigned',
                section: null,
                title: '担当班未設定',
                icon: '⚠️',
                color: 'amber',
                sectionTypeShortLabel: '未割当',
                sectionTypeIcon: '⚠️',
                sectionTypeBadgeClasses: 'bg-amber-50 text-amber-800 border-amber-300 border-dashed',
                description: '各グループの「担当班未設定（割当）」ボタンから担当班を割り当てられます。',
                isUnassigned: true,
                groups: $unassignedGroups,
                taskCount: $countSectionTasks($unassignedGroups),
                isSingleSameNameGroup: false,
            );
        }

        $handledTokens = ['unassigned' => true];
        foreach ($activeSections as $section) {
            $token = (string) $section->id;
            $handledTokens[$token] = true;
            $sectionGroups = $groupsByToken->get($token, collect())->values();
            if ($sectionGroups->isEmpty()) {
                continue;
            }

            $sections[] = $this->makeAssignedSectionGroup($section, $sectionGroups, $countSectionTasks($sectionGroups));
        }

        foreach ($groupsByToken as $token => $sectionGroups) {
            $tokenStr = (string) $token;
            if (isset($handledTokens[$tokenStr]) || $sectionGroups->isEmpty()) {
                continue;
            }
            $section = $sectionGroups->first()?->section;
            if ($section === null) {
                continue;
            }

            $sections[] = $this->makeAssignedSectionGroup($section, $sectionGroups->values(), $countSectionTasks($sectionGroups));
        }

        return $sections;
    }

    /**
     * 担当班割当済みセクション DTO を生成
     *
     * @param  \Illuminate\Support\Collection<int, TaskGroup>  $sectionGroups
     */
    protected function makeAssignedSectionGroup(
        Section $section,
        \Illuminate\Support\Collection $sectionGroups,
        int $taskCount,
    ): TaskSectionGroupDTO {
        $presenter = $section->presenter();
        $isSingleSameName = $sectionGroups->count() === 1 && $sectionGroups->first()?->name === $section->name;

        return new TaskSectionGroupDTO(
            token: (string) $section->id,
            section: $section,
            title: (string) $section->name,
            icon: $presenter->iconLabel(),
            color: (string) $section->color,
            sectionTypeShortLabel: $presenter->sectionTypeShortLabel(),
            sectionTypeIcon: $presenter->sectionTypeIcon(),
            sectionTypeBadgeClasses: $presenter->sectionTypeBadgeClasses(),
            description: $section->description,
            isUnassigned: false,
            groups: $sectionGroups,
            taskCount: $taskCount,
            isSingleSameNameGroup: $isSingleSameName,
        );
    }

    /**
     * グループ絞り込みセレクト用に担当班別でグルーピングした選択肢配列を生成
     *
     * @param  Collection<int, TaskGroup>  $allGroups
     * @param  Collection<int, Section>  $activeSections
     * @return list<array{label: string, groups: \Illuminate\Support\Collection<int, TaskGroup>}>
     */
    protected function buildGroupsBySectionForSelect(Collection $allGroups, Collection $activeSections): array
    {
        $result = [];
        $grouped = $allGroups->groupBy(
            fn (TaskGroup $group): string => $this->resolveSectionTokenForSectionId($group->section_id)
        );

        $unassigned = $grouped->get('unassigned', collect());
        if ($unassigned->isNotEmpty()) {
            $result[] = [
                'label' => '⚠️ 担当班未設定',
                'groups' => $unassigned->values(),
            ];
        }

        $handled = ['unassigned' => true];
        foreach ($activeSections as $section) {
            $token = (string) $section->id;
            $handled[$token] = true;
            $sectionGroups = $grouped->get($token, collect());
            if ($sectionGroups->isEmpty()) {
                continue;
            }
            $result[] = [
                'label' => $section->presenter()->iconLabel().' '.$section->name,
                'groups' => $sectionGroups->values(),
            ];
        }

        foreach ($grouped as $token => $sectionGroups) {
            $tokenStr = (string) $token;
            if (isset($handled[$tokenStr]) || $sectionGroups->isEmpty()) {
                continue;
            }
            $section = $sectionGroups->first()?->section;
            if ($section === null) {
                continue;
            }
            $result[] = [
                'label' => $section->presenter()->iconLabel().' '.$section->name,
                'groups' => $sectionGroups->values(),
            ];
        }

        return $result;
    }
}
