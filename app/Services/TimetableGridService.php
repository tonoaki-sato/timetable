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
use App\Services\Timetable\TaskClusterBuilder;
use App\Services\Timetable\TimetableMatrixColumnBuilder;
use App\Services\Timetable\TimetableMatrixGridBuilder;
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
        protected TimetableMatrixColumnBuilder $columnBuilder,
        protected TaskClusterBuilder $clusterBuilder,
        protected TimetableMatrixGridBuilder $gridBuilder,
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
        return $this->columnBuilder->buildMatrixColumns($sections, $tasksBySectionId, $editionSectionsBySectionId, $timeSlotMode);
    }

    /**
     * @param  array<int, MatrixColumnDTO>  $columns
     * @return array<int, array<string, mixed>>
     */
    public function buildGroupHeaders(array $columns): array
    {
        return $this->columnBuilder->buildGroupHeaders($columns);
    }

    /**
     * @param  Collection<int, Task>  $sectionTasks
     * @return array<int, array{start: Carbon, end: Carbon, tasks: Collection<int, Task>}>
     */
    public function buildSectionTaskClusters(Collection $sectionTasks, Carbon|string|null $targetDate = null): array
    {
        return $this->clusterBuilder->buildSectionTaskClusters($sectionTasks, $targetDate);
    }

    /**
     * @param  array<int, array<string, mixed>>  $timeSlots
     * @param  array<int, MatrixColumnDTO>  $columns
     * @param  array<int, Collection<int, Task>>  $tasksBySection
     * @return array<int, array<string, array{type: string, rowspan?: int, task?: Task, tasks?: Collection<int, Task>}>>
     */
    public function buildMatrixGrid(array $timeSlots, array $columns, array $tasksBySection, Carbon|string|null $targetDate = null): array
    {
        return $this->gridBuilder->buildMatrixGrid($timeSlots, $columns, $tasksBySection, $targetDate);
    }

    /**
     * @param  array<int, array<string, mixed>>  $timeSlots
     * @param  array<int, MatrixColumnDTO>  $columns
     * @param  array<int, Collection<int, Task>>  $tasksBySection
     * @return array<int, array<string, array{type: string, task?: Task, tasks?: Collection<int, Task>, has_next?: bool}>>
     */
    public function buildPdfMatrixGrid(array $timeSlots, array $columns, array $tasksBySection, Carbon|string|null $targetDate = null): array
    {
        return $this->gridBuilder->buildPdfMatrixGrid($timeSlots, $columns, $tasksBySection, $targetDate);
    }
}
