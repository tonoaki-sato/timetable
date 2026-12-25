<?php

namespace App\Services;

use App\DTOs\Staff\MyShiftSectionFilterOptionDTO;
use App\DTOs\Staff\MyShiftTimetableOptionDTO;
use App\DTOs\Staff\MyShiftViewDataDTO;
use App\Models\EditionSection;
use App\Models\SectionDispatch;
use App\Models\Staff;
use App\Models\Task;
use App\Models\Timetable;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Services\Staff\LeaderConsoleDataBuilder;
use Carbon\Carbon;
use Illuminate\Support\Collection as SupportCollection;

class StaffShiftViewService
{
    public function __construct(
        protected StaffRepositoryInterface $staffRepository,
        protected TaskRepositoryInterface $taskRepository,
        protected EditionSectionRepositoryInterface $editionSectionRepository,
        protected TimetableRepositoryInterface $timetableRepository,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected LeaderConsoleDataBuilder $leaderConsoleDataBuilder,
    ) {}

    /**
     * 現場マイタイムテーブル画面表示用データを構築（所属班＋応援派遣＋当日受付）
     */
    public function getMyShiftViewData(Staff $staff, ?string $timetableFilter = null): MyShiftViewDataDTO
    {
        $allLedEditionSections = $this->staffRepository->loadShiftRelationsAndGetLedEditionSections($staff);
        $allSectionAssignments = $staff->editionSectionAssignments;
        $allActiveDispatches = $staff->sectionDispatches->filter(fn (SectionDispatch $d): bool => $d->isDispatched())->values();

        $editionIds = $allSectionAssignments
            ->map(static fn ($a): ?int => $a->editionSection?->festival_edition_id)
            ->filter()
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $dispatchDates = $allActiveDispatches
            ->map(static fn (SectionDispatch $d): ?string => $d->target_date?->toDateString())
            ->filter()
            ->unique()
            ->values()
            ->all();

        $timetables = $this->timetableRepository->getUpcomingForEditionsOrDates(
            Carbon::now()->toDateString(),
            $editionIds,
            $dispatchDates,
        );

        $allAffiliatedByKey = collect();
        foreach ($allSectionAssignments as $assignment) {
            $el = $assignment->editionSection;
            if ($el === null) {
                continue;
            }
            $key = "{$el->festival_edition_id}-{$el->section_id}";
            if (! $allAffiliatedByKey->has($key)) {
                $allAffiliatedByKey->put($key, $el);
            }
        }
        $allAffiliatedEditionSections = $allAffiliatedByKey->values();

        $editionSectionsByEditionAndSection = [];
        $childEditionSectionsByEditionAndParent = [];
        foreach ($timetables->pluck('festival_edition_id')->filter()->unique() as $edId) {
            $edition = $allAffiliatedEditionSections->firstWhere('festival_edition_id', (int) $edId)?->festivalEdition
                ?? $this->editionRepository->findById((int) $edId);
            if ($edition === null) {
                continue;
            }
            $edSections = $this->editionSectionRepository->getForEdition($edition);
            foreach ($edSections as $el) {
                $editionSectionsByEditionAndSection[(int) $edId][(int) $el->section_id] = $el;
                if ($el->section?->parent_section_id !== null) {
                    $childEditionSectionsByEditionAndParent[(int) $edId][(int) $el->section->parent_section_id][] = $el;
                }
            }
        }

        $taskSectionIds = [];
        foreach ($allAffiliatedEditionSections as $el) {
            $taskSectionIds[(int) $el->section_id] = (int) $el->section_id;
        }
        foreach ($allActiveDispatches as $d) {
            $taskSectionIds[(int) $d->target_section_id] = (int) $d->target_section_id;
        }
        foreach ($allLedEditionSections as $ledEl) {
            foreach ($childEditionSectionsByEditionAndParent[(int) $ledEl->festival_edition_id][(int) $ledEl->section_id] ?? [] as $childEl) {
                $taskSectionIds[(int) $childEl->section_id] = (int) $childEl->section_id;
            }
        }

        $allCandidates = collect();
        if ($timetables->isNotEmpty() && $taskSectionIds !== []) {
            $minDate = $timetables->min(static fn (Timetable $t): string => $t->target_date->toDateString());
            $maxDate = $timetables->max(static fn (Timetable $t): string => $t->target_date->toDateString());
            $rangeFrom = Carbon::parse((string) $minDate)->startOfDay();
            $rangeTo = Carbon::parse((string) $maxDate)->addDay()->startOfDay();

            $allCandidates = $this->taskRepository->getOverlappingDateRange($rangeFrom, $rangeTo, array_values($taskSectionIds));
        }

        $allTasksEntries = collect();
        $tasksByTimetableAndSection = [];
        $affiliatedSectionsByTimetableId = [];
        $ledSectionsByTimetableId = [];

        foreach ($timetables as $timetable) {
            $edId = (int) $timetable->festival_edition_id;
            $dStart = $timetable->target_date->copy()->startOfDay();
            $dEnd = $dStart->copy()->addDay();
            $dStr = $dStart->toDateString();

            $dayDispatches = $allActiveDispatches->filter(
                static fn (SectionDispatch $d): bool => $d->target_date?->toDateString() === $dStr
            );

            $dayAffiliatedByKey = collect();
            foreach ($allSectionAssignments as $la) {
                $el = $la->editionSection;
                if ($el === null || (int) $el->festival_edition_id !== $edId) {
                    continue;
                }
                if (! $la->appliesToDate($dStr)) {
                    continue;
                }
                $dayAffiliatedByKey->put((int) $el->section_id, $el);
            }
            $dayAffiliated = $dayAffiliatedByKey->values();

            foreach ($dayDispatches as $dispatch) {
                $targetSectionId = (int) $dispatch->target_section_id;
                if (! $dayAffiliated->contains('section_id', $targetSectionId)) {
                    $targetEl = $editionSectionsByEditionAndSection[$edId][$targetSectionId] ?? null;
                    if ($targetEl !== null) {
                        $dayAffiliated->push($targetEl);
                    }
                }
            }
            $dayAffiliated = $dayAffiliated->sortBy(static fn (EditionSection $el): array => [$el->display_order, (int) $el->section_id])->values();
            $affiliatedSectionsByTimetableId[$timetable->id] = $dayAffiliated;

            $dayLed = $allLedEditionSections
                ->filter(static fn (EditionSection $el): bool => (int) $el->festival_edition_id === $edId && $el->isLedBy((int) $staff->id, $dStr))
                ->values();
            $ledSectionsByTimetableId[$timetable->id] = $dayLed;

            $daySectionLookup = $dayAffiliated->keyBy('section_id');
            foreach ($dayLed as $ledEl) {
                foreach ($childEditionSectionsByEditionAndParent[$edId][(int) $ledEl->section_id] ?? [] as $childEl) {
                    $daySectionLookup->put($childEl->section_id, $childEl);
                }
            }

            foreach ($allCandidates as $task) {
                $sectionId = $task->taskGroup?->section_id;
                if ($sectionId === null || ! $daySectionLookup->has((int) $sectionId)) {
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

                $tasksByTimetableAndSection[$timetable->id][(int) $sectionId] ??= collect();
                $tasksByTimetableAndSection[$timetable->id][(int) $sectionId]->push($task);

                if ($dayAffiliated->contains('section_id', (int) $sectionId)) {
                    $key = "{$timetable->id}-{$task->id}";
                    if (! $allTasksEntries->has($key)) {
                        $cloned = clone $task;
                        $cloned->setAttribute('context_timetable_id', (int) $timetable->id);
                        $cloned->setAttribute('context_timetable', $timetable);
                        $cloned->setAttribute('context_section_id', (int) $sectionId);
                        $cloned->setAttribute('context_edition_section', $dayAffiliated->firstWhere('section_id', (int) $sectionId));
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
            $ledSectionsByTimetableId,
            $activeTimetable?->id
        );

        $affiliatedSections = $showAllTimetables
            ? $allAffiliatedEditionSections
            : ($activeTimetable ? ($affiliatedSectionsByTimetableId[$activeTimetable->id] ?? collect()) : collect());

        $ledSections = $showAllTimetables
            ? $allLedEditionSections
            : ($activeTimetable ? ($ledSectionsByTimetableId[$activeTimetable->id] ?? collect()) : collect());

        $activeDispatches = $showAllTimetables
            ? $allActiveDispatches
            : ($activeTimetable?->target_date
                ? $allActiveDispatches->filter(
                    static fn (SectionDispatch $d): bool => $d->target_date?->toDateString() === $activeTimetable->target_date->toDateString()
                )->values()
                : collect());

        $tasks = $showAllTimetables
            ? $allTasks
            : ($activeTimetable
                ? $allTasks->filter(static fn (Task $t): bool => (int) ($t->getAttribute('context_timetable_id') ?? 0) === $activeTimetable->id)->values()
                : collect());

        $console = $this->leaderConsoleDataBuilder->build(
            staff: $staff,
            activeTimetable: $activeTimetable,
            consoleDate: $activeTimetable?->target_date ?? $timetables->first()?->target_date,
            consoleEditionId: $activeTimetable?->festival_edition_id ?? $timetables->first()?->festival_edition_id,
            ledSections: $ledSections,
            tasksByTimetableAndSection: $tasksByTimetableAndSection,
            editionSectionsByEditionAndSection: $editionSectionsByEditionAndSection,
            childEditionSectionsByEditionAndParent: $childEditionSectionsByEditionAndParent,
        );

        $resolvedTasks = $this->resolveNowAndNextTasks($tasks);
        $groupedTasks = $tasks->groupBy(static function (Task $task): string {
            $timetable = $task->getAttribute('context_timetable');
            if ($timetable instanceof Timetable && $timetable->target_date) {
                $weekday = $timetable->presenter()->weekdayLabel();

                return $timetable->target_date->format('Y年n月j日').($weekday !== '' ? "（{$weekday}）" : '');
            }

            return $task->start_at ? $task->presenter()->dateLabel() : '日付未設定';
        });
        $sectionFilters = $this->buildSectionFilters($tasks, $affiliatedSections);

        return new MyShiftViewDataDTO(
            staff: $staff,
            timetableOptions: $timetableOptions,
            activeTimetable: $activeTimetable,
            canOperateActiveTimetable: $canOperateActiveTimetable,
            isBeforeOperationDayActiveTimetable: $isBeforeOperationDayActiveTimetable,
            allTimetablesReadOnly: $allTimetablesReadOnly,
            showAllTimetables: $showAllTimetables,
            timetableFilterValue: $timetableFilterValue,
            affiliatedSections: $affiliatedSections,
            activeDispatches: $activeDispatches,
            tasks: $tasks,
            groupedTasks: $groupedTasks,
            sectionFilters: $sectionFilters,
            currentTask: $resolvedTasks['current_task'],
            nextTask: $resolvedTasks['next_task'],
            ledSections: $ledSections,
            totalTaskCount: $tasks->count(),
            pendingLeaderRequestCount: $console['pending_leader_request_count'],
            tasksBySectionId: $console['tasks_by_section_id'],
            childEditionSectionsByParentSectionId: $console['child_edition_sections_by_parent_section_id'],
            parentEditionSectionBySectionId: $console['parent_edition_section_by_section_id'],
            incomingDispatchesBySectionId: $console['incoming_dispatches_by_section_id'],
            requestsBySectionId: $console['requests_by_section_id'],
            myCheckin: $console['my_checkin'],
            memberCheckinsByStaffId: $console['member_checkins_by_staff_id'],
        );
    }

    /**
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
     * @param  array<int, SupportCollection<int, EditionSection>>  $ledSectionsByTimetableId
     * @return SupportCollection<int, MyShiftTimetableOptionDTO>
     */
    protected function buildTimetableOptions(
        SupportCollection $timetables,
        SupportCollection $allTasks,
        array $ledSectionsByTimetableId,
        ?int $selectedTimetableId
    ): SupportCollection {
        $todayDate = now()->format('Y-m-d');

        $taskCounts = $allTasks
            ->groupBy(static fn (Task $t): int => (int) ($t->getAttribute('context_timetable_id') ?? 0))
            ->map->count();

        return $timetables->map(function (Timetable $timetable) use (
            $todayDate,
            $taskCounts,
            $ledSectionsByTimetableId,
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
                ledSectionCount: ($ledSectionsByTimetableId[$timetable->id] ?? collect())->count(),
                isSelected: $selectedTimetableId === $timetable->id,
            );
        })->values();
    }

    /**
     * @param  SupportCollection<int, Task>  $tasks
     * @param  SupportCollection<int, EditionSection>  $affiliatedSections
     * @return SupportCollection<int, MyShiftSectionFilterOptionDTO>
     */
    protected function buildSectionFilters(SupportCollection $tasks, SupportCollection $affiliatedSections): SupportCollection
    {
        $sectionMeta = [];
        $sectionLookup = $affiliatedSections->keyBy('section_id');

        foreach ($tasks as $task) {
            $sectionId = (int) ($task->getAttribute('context_section_id') ?? 0);
            $section = $task->getAttribute('context_edition_section') ?? $sectionLookup->get($sectionId);
            if (! $section instanceof EditionSection) {
                continue;
            }

            if (! isset($sectionMeta[$sectionId])) {
                $sectionMeta[$sectionId] = [
                    'section' => $section,
                    'count' => 0,
                ];
            }
            $sectionMeta[$sectionId]['count']++;
        }

        return collect($sectionMeta)
            ->sortBy(static fn (array $item): int => $item['section']->display_order)
            ->map(static fn (array $item): MyShiftSectionFilterOptionDTO => new MyShiftSectionFilterOptionDTO(
                id: (int) $item['section']->section_id,
                name: $item['section']->name,
                icon: $item['section']->icon ?: '📋',
                taskCount: $item['count'],
            ))
            ->values();
    }
}
