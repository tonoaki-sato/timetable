<?php

namespace App\Services;

use App\DTOs\Timetable\MatrixColumnDTO;
use App\Models\EditionSection;
use App\Models\Section;
use App\Models\Task;
use App\Presenters\SectionPresenter;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Support\TimeSlotHelper;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TimetableGridService
{
    public function __construct(
        protected TimetableRepositoryInterface $timetableRepository,
        protected EditionSectionRepositoryInterface $editionSectionRepository,
        protected SectionRepositoryInterface $sectionRepository,
        protected TaskRepositoryInterface $taskRepository,
    ) {}

    /**
     * 当日進行表（マトリクス画面）用の全表示データを取得
     *
     * @return array<string, mixed>
     */
    public function getMatrixViewData(
        ?int $selectedTimetableId = null,
        string $timeSlotMode = 'grouped',
        bool $fallbackToClosest = true,
        bool $showAllSections = false,
    ): array {
        $timeSlotMode = $timeSlotMode === 'expanded' ? 'expanded' : 'grouped';
        $timetables = $this->timetableRepository->getSelectableTimetables();

        $selectedTimetable = null;
        if ($selectedTimetableId && $selectedTimetableId > 0) {
            $selectedTimetable = $this->timetableRepository->findById($selectedTimetableId);
        }

        if ($selectedTimetable === null && $fallbackToClosest) {
            $selectedTimetable = $this->timetableRepository->findFirstActiveOrEarliest();
        }

        $tasksBySectionId = [];
        $displaySections = collect();
        $editionSectionsBySectionId = [];
        $unassignedSectionTasks = collect();
        $tasksCount = 0;
        $hasHiddenEmptySections = false;
        $targetDate = $selectedTimetable?->target_date;

        if ($selectedTimetable !== null) {
            $tasks = $targetDate !== null
                ? $this->taskRepository->getOverlappingDate($targetDate)
                : collect();

            $tasksCount = $tasks->count();

            $edition = $selectedTimetable->festivalEdition;
            if ($edition !== null) {
                $editionSections = $this->editionSectionRepository->getForEdition($edition);
                foreach ($editionSections as $el) {
                    $editionSectionsBySectionId[(int) $el->section_id] = $el;
                }
            }

            $allActiveSections = $this->sectionRepository->getActiveOrderedWithParent();
            $taskSectionIds = $tasks
                ->map(static fn (Task $t): ?int => $t->taskGroup?->section_id !== null ? (int) $t->taskGroup->section_id : null)
                ->filter(static fn (?int $id): bool => $id !== null)
                ->unique()
                ->values()
                ->all();

            $resolved = $this->resolveDisplaySections($allActiveSections, $taskSectionIds, $showAllSections);
            $displaySections = $resolved['sections'];
            $hasHiddenEmptySections = $resolved['has_hidden_empty_sections'];

            foreach ($displaySections as $section) {
                $tasksBySectionId[(int) $section->id] = $tasks->filter(
                    static fn (Task $t): bool => $t->taskGroup?->section_id !== null
                        && (int) $t->taskGroup->section_id === (int) $section->id
                )->values();
            }

            $unassignedSectionTasks = $tasks->filter(
                static fn (Task $t): bool => $t->taskGroup?->section_id === null
            )->values();
        }

        $timeSlots = TimeSlotHelper::generateForTimetable($selectedTimetable);
        $columns = $this->buildMatrixColumns($displaySections, $tasksBySectionId, $editionSectionsBySectionId, $timeSlotMode);
        $groupHeaders = $this->buildGroupHeaders($columns);
        $hasTwoTierHeader = collect($columns)->contains(fn (MatrixColumnDTO $col): bool => $col->hasGroupSpan);
        $grid = $this->buildMatrixGrid($timeSlots, $columns, $tasksBySectionId, $targetDate);
        $nowTime = Carbon::now('Asia/Tokyo')->format('H:i');

        return [
            'timetables' => $timetables,
            'selectedTimetable' => $selectedTimetable,
            'hasRoad' => $selectedTimetable !== null && $selectedTimetable->hasRoadPeriods(),
            'hasFestival' => $selectedTimetable !== null && $selectedTimetable->hasFestivalPeriods(),
            'displaySections' => $displaySections,
            'editionSectionsBySectionId' => $editionSectionsBySectionId,
            'tasksBySectionId' => $tasksBySectionId,
            'unassignedSectionTasks' => $unassignedSectionTasks,
            'showAllSections' => $showAllSections,
            'hasHiddenEmptySections' => $hasHiddenEmptySections,
            'timeSlotMode' => $timeSlotMode,
            'columns' => $columns,
            'groupHeaders' => $groupHeaders,
            'hasTwoTierHeader' => $hasTwoTierHeader,
            'timeSlots' => $timeSlots,
            'grid' => $grid,
            'nowTime' => $nowTime,
            'tasksCount' => $tasksCount,
            'colorOptions' => SectionPresenter::COLOR_OPTIONS,
        ];
    }

    /**
     * 進行表の列対象となる担当班を解決
     *
     * @param  Collection<int, Section>  $allActiveSections
     * @param  array<int, int>  $taskSectionIds
     * @return array{sections: Collection<int, Section>, has_hidden_empty_sections: bool}
     */
    public function resolveDisplaySections(Collection $allActiveSections, array $taskSectionIds, bool $showAllSections): array
    {
        $activeIds = $allActiveSections->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $missingTaskSectionIds = array_values(array_diff($taskSectionIds, $activeIds));
        $extraTaskSections = $missingTaskSectionIds !== []
            ? $this->sectionRepository->findByIdsWithParent($missingTaskSectionIds)
            : collect();

        $universe = $allActiveSections->concat($extraTaskSections)->keyBy('id');
        $universeCount = $universe->count();

        if ($showAllSections) {
            $sorted = $universe->sortBy(static fn (Section $l): array => [(int) $l->display_order, (int) $l->id])->values();

            return [
                'sections' => $sorted,
                'has_hidden_empty_sections' => false,
            ];
        }

        $includeIdSet = [];
        foreach ($taskSectionIds as $id) {
            $includeIdSet[$id] = true;
            /** @var Section|null $section */
            $section = $universe->get($id);
            if ($section?->parent_section_id !== null) {
                $parentId = (int) $section->parent_section_id;
                $includeIdSet[$parentId] = true;
                if (! $universe->has($parentId)) {
                    $parent = $this->sectionRepository->findById($parentId);
                    if ($parent !== null) {
                        $universe->put($parentId, $parent);
                    }
                }
            }
        }

        $filtered = $universe
            ->filter(static fn (Section $l): bool => isset($includeIdSet[(int) $l->id]))
            ->sortBy(static fn (Section $l): array => [(int) $l->display_order, (int) $l->id])
            ->values();

        return [
            'sections' => $filtered,
            'has_hidden_empty_sections' => $allActiveSections->count() > $filtered->count() || $universeCount > $filtered->count(),
        ];
    }

    /**
     * 担当班マスター一覧から進行表マトリックス列DTO配列を構築（2階層グループ＋個別時間帯集約対応）
     *
     * @param  Collection<int, Section>  $sections
     * @param  array<int, Collection<int, Task>>  $tasksBySectionId
     * @param  array<int, EditionSection>  $editionSectionsBySectionId
     * @return array<int, MatrixColumnDTO>
     */
    public function buildMatrixColumns(
        Collection $sections,
        array $tasksBySectionId,
        array $editionSectionsBySectionId = [],
        string $timeSlotMode = 'grouped',
    ): array {
        $timeSlotMode = $timeSlotMode === 'expanded' ? 'expanded' : 'grouped';
        $sectionById = $sections->keyBy('id');

        $topLevelFullDay = [];
        $topLevelTimeSlot = [];
        $childrenByParentId = [];

        foreach ($sections as $section) {
            $hasVisibleParent = $section->parent_section_id !== null && $sectionById->has($section->parent_section_id);
            if ($hasVisibleParent) {
                $childrenByParentId[(int) $section->parent_section_id][] = $section;
            } elseif ($section->isTimeSlot()) {
                $topLevelTimeSlot[] = $section;
            } else {
                $topLevelFullDay[] = $section;
            }
        }

        $resolveLeadShortName = static fn (Section $l): string => ($editionSectionsBySectionId[(int) $l->id] ?? null)?->presenter()->leadShortName() ?? '';
        $resolvePdfLeadSuffix = static fn (Section $l): string => ($editionSectionsBySectionId[(int) $l->id] ?? null)?->presenter()->pdfLeadSuffix() ?? '';

        $columns = [];

        foreach ($topLevelFullDay as $parent) {
            $children = collect($childrenByParentId[(int) $parent->id] ?? []);
            $groupKey = 'group-section-'.$parent->id;
            $parentPresenter = $parent->presenter();
            $parentLeadShort = $resolveLeadShortName($parent);
            $parentPdfLead = $resolvePdfLeadSuffix($parent);

            if ($children->isEmpty()) {
                $columns[] = new MatrixColumnDTO(
                    key: 'section-'.$parent->id,
                    columnType: 'full_day',
                    groupKey: $groupKey,
                    groupTitle: $parent->name,
                    groupIcon: $parentPresenter->iconLabel(),
                    groupMatrixIcon: $parentPresenter->matrixIconLabel(),
                    groupLeadShortName: $parentLeadShort,
                    groupPdfLeadSuffix: $parentPdfLead,
                    hasGroupSpan: false,
                    title: $parent->name,
                    icon: $parentPresenter->iconLabel(),
                    matrixIcon: $parentPresenter->matrixIconLabel(),
                    leadShortName: $parentLeadShort,
                    pdfLeadSuffix: $parentPdfLead,
                    primarySection: $parent,
                    sourceSectionIds: [(int) $parent->id],
                    mergedSections: [$parent],
                );

                continue;
            }

            // 親班自身にタスクがある場合はグループ内先頭列として出力（統括専用で0件なら出力しない）
            $parentHasTasks = ($tasksBySectionId[(int) $parent->id] ?? collect())->isNotEmpty();
            if ($parentHasTasks) {
                $columns[] = new MatrixColumnDTO(
                    key: 'section-'.$parent->id,
                    columnType: 'full_day',
                    groupKey: $groupKey,
                    groupTitle: $parent->name,
                    groupIcon: $parentPresenter->iconLabel(),
                    groupMatrixIcon: $parentPresenter->matrixIconLabel(),
                    groupLeadShortName: $parentLeadShort,
                    groupPdfLeadSuffix: $parentPdfLead,
                    hasGroupSpan: true,
                    title: $parent->name,
                    icon: $parentPresenter->iconLabel(),
                    matrixIcon: $parentPresenter->matrixIconLabel(),
                    leadShortName: $parentLeadShort,
                    pdfLeadSuffix: $parentPdfLead,
                    primarySection: $parent,
                    sourceSectionIds: [(int) $parent->id],
                    mergedSections: [$parent],
                    groupParentSectionId: (int) $parent->id,
                );
            }

            // 配下の終日担当子班（個別列）
            foreach ($children->filter(fn (Section $child): bool => $child->isFullDay()) as $fullDayChild) {
                $childPresenter = $fullDayChild->presenter();
                $columns[] = new MatrixColumnDTO(
                    key: 'section-'.$fullDayChild->id,
                    columnType: 'full_day',
                    groupKey: $groupKey,
                    groupTitle: $parent->name,
                    groupIcon: $parentPresenter->iconLabel(),
                    groupMatrixIcon: $parentPresenter->matrixIconLabel(),
                    groupLeadShortName: $parentLeadShort,
                    groupPdfLeadSuffix: $parentPdfLead,
                    hasGroupSpan: true,
                    title: $fullDayChild->name,
                    icon: $childPresenter->iconLabel(),
                    matrixIcon: $childPresenter->matrixIconLabel(),
                    leadShortName: $resolveLeadShortName($fullDayChild),
                    pdfLeadSuffix: $resolvePdfLeadSuffix($fullDayChild),
                    primarySection: $fullDayChild,
                    sourceSectionIds: [(int) $fullDayChild->id],
                    mergedSections: [$fullDayChild],
                    groupParentSectionId: (int) $parent->id,
                );
            }

            // 配下の個別時間帯担当子班（集約1列 or 個別列展開）
            $tsChildren = $children->filter(fn (Section $child): bool => $child->isTimeSlot())->values();
            if ($tsChildren->isNotEmpty()) {
                if ($timeSlotMode === 'grouped') {
                    /** @var Section $firstTs */
                    $firstTs = $tsChildren->first();
                    $columns[] = new MatrixColumnDTO(
                        key: 'agg-'.$parent->id,
                        columnType: 'time_slot_aggregate',
                        groupKey: $groupKey,
                        groupTitle: $parent->name,
                        groupIcon: $parentPresenter->iconLabel(),
                        groupMatrixIcon: $parentPresenter->matrixIconLabel(),
                        groupLeadShortName: $parentLeadShort,
                        groupPdfLeadSuffix: $parentPdfLead,
                        hasGroupSpan: true,
                        title: $parent->name.'（個別時間帯）',
                        icon: '⏱️',
                        matrixIcon: '⏱',
                        leadShortName: '',
                        pdfLeadSuffix: '',
                        primarySection: $firstTs,
                        sourceSectionIds: $tsChildren->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
                        mergedSections: $tsChildren->values()->all(),
                        groupParentSectionId: (int) $parent->id,
                    );
                } else {
                    foreach ($tsChildren as $tsChild) {
                        $childPresenter = $tsChild->presenter();
                        $columns[] = new MatrixColumnDTO(
                            key: 'section-'.$tsChild->id,
                            columnType: 'time_slot_single',
                            groupKey: $groupKey,
                            groupTitle: $parent->name,
                            groupIcon: $parentPresenter->iconLabel(),
                            groupMatrixIcon: $parentPresenter->matrixIconLabel(),
                            groupLeadShortName: $parentLeadShort,
                            groupPdfLeadSuffix: $parentPdfLead,
                            hasGroupSpan: true,
                            title: $tsChild->name,
                            icon: $childPresenter->iconLabel(),
                            matrixIcon: $childPresenter->matrixIconLabel(),
                            leadShortName: $resolveLeadShortName($tsChild),
                            pdfLeadSuffix: $resolvePdfLeadSuffix($tsChild),
                            primarySection: $tsChild,
                            sourceSectionIds: [(int) $tsChild->id],
                            mergedSections: [$tsChild],
                            groupParentSectionId: (int) $parent->id,
                        );
                    }
                }
            }
        }

        // 親班を持たない独立した個別時間帯担当（右端集約 or 個別展開）
        if ($topLevelTimeSlot !== []) {
            $standaloneCollection = collect($topLevelTimeSlot)->values();
            if ($timeSlotMode === 'grouped') {
                /** @var Section $firstStandalone */
                $firstStandalone = $standaloneCollection->first();
                $columns[] = new MatrixColumnDTO(
                    key: 'agg-standalone',
                    columnType: 'time_slot_aggregate',
                    groupKey: 'group-standalone-time-slot',
                    groupTitle: '個別時間帯作業',
                    groupIcon: '⏱️',
                    groupMatrixIcon: '⏱',
                    groupLeadShortName: '',
                    groupPdfLeadSuffix: '',
                    hasGroupSpan: false,
                    title: '個別時間帯作業',
                    icon: '⏱️',
                    matrixIcon: '⏱',
                    leadShortName: '',
                    pdfLeadSuffix: '',
                    primarySection: $firstStandalone,
                    sourceSectionIds: $standaloneCollection->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
                    mergedSections: $standaloneCollection->all(),
                );
            } else {
                foreach ($standaloneCollection as $tsSection) {
                    $tsPresenter = $tsSection->presenter();
                    $columns[] = new MatrixColumnDTO(
                        key: 'section-'.$tsSection->id,
                        columnType: 'time_slot_single',
                        groupKey: 'group-section-'.$tsSection->id,
                        groupTitle: $tsSection->name,
                        groupIcon: $tsPresenter->iconLabel(),
                        groupMatrixIcon: $tsPresenter->matrixIconLabel(),
                        groupLeadShortName: $resolveLeadShortName($tsSection),
                        groupPdfLeadSuffix: $resolvePdfLeadSuffix($tsSection),
                        hasGroupSpan: false,
                        title: $tsSection->name,
                        icon: $tsPresenter->iconLabel(),
                        matrixIcon: $tsPresenter->matrixIconLabel(),
                        leadShortName: $resolveLeadShortName($tsSection),
                        pdfLeadSuffix: $resolvePdfLeadSuffix($tsSection),
                        primarySection: $tsSection,
                        sourceSectionIds: [(int) $tsSection->id],
                        mergedSections: [$tsSection],
                    );
                }
            }
        }

        return $columns;
    }

    /**
     * 進行表2段グループヘッダー定義配列を構築
     *
     * @param  array<int, MatrixColumnDTO>  $columns
     * @return array<int, array{
     *     key: string,
     *     title: string,
     *     icon: string,
     *     matrix_icon: string,
     *     lead_short_name: string,
     *     pdf_lead_suffix: string,
     *     has_group_span: bool,
     *     colspan: int,
     *     column_keys: list<string>,
     *     section_ids: list<int>,
     *     columns: list<MatrixColumnDTO>
     * }>
     */
    public function buildGroupHeaders(array $columns): array
    {
        $groups = [];
        foreach ($columns as $column) {
            $gKey = $column->groupKey;
            if (! isset($groups[$gKey])) {
                $groups[$gKey] = [
                    'key' => $gKey,
                    'title' => $column->groupTitle,
                    'icon' => $column->groupIcon,
                    'matrix_icon' => $column->groupMatrixIcon,
                    'lead_short_name' => $column->groupLeadShortName,
                    'pdf_lead_suffix' => $column->groupPdfLeadSuffix,
                    'has_group_span' => $column->hasGroupSpan,
                    'colspan' => 0,
                    'column_keys' => [],
                    'section_ids' => [],
                    'columns' => [],
                ];
            }

            $groups[$gKey]['colspan']++;
            $groups[$gKey]['column_keys'][] = $column->key;
            $sectionIdsToAdd = $column->sourceSectionIds;
            if ($column->groupParentSectionId !== null) {
                $sectionIdsToAdd[] = $column->groupParentSectionId;
            }
            $groups[$gKey]['section_ids'] = array_values(array_unique(array_merge(
                $groups[$gKey]['section_ids'],
                $sectionIdsToAdd
            )));
            $groups[$gKey]['columns'][] = $column;
        }

        return array_values($groups);
    }

    /**
     * 同一班のタスクリストから、時間帯の全部または一部が重なり合うタスク群（並行タスククラスタ）を構築
     *
     * @param  Collection<int, Task>  $sectionTasks
     * @return array<int, array{start: Carbon, end: Carbon, tasks: Collection<int, Task>}>
     */
    public function buildSectionTaskClusters(Collection $sectionTasks, Carbon|string|null $targetDate = null): array
    {
        $resolveTimes = function (Task $task) use ($targetDate): ?array {
            if (! $task->start_at || ! $task->end_at) {
                return null;
            }
            $date = $targetDate ?? $task->start_at;
            $clipped = $task->clippedTimeRangeForDate($date);
            $sHour = (int) substr($clipped['start'], 0, 2);
            $sMin = (int) substr($clipped['start'], 3, 2);
            $eHour = (int) substr($clipped['end'], 0, 2);
            $eMin = (int) substr($clipped['end'], 3, 2);

            $base = Carbon::today();

            return [
                'start' => $base->copy()->setTime($sHour, $sMin, 0),
                'end' => $eHour >= 24
                    ? $base->copy()->addDay()->startOfDay()
                    : $base->copy()->setTime($eHour, $eMin, 0),
                'start_str' => $clipped['start'],
                'end_str' => $clipped['end'],
            ];
        };

        $sorted = $sectionTasks
            ->filter(fn (Task $t): bool => $t->start_at !== null && $t->end_at !== null)
            ->sort(function (Task $a, Task $b) use ($resolveTimes): int {
                $rA = $resolveTimes($a);
                $rB = $resolveTimes($b);
                if ($rA['start_str'] !== $rB['start_str']) {
                    return $rA['start_str'] <=> $rB['start_str'];
                }
                if ($rA['end_str'] !== $rB['end_str']) {
                    return $rA['end_str'] <=> $rB['end_str'];
                }

                return $a->id <=> $b->id;
            })
            ->values();

        $clusters = [];
        $currentCluster = null;

        foreach ($sorted as $task) {
            $resolved = $resolveTimes($task);
            if ($resolved === null) {
                continue;
            }

            $tStart = $resolved['start'];
            $tEnd = $resolved['end'];

            if ($currentCluster === null) {
                $currentCluster = [
                    'start' => $tStart,
                    'end' => $tEnd,
                    'tasks' => new Collection([$task]),
                ];

                continue;
            }

            if ($tStart->lt($currentCluster['end'])) {
                $currentCluster['tasks']->push($task);
                if ($tEnd->gt($currentCluster['end'])) {
                    $currentCluster['end'] = $tEnd;
                }
            } else {
                $clusters[] = $currentCluster;
                $currentCluster = [
                    'start' => $tStart,
                    'end' => $tEnd,
                    'tasks' => new Collection([$task]),
                ];
            }
        }

        if ($currentCluster !== null) {
            $clusters[] = $currentCluster;
        }

        return $clusters;
    }

    /**
     * スロット × 列DTOのセル情報（タスク・並行タスククラスタ、空枠、rowspan縦結合）を算出
     *
     * @param  array<int, array<string, mixed>>  $timeSlots
     * @param  array<int, MatrixColumnDTO>  $columns
     * @param  array<int, Collection<int, Task>>  $tasksBySection
     * @return array<int, array<string, array{
     *     type: string,
     *     rowspan?: int,
     *     task?: Task,
     *     tasks?: Collection<int, Task>
     * }>>
     */
    public function buildMatrixGrid(array $timeSlots, array $columns, array $tasksBySection, Carbon|string|null $targetDate = null): array
    {
        $grid = [];
        $coveredUntil = [];
        $clustersByColumn = [];
        $renderedClusters = [];

        foreach ($columns as $column) {
            $colTasks = $this->collectTasksForColumn($column, $tasksBySection);
            $coveredUntil[$column->key] = -1;
            $clustersByColumn[$column->key] = $this->buildSectionTaskClusters($colTasks, $targetDate);
            $renderedClusters[$column->key] = [];
        }

        $totalSlots = count($timeSlots);
        $baseDay = Carbon::today();

        foreach ($timeSlots as $sIdx => $slot) {
            $slotTime = $slot['time'];
            $slotCarbon = $baseDay->copy()->setTime((int) substr($slotTime, 0, 2), (int) substr($slotTime, 3, 2), 0);
            $slotEndCarbon = $slotCarbon->copy()->addMinutes(30);

            $grid[$sIdx] = [];

            foreach ($columns as $column) {
                $colKey = $column->key;
                // すでに上位スロットのタスククラスタによって縦結合でカバーされている場合
                if (($coveredUntil[$colKey] ?? -1) >= $sIdx) {
                    $grid[$sIdx][$colKey] = [
                        'type' => 'skip',
                    ];

                    continue;
                }

                $found = $this->findNextMatchingCluster(
                    $clustersByColumn[$colKey],
                    $renderedClusters[$colKey],
                    $slotCarbon,
                    $slotEndCarbon
                );

                if ($found !== null) {
                    $matchedIdx = $found['index'];
                    $matchedCluster = $found['cluster'];
                    $renderedClusters[$colKey][$matchedIdx] = true;

                    $diffMinutes = max(30, $slotCarbon->diffInMinutes($matchedCluster['end'], false));
                    $span = (int) ceil($diffMinutes / 30);

                    // 最大スロット数を超えないように調整
                    $span = min($span, $totalSlots - $sIdx);
                    $span = max(1, $span);

                    $coveredUntil[$colKey] = $sIdx + $span - 1;

                    $grid[$sIdx][$colKey] = [
                        'type' => 'task',
                        'rowspan' => $span,
                        'task' => $matchedCluster['tasks']->first(),
                        'tasks' => $matchedCluster['tasks'],
                    ];
                } else {
                    $grid[$sIdx][$colKey] = [
                        'type' => 'empty',
                        'rowspan' => 1,
                    ];
                }
            }
        }

        return $grid;
    }

    /**
     * PDF出力用：DomPDFの改ページ跨ぎrowspan欠損を防ぐスロット × 列DTOのグリッドセルを算出
     * 全行・全列に必ずセルを出力し、継続タスク・並行タスククラスタは task_continue として表現
     *
     * @param  array<int, array<string, mixed>>  $timeSlots
     * @param  array<int, MatrixColumnDTO>  $columns
     * @param  array<int, Collection<int, Task>>  $tasksBySection
     * @return array<int, array<string, array{
     *     type: string,
     *     task?: Task,
     *     tasks?: Collection<int, Task>,
     *     has_next?: bool
     * }>>
     */
    public function buildPdfMatrixGrid(array $timeSlots, array $columns, array $tasksBySection, Carbon|string|null $targetDate = null): array
    {
        $grid = [];
        $activeCluster = [];
        $clustersByColumn = [];
        $renderedClusters = [];

        foreach ($columns as $column) {
            $colTasks = $this->collectTasksForColumn($column, $tasksBySection);
            $clustersByColumn[$column->key] = $this->buildSectionTaskClusters($colTasks, $targetDate);
            $renderedClusters[$column->key] = [];
        }

        $baseDay = Carbon::today();

        foreach ($timeSlots as $sIdx => $slot) {
            $slotTime = $slot['time'];
            $slotCarbon = $baseDay->copy()->setTime((int) substr($slotTime, 0, 2), (int) substr($slotTime, 3, 2), 0);
            $slotEndCarbon = $slotCarbon->copy()->addMinutes(30);

            $grid[$sIdx] = [];

            foreach ($columns as $column) {
                $colKey = $column->key;
                // 継続中のタスククラスタがあるかチェック
                if (isset($activeCluster[$colKey])) {
                    $cluster = $activeCluster[$colKey];
                    if ($cluster['end']->gt($slotCarbon)) {
                        $hasNext = $cluster['end']->gt($slotEndCarbon);
                        $grid[$sIdx][$colKey] = [
                            'type' => 'task_continue',
                            'task' => $cluster['tasks']->first(),
                            'tasks' => $cluster['tasks'],
                            'has_next' => $hasNext,
                        ];

                        continue;
                    }

                    // クラスタ終了
                    unset($activeCluster[$colKey]);
                }

                // このスロットの時間帯に開始・該当する未描画クラスタを探索
                $found = $this->findNextMatchingCluster(
                    $clustersByColumn[$colKey],
                    $renderedClusters[$colKey],
                    $slotCarbon,
                    $slotEndCarbon
                );

                if ($found !== null) {
                    $matchedIdx = $found['index'];
                    $matchedCluster = $found['cluster'];
                    $renderedClusters[$colKey][$matchedIdx] = true;
                    $activeCluster[$colKey] = $matchedCluster;
                    $hasNext = $matchedCluster['end']->gt($slotEndCarbon);

                    $grid[$sIdx][$colKey] = [
                        'type' => 'task',
                        'task' => $matchedCluster['tasks']->first(),
                        'tasks' => $matchedCluster['tasks'],
                        'has_next' => $hasNext,
                    ];

                    continue;
                }

                $grid[$sIdx][$colKey] = [
                    'type' => 'empty',
                ];
            }
        }

        return $grid;
    }

    /**
     * 列DTOに紐づく全担当班（集約時は複数班）のタスクを統合して取得
     *
     * @param  array<int, Collection<int, Task>>  $tasksBySection
     * @return Collection<int, Task>
     */
    protected function collectTasksForColumn(MatrixColumnDTO $column, array $tasksBySection): Collection
    {
        $merged = new Collection;
        foreach ($column->sourceSectionIds as $sectionId) {
            foreach ($tasksBySection[$sectionId] ?? [] as $task) {
                $merged->push($task);
            }
        }

        return $merged;
    }

    /**
     * 指定スロットの時間帯と重なる未描画の最初のクラスタを検索して返却
     *
     * @param  array<int, array{start: Carbon, end: Carbon, tasks: Collection<int, Task>}>  $clusters
     * @param  array<int, bool>  $renderedFlags
     * @return array{index: int, cluster: array{start: Carbon, end: Carbon, tasks: Collection<int, Task>}}|null
     */
    protected function findNextMatchingCluster(
        array $clusters,
        array $renderedFlags,
        Carbon $slotCarbon,
        Carbon $slotEndCarbon
    ): ?array {
        foreach ($clusters as $cIdx => $cluster) {
            if (isset($renderedFlags[$cIdx])) {
                continue;
            }
            if ($cluster['start']->lt($slotEndCarbon) && $cluster['end']->gt($slotCarbon)) {
                return [
                    'index' => $cIdx,
                    'cluster' => $cluster,
                ];
            }
        }

        return null;
    }
}
