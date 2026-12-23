<?php

namespace App\Services;

use App\DTOs\Task\CreateCommonTaskDTO;
use App\DTOs\Task\TaskFilterDTO;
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
        $tasks = $this->taskRepository->getFiltered($filter);

        // グループ別タスクマップ（空グループも保持してカード表示できるようにする）
        $tasksByGroup = $tasks->groupBy(fn (Task $t): int => (int) $t->task_group_id);

        // 表示対象のタスクグループをフィルタ条件に整合させて構築
        $visibleGroups = $allGroups->filter(function (TaskGroup $group) use ($filter): bool {
            $groupToken = $this->resolveSectionTokenForSectionId($group->section_id);

            return $filter->matchesSectionToken($groupToken);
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

        // 担当班選択セレクト用（区分別 <optgroup>）
        $sectionSelectGroups = $this->buildSectionsForSelect($allGroups, $activeSections);

        $suggestedStartByGroup = [];
        foreach ($allGroups as $group) {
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
        $totalSectionsWithGroupsCount = $allGroups->pluck('section_id')
            ->filter(fn (?int $id): bool => $id !== null)
            ->unique()
            ->count();
        $hasUnassignedSectionOption = $unassignedGroupsCount > 0 || $filter->isUnassignedSectionSelected();

        $defaultTaskDate = $filter->dateFrom?->toDateString()
            ?? $workspaceContext->timetable?->target_date?->toDateString()
            ?? Carbon::today()->toDateString();

        return [
            'filter' => $filter,
            'workspaceContext' => $workspaceContext,
            'allGroups' => $allGroups,
            'sectionGroups' => $sectionGroups,
            'sectionSelectGroups' => $sectionSelectGroups,
            'hasUnassignedSectionOption' => $hasUnassignedSectionOption,
            'tasks' => $tasks,
            'tasksByGroup' => $tasksByGroup,
            'activeSections' => $activeSections,
            'suggestedStartByGroup' => $suggestedStartByGroup,
            'dbRoutineCounts' => $dbRoutineCounts,
            'totalSectionsWithGroupsCount' => $totalSectionsWithGroupsCount,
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
     * 担当班IDを絞り込み用トークン文字列へ変換
     */
    protected function resolveSectionTokenForSectionId(?int $sectionId): string
    {
        return $sectionId !== null ? (string) $sectionId : 'unassigned';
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
     * 担当班絞り込みセレクト用に区分別（終日担当 / 個別時間帯担当 / 無効な担当班）でグルーピングした選択肢配列を生成
     *
     * @param  Collection<int, TaskGroup>  $allGroups
     * @param  Collection<int, Section>  $activeSections
     * @return list<array{label: string, sections: \Illuminate\Support\Collection<int, Section>}>
     */
    protected function buildSectionsForSelect(Collection $allGroups, Collection $activeSections): array
    {
        $result = [];

        $fullDaySections = $activeSections->filter(fn (Section $section): bool => $section->isFullDay())->values();
        if ($fullDaySections->isNotEmpty()) {
            $result[] = [
                'label' => '🗓️ 終日担当',
                'sections' => $fullDaySections,
            ];
        }

        $timeSlotSections = $activeSections->filter(fn (Section $section): bool => $section->isTimeSlot())->values();
        if ($timeSlotSections->isNotEmpty()) {
            $result[] = [
                'label' => '⏱️ 個別時間帯担当',
                'sections' => $timeSlotSections,
            ];
        }

        $activeIds = $activeSections->pluck('id')->all();
        $inactiveLinkedSections = $allGroups
            ->map(fn (TaskGroup $group): ?Section => $group->section)
            ->filter(fn (?Section $section): bool => $section !== null && ! in_array($section->id, $activeIds, true))
            ->unique('id')
            ->values();

        if ($inactiveLinkedSections->isNotEmpty()) {
            $result[] = [
                'label' => '無効な担当班',
                'sections' => $inactiveLinkedSections,
            ];
        }

        return $result;
    }
}
