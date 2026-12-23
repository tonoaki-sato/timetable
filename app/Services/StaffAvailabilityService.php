<?php

namespace App\Services;

use App\DTOs\StaffAvailability\DispatchCandidateDTO;
use App\DTOs\StaffAvailability\StaffBusyIntervalDTO;
use App\DTOs\StaffAvailability\StaffConflictDTO;
use App\DTOs\StaffAvailability\StaffFreeIntervalDTO;
use App\DTOs\StaffAvailability\StaffTimelineRowDTO;
use App\Enums\StaffAvailabilityStatus;
use App\Enums\TaskType;
use App\Models\EditionSectionStaff;
use App\Models\EditionTaskGroupStaff;
use App\Models\FestivalEdition;
use App\Models\SectionDispatch;
use App\Models\Staff;
use App\Models\Task;
use App\Models\Timetable;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\EditionTaskGroupStaffRepositoryInterface;
use App\Repositories\Contracts\SectionDispatchRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class StaffAvailabilityService
{
    public function __construct(
        protected EditionSectionRepositoryInterface $editionSectionRepository,
        protected EditionTaskGroupStaffRepositoryInterface $taskGroupStaffRepository,
        protected TaskRepositoryInterface $taskRepository,
        protected SectionDispatchRepositoryInterface $dispatchRepository,
        protected StaffRepositoryInterface $staffRepository,
    ) {}

    /**
     * 指定開催回次・対象日における全スタッフの稼働・空き時間・兼務競合・応援候補レポートを構築
     *
     * @return array{
     *   windowStartHi: string,
     *   windowEndHi: string,
     *   windowStartMinutes: int,
     *   windowEndMinutes: int,
     *   timeMarkers: array<int, array{label: string, pct: float}>,
     *   timelineRows: array<int, StaffTimelineRowDTO>,
     *   filteredTimelineRows: array<int, StaffTimelineRowDTO>,
     *   dispatchCandidates: array<int, DispatchCandidateDTO>,
     *   hqStandbyCandidates: array<int, DispatchCandidateDTO>,
     *   availableOtherSectionCandidates: array<int, DispatchCandidateDTO>,
     *   conflictCount: int,
     *   referenceTimeHi: string,
     * }
     */
    public function buildDailyReport(
        FestivalEdition $edition,
        Carbon|string $targetDate,
        ?Timetable $timetable = null,
        ?Carbon $referenceTime = null,
        ?string $filterFromHi = null,
        ?string $filterToHi = null,
        ?Collection $editionSections = null,
        ?Collection $tgAssignments = null,
        ?Collection $dayTasks = null,
        ?Collection $activeDispatches = null,
    ): array {
        $date = ($targetDate instanceof Carbon ? $targetDate->copy() : Carbon::parse($targetDate))->startOfDay();
        $dateStr = $date->toDateString();

        $windowStartHi = $this->normalizeHi($timetable?->start_time, '08:00');
        $windowEndHi = $this->normalizeHi($timetable?->end_time, '20:00');
        $windowStartMinutes = $this->hiToMinutes($windowStartHi);
        $windowEndMinutes = $this->hiToMinutes($windowEndHi);
        if ($windowEndMinutes <= $windowStartMinutes) {
            $windowStartMinutes = 8 * 60;
            $windowEndMinutes = 20 * 60;
            $windowStartHi = '08:00';
            $windowEndHi = '20:00';
        }
        $windowDuration = max(1, $windowEndMinutes - $windowStartMinutes);

        $refMinutes = $this->resolveReferenceMinutes($date, $referenceTime, $windowStartMinutes, $windowEndMinutes, $filterFromHi);
        $referenceTimeHi = $this->minutesToHi($refMinutes);

        $editionSections = $editionSections ?? EditionSectionService::orderIntoTree(
            $this->editionSectionRepository->getForEdition($edition)
        );
        $tgAssignments = $tgAssignments ?? $this->taskGroupStaffRepository->getForEdition($edition, $dateStr);
        $dayTasks = $dayTasks ?? $this->taskRepository->getOverlappingDate($dateStr);
        $activeDispatches = $activeDispatches ?? $this->dispatchRepository->getActiveForDate($dateStr);
        $activeDispatchByStaffId = $activeDispatches->keyBy('staff_id');

        $tasksByGroupId = $dayTasks->groupBy('task_group_id');
        $tgAssignmentsByStaffId = $tgAssignments->groupBy('staff_id');

        // スタッフIDごとの所属情報（班長 + 対象日有効メンバー配置）
        $staffMap = [];
        $ledSectionsByStaffId = [];
        $sectionAssignmentsByStaffId = [];

        foreach ($editionSections as $editionSection) {
            if ($editionSection->leadStaff !== null) {
                $sid = (int) $editionSection->leadStaff->id;
                $staffMap[$sid] = $editionSection->leadStaff;
                $ledSectionsByStaffId[$sid][] = $editionSection;
            }

            foreach ($editionSection->staffAssignmentsForDate($dateStr) as $assignment) {
                if ($assignment->staff === null) {
                    continue;
                }
                $sid = (int) $assignment->staff_id;
                $staffMap[$sid] = $assignment->staff;
                $assignment->setRelation('editionSection', $editionSection);
                $sectionAssignmentsByStaffId[$sid][] = $assignment;
            }
        }

        // 班未所属でもタスクグループ担当を持つスタッフを含める
        foreach ($tgAssignments as $tga) {
            if ($tga->staff === null) {
                continue;
            }
            $sid = (int) $tga->staff_id;
            $staffMap[$sid] = $tga->staff;
        }

        $timelineRows = [];
        $conflictCount = 0;
        $hqStandbyCandidates = [];
        $availableOtherSectionCandidates = [];

        foreach ($staffMap as $staffId => $staff) {
            /** @var Staff $staff */
            $ledSections = $ledSectionsByStaffId[$staffId] ?? [];
            $sectionAssignments = $sectionAssignmentsByStaffId[$staffId] ?? [];
            $staffTgAssignments = ($tgAssignmentsByStaffId->get($staffId) ?? collect())->values()->all();

            $isLeader = $ledSections !== [];
            $isHeadquarters = false;
            $isFixed = false;
            $hasDayOfAssignment = false;
            $affiliations = [];

            foreach ($ledSections as $el) {
                if ($el->isHeadquarters()) {
                    $isHeadquarters = true;
                }
                $affiliations[] = [
                    'section_id' => (int) $el->section_id,
                    'section_name' => $el->name,
                    'section_icon' => $el->presenter()->iconLabel(),
                    'is_lead' => true,
                    'is_hq' => $el->isHeadquarters(),
                    'mobility_label' => $el->leadRoleLabel(),
                    'phase_label' => '計画',
                ];
            }

            foreach ($sectionAssignments as $la) {
                /** @var EditionSectionStaff $la */
                $el = $la->editionSection;
                if ($el === null) {
                    continue;
                }
                if ($el->isHeadquarters()) {
                    $isHeadquarters = true;
                }
                if ($la->isFixed() && ! $el->isHeadquarters()) {
                    $isFixed = true;
                }
                if ($la->isDayOf()) {
                    $hasDayOfAssignment = true;
                }
                $affiliations[] = [
                    'section_id' => (int) $el->section_id,
                    'section_name' => $el->name,
                    'section_icon' => $el->presenter()->iconLabel(),
                    'is_lead' => false,
                    'is_hq' => $el->isHeadquarters(),
                    'mobility_label' => $el->isHeadquarters() ? '流動' : $la->mobility_type_enum->shortLabel(),
                    'phase_label' => $la->assignment_phase_enum->shortLabel(),
                ];
            }

            $busyIntervals = $this->buildBusyIntervals(
                $staffTgAssignments,
                $tasksByGroupId,
                $date,
                $windowStartMinutes,
                $windowEndMinutes,
                $windowDuration
            );

            $conflicts = $this->detectConflicts($busyIntervals);
            $conflictCount += count($conflicts);

            $freeIntervals = $this->buildFreeIntervals(
                $busyIntervals,
                $windowStartMinutes,
                $windowEndMinutes,
                $windowDuration
            );

            $totalBusyMinutes = $this->calculateMergedDuration($busyIntervals);
            $totalFreeMinutes = max(0, $windowDuration - $totalBusyMinutes);

            /** @var SectionDispatch|null $activeDispatch */
            $activeDispatch = $activeDispatchByStaffId->get($staffId);

            // 現在時刻でのステータス判定と次タスク算出
            [$currentStatus, $nextTaskStartHi, $minutesUntilNextTask, $nextTaskLabel] = $this->evaluateStatus(
                busyIntervals: $busyIntervals,
                activeDispatch: $activeDispatch,
                isHeadquarters: $isHeadquarters,
                isLeader: $isLeader,
                isFixed: $isFixed,
                hasFlexibleSectionMembership: $this->hasFlexibleMembership($sectionAssignments),
                refMinutes: $refMinutes,
            );

            $row = new StaffTimelineRowDTO(
                staff: $staff,
                sectionAssignments: $sectionAssignments,
                affiliations: $affiliations,
                isLeader: $isLeader,
                isHeadquarters: $isHeadquarters,
                isFixed: $isFixed,
                hasDayOfAssignment: $hasDayOfAssignment,
                taskGroupAssignments: $staffTgAssignments,
                busyIntervals: $busyIntervals,
                freeIntervals: $freeIntervals,
                conflicts: $conflicts,
                activeDispatch: $activeDispatch,
                currentStatus: $currentStatus,
                nextTaskStartHi: $nextTaskStartHi,
                minutesUntilNextTask: $minutesUntilNextTask,
                totalBusyMinutes: $totalBusyMinutes,
                totalFreeMinutes: $totalFreeMinutes,
            );
            $timelineRows[] = $row;

            // 当日応援候補の抽出（本部待機 = 第1候補、空き時間のある他班流動可メンバー = 第2候補）
            if ($currentStatus === StaffAvailabilityStatus::HqStandby) {
                $hqAssignment = $this->pickSourceAssignment($sectionAssignments, preferHq: true);
                if ($hqAssignment?->editionSection !== null) {
                    $hqStandbyCandidates[] = new DispatchCandidateDTO(
                        staff: $staff,
                        sourceSectionId: (int) $hqAssignment->editionSection->section_id,
                        sourceSectionName: $hqAssignment->editionSection->name,
                        sourceSectionIcon: $hqAssignment->editionSection->presenter()->iconLabel(),
                        isHeadquarters: true,
                        availabilityStatus: $currentStatus,
                        freeUntilHi: $nextTaskStartHi,
                        minutesUntilNextTask: $minutesUntilNextTask,
                        nextTaskLabel: $nextTaskLabel,
                        assignmentPhaseLabel: $hqAssignment->assignment_phase_enum->shortLabel(),
                    );
                }
            } elseif ($currentStatus === StaffAvailabilityStatus::Available) {
                $flexAssignment = $this->pickSourceAssignment($sectionAssignments, preferHq: false);
                if ($flexAssignment?->editionSection !== null) {
                    $availableOtherSectionCandidates[] = new DispatchCandidateDTO(
                        staff: $staff,
                        sourceSectionId: (int) $flexAssignment->editionSection->section_id,
                        sourceSectionName: $flexAssignment->editionSection->name,
                        sourceSectionIcon: $flexAssignment->editionSection->presenter()->iconLabel(),
                        isHeadquarters: false,
                        availabilityStatus: $currentStatus,
                        freeUntilHi: $nextTaskStartHi,
                        minutesUntilNextTask: $minutesUntilNextTask,
                        nextTaskLabel: $nextTaskLabel,
                        assignmentPhaseLabel: $flexAssignment->assignment_phase_enum->shortLabel(),
                    );
                }
            }
        }

        // 応援候補を空き時間の長い順（次タスクなしを最優先）にソート
        $sortCandidate = static function (DispatchCandidateDTO $a, DispatchCandidateDTO $b): int {
            $aVal = $a->minutesUntilNextTask ?? PHP_INT_MAX;
            $bVal = $b->minutesUntilNextTask ?? PHP_INT_MAX;
            if ($aVal !== $bVal) {
                return $bVal <=> $aVal;
            }

            return strcmp($a->staff->name, $b->staff->name);
        };
        usort($hqStandbyCandidates, $sortCandidate);
        usort($availableOtherSectionCandidates, $sortCandidate);
        $dispatchCandidates = array_merge($hqStandbyCandidates, $availableOtherSectionCandidates);

        // タイムライン表示順: 本部待機 → 空き時間あり → 定常/スポット稼働中 → 応援派遣中 → 固定/班長
        $statusPriority = static fn (StaffAvailabilityStatus $status): int => match ($status) {
            StaffAvailabilityStatus::HqStandby => 0,
            StaffAvailabilityStatus::Available => 1,
            StaffAvailabilityStatus::BusySpot => 2,
            StaffAvailabilityStatus::BusyRoutine => 3,
            StaffAvailabilityStatus::Dispatched => 4,
            StaffAvailabilityStatus::Pinned => 5,
        };
        usort($timelineRows, static function (StaffTimelineRowDTO $a, StaffTimelineRowDTO $b) use ($statusPriority): int {
            $pa = $statusPriority($a->currentStatus);
            $pb = $statusPriority($b->currentStatus);
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }

            return strcmp($a->staff->name, $b->staff->name);
        });

        // 指定時間帯が空いているスタッフの絞り込み（任意）
        $filteredTimelineRows = $timelineRows;
        $cleanFrom = $this->normalizeOptionalHi($filterFromHi);
        $cleanTo = $this->normalizeOptionalHi($filterToHi);
        if ($cleanFrom !== null && $cleanTo !== null) {
            $fromMin = $this->hiToMinutes($cleanFrom);
            $toMin = $this->hiToMinutes($cleanTo);
            if ($toMin > $fromMin) {
                $filteredTimelineRows = array_values(array_filter(
                    $timelineRows,
                    static function (StaffTimelineRowDTO $row) use ($fromMin, $toMin): bool {
                        if ($row->activeDispatch !== null || $row->currentStatus === StaffAvailabilityStatus::Pinned) {
                            return false;
                        }
                        foreach ($row->busyIntervals as $busy) {
                            if ($busy->startMinutes < $toMin && $busy->endMinutes > $fromMin) {
                                return false;
                            }
                        }

                        return true;
                    }
                ));
            }
        }

        return [
            'windowStartHi' => $windowStartHi,
            'windowEndHi' => $windowEndHi,
            'windowStartMinutes' => $windowStartMinutes,
            'windowEndMinutes' => $windowEndMinutes,
            'timeMarkers' => $this->buildTimeMarkers($windowStartMinutes, $windowEndMinutes, $windowDuration),
            'timelineRows' => $timelineRows,
            'filteredTimelineRows' => $filteredTimelineRows,
            'dispatchCandidates' => $dispatchCandidates,
            'hqStandbyCandidates' => $hqStandbyCandidates,
            'availableOtherSectionCandidates' => $availableOtherSectionCandidates,
            'conflictCount' => $conflictCount,
            'referenceTimeHi' => $referenceTimeHi,
        ];
    }

    /**
     * 指定スタッフが特定時刻に担当タスクグループで稼働中か検証（応援派遣時のガード用）
     */
    public function findActiveTaskForStaffAt(
        FestivalEdition $edition,
        int $staffId,
        Carbon|string $targetDate,
        ?Carbon $at = null,
    ): ?Task {
        $date = ($targetDate instanceof Carbon ? $targetDate->copy() : Carbon::parse($targetDate))->startOfDay();
        $tgAssignments = $this->taskGroupStaffRepository->getForEditionAndStaff((int) $edition->id, $staffId, $date);
        if ($tgAssignments->isEmpty()) {
            return null;
        }

        $groupIds = $tgAssignments->pluck('task_group_id')->map(static fn ($id): int => (int) $id)->unique()->all();
        $checkTime = $at ?? Carbon::now('Asia/Tokyo');
        $ref = $date->copy()->setTime($checkTime->hour, $checkTime->minute, 0);

        $tasks = $this->taskRepository->getOverlappingDate($date->toDateString());
        foreach ($tasks as $task) {
            if (! in_array((int) $task->task_group_id, $groupIds, true)) {
                continue;
            }
            if (! $task->start_at || ! $task->end_at) {
                continue;
            }
            if ($task->start_at->lte($ref) && $ref->lt($task->end_at)) {
                return $task;
            }
        }

        return null;
    }

    /**
     * 新規タスクグループ担当割当時の時間帯重複チェック
     *
     * @return array<int, StaffConflictDTO>
     */
    public function detectConflictsForNewAssignment(
        FestivalEdition $edition,
        int $staffId,
        int $newTaskGroupId,
        ?string $targetDate = null,
    ): array {
        $checkDate = $targetDate;
        if ($checkDate === null) {
            $edition->loadMissing('timetables');
            $checkDate = $edition->timetables->first()?->target_date?->toDateString();
        }
        if ($checkDate === null) {
            return [];
        }

        $date = Carbon::parse($checkDate)->startOfDay();
        $dayTasks = $this->taskRepository->getOverlappingDate($date->toDateString());
        $tasksByGroupId = $dayTasks->groupBy('task_group_id');

        $existingAssignments = $this->taskGroupStaffRepository->getForEditionAndStaff((int) $edition->id, $staffId, $date);
        $intervals = $this->buildBusyIntervals(
            $existingAssignments->all(),
            $tasksByGroupId,
            $date,
            0,
            24 * 60,
            24 * 60
        );

        $newGroupTasks = $tasksByGroupId->get($newTaskGroupId) ?? collect();
        foreach ($newGroupTasks as $task) {
            /** @var Task $task */
            $clipped = $task->clippedRangeCarbonForDate($date);
            $startMin = $clipped['start']->hour * 60 + $clipped['start']->minute;
            $endMin = $clipped['end']->toDateString() > $date->toDateString()
                ? 24 * 60
                : ($clipped['end']->hour * 60 + $clipped['end']->minute);
            if ($endMin <= $startMin) {
                continue;
            }
            $intervals[] = new StaffBusyIntervalDTO(
                taskId: (int) $task->id,
                taskGroupId: $newTaskGroupId,
                taskGroupName: $task->taskGroup?->name ?? 'タスクグループ',
                taskGroupIcon: $task->taskGroup?->presenter()->iconLabel() ?? '📋',
                taskTitle: $task->title,
                taskType: (string) $task->task_type,
                startHi: $this->minutesToHi($startMin),
                endHi: $this->minutesToHi($endMin),
                startMinutes: $startMin,
                endMinutes: $endMin,
                startPct: 0.0,
                widthPct: 0.0,
                isRoutine: $task->isRoutine(),
                isSpot: $task->isSpot(),
                roleLabel: '新規担当',
            );
        }

        return $this->detectConflicts($intervals);
    }

    /**
     * @param  array<int, EditionTaskGroupStaff>  $staffTgAssignments
     * @param  Collection<int, Collection<int, Task>>  $tasksByGroupId
     * @return array<int, StaffBusyIntervalDTO>
     */
    protected function buildBusyIntervals(
        array $staffTgAssignments,
        Collection $tasksByGroupId,
        Carbon $date,
        int $windowStartMinutes,
        int $windowEndMinutes,
        int $windowDuration,
    ): array {
        $intervals = [];
        $seenTaskIds = [];

        foreach ($staffTgAssignments as $assignment) {
            $groupId = (int) $assignment->task_group_id;
            $group = $assignment->taskGroup;
            $groupTasks = $tasksByGroupId->get($groupId) ?? collect();

            foreach ($groupTasks as $task) {
                /** @var Task $task */
                if (isset($seenTaskIds[$task->id])) {
                    continue;
                }
                $seenTaskIds[$task->id] = true;

                $clipped = $task->clippedRangeCarbonForDate($date);
                $rawStart = $clipped['start']->hour * 60 + $clipped['start']->minute;
                $rawEnd = $clipped['end']->toDateString() > $date->toDateString()
                    ? 24 * 60
                    : ($clipped['end']->hour * 60 + $clipped['end']->minute);

                $clampedStart = max($windowStartMinutes, $rawStart);
                $clampedEnd = min($windowEndMinutes, $rawEnd);
                if ($clampedEnd <= $clampedStart) {
                    continue;
                }

                $startPct = round((($clampedStart - $windowStartMinutes) / $windowDuration) * 100, 2);
                $widthPct = round((($clampedEnd - $clampedStart) / $windowDuration) * 100, 2);

                $intervals[] = new StaffBusyIntervalDTO(
                    taskId: (int) $task->id,
                    taskGroupId: $groupId,
                    taskGroupName: $group?->name ?? 'タスクグループ',
                    taskGroupIcon: $group?->presenter()->iconLabel() ?? '📋',
                    taskTitle: $task->title,
                    taskType: (string) $task->task_type,
                    startHi: $this->minutesToHi($rawStart),
                    endHi: $this->minutesToHi($rawEnd),
                    startMinutes: $rawStart,
                    endMinutes: $rawEnd,
                    startPct: $startPct,
                    widthPct: max(1.0, $widthPct),
                    isRoutine: $task->isRoutine(),
                    isSpot: $task->isSpot(),
                    roleLabel: $assignment->role_enum->shortLabel(),
                );
            }
        }

        usort($intervals, static function (StaffBusyIntervalDTO $a, StaffBusyIntervalDTO $b): int {
            if ($a->startMinutes !== $b->startMinutes) {
                return $a->startMinutes <=> $b->startMinutes;
            }

            return $a->endMinutes <=> $b->endMinutes;
        });

        return $intervals;
    }

    /**
     * @param  array<int, StaffBusyIntervalDTO>  $busyIntervals
     * @return array<int, StaffConflictDTO>
     */
    protected function detectConflicts(array $busyIntervals): array
    {
        $conflicts = [];
        $count = count($busyIntervals);

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $a = $busyIntervals[$i];
                $b = $busyIntervals[$j];
                if ($b->startMinutes >= $a->endMinutes) {
                    break;
                }

                $overlapStart = max($a->startMinutes, $b->startMinutes);
                $overlapEnd = min($a->endMinutes, $b->endMinutes);
                if ($overlapEnd <= $overlapStart) {
                    continue;
                }

                $typeA = TaskType::tryFrom($a->taskType) ?? TaskType::Spot;
                $typeB = TaskType::tryFrom($b->taskType) ?? TaskType::Spot;
                $sameType = ! $typeA->allowsOverlapWith($typeB);

                $conflicts[] = new StaffConflictDTO(
                    taskTitleA: $a->taskTitle,
                    taskGroupNameA: $a->taskGroupName,
                    taskTitleB: $b->taskTitle,
                    taskGroupNameB: $b->taskGroupName,
                    overlapStartHi: $this->minutesToHi($overlapStart),
                    overlapEndHi: $this->minutesToHi($overlapEnd),
                    isSameTypeConflict: $sameType,
                );
            }
        }

        return $conflicts;
    }

    /**
     * @param  array<int, StaffBusyIntervalDTO>  $busyIntervals
     * @return array<int, StaffFreeIntervalDTO>
     */
    protected function buildFreeIntervals(
        array $busyIntervals,
        int $windowStartMinutes,
        int $windowEndMinutes,
        int $windowDuration,
    ): array {
        $merged = $this->mergeRanges($busyIntervals, $windowStartMinutes, $windowEndMinutes);
        $free = [];
        $cursor = $windowStartMinutes;

        foreach ($merged as [$start, $end]) {
            if ($start > $cursor) {
                $duration = $start - $cursor;
                $free[] = new StaffFreeIntervalDTO(
                    startHi: $this->minutesToHi($cursor),
                    endHi: $this->minutesToHi($start),
                    startMinutes: $cursor,
                    endMinutes: $start,
                    durationMinutes: $duration,
                    startPct: round((($cursor - $windowStartMinutes) / $windowDuration) * 100, 2),
                    widthPct: round(($duration / $windowDuration) * 100, 2),
                );
            }
            $cursor = max($cursor, $end);
        }

        if ($cursor < $windowEndMinutes) {
            $duration = $windowEndMinutes - $cursor;
            $free[] = new StaffFreeIntervalDTO(
                startHi: $this->minutesToHi($cursor),
                endHi: $this->minutesToHi($windowEndMinutes),
                startMinutes: $cursor,
                endMinutes: $windowEndMinutes,
                durationMinutes: $duration,
                startPct: round((($cursor - $windowStartMinutes) / $windowDuration) * 100, 2),
                widthPct: round(($duration / $windowDuration) * 100, 2),
            );
        }

        return $free;
    }

    /**
     * @param  array<int, StaffBusyIntervalDTO>  $busyIntervals
     * @return array{0: StaffAvailabilityStatus, 1: ?string, 2: ?int, 3: ?string}
     */
    protected function evaluateStatus(
        array $busyIntervals,
        ?SectionDispatch $activeDispatch,
        bool $isHeadquarters,
        bool $isLeader,
        bool $isFixed,
        bool $hasFlexibleSectionMembership,
        int $refMinutes,
    ): array {
        $nextTask = null;
        $activeTask = null;

        foreach ($busyIntervals as $busy) {
            if ($busy->startMinutes <= $refMinutes && $refMinutes < $busy->endMinutes) {
                if ($activeTask === null || $busy->isSpot) {
                    $activeTask = $busy;
                }
            } elseif ($busy->startMinutes > $refMinutes && $nextTask === null) {
                $nextTask = $busy;
            }
        }

        $nextTaskStartHi = $nextTask?->startHi;
        $minutesUntilNext = $nextTask !== null ? ($nextTask->startMinutes - $refMinutes) : null;
        $nextTaskLabel = $nextTask !== null ? "{$nextTask->startHi} {$nextTask->taskTitle}" : null;

        if ($activeDispatch !== null) {
            return [StaffAvailabilityStatus::Dispatched, $nextTaskStartHi, $minutesUntilNext, $nextTaskLabel];
        }

        if ($activeTask !== null) {
            $status = $activeTask->isRoutine
                ? StaffAvailabilityStatus::BusyRoutine
                : StaffAvailabilityStatus::BusySpot;

            return [$status, $nextTaskStartHi, $minutesUntilNext, $nextTaskLabel];
        }

        if ($isHeadquarters && $hasFlexibleSectionMembership) {
            return [StaffAvailabilityStatus::HqStandby, $nextTaskStartHi, $minutesUntilNext, $nextTaskLabel];
        }

        if ($isLeader || $isFixed || ! $hasFlexibleSectionMembership) {
            return [StaffAvailabilityStatus::Pinned, $nextTaskStartHi, $minutesUntilNext, $nextTaskLabel];
        }

        return [StaffAvailabilityStatus::Available, $nextTaskStartHi, $minutesUntilNext, $nextTaskLabel];
    }

    /**
     * @param  array<int, EditionSectionStaff>  $sectionAssignments
     */
    protected function hasFlexibleMembership(array $sectionAssignments): bool
    {
        foreach ($sectionAssignments as $la) {
            if ($la->editionSection?->isHeadquarters() || $la->isFlexible()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, EditionSectionStaff>  $sectionAssignments
     */
    protected function pickSourceAssignment(array $sectionAssignments, bool $preferHq): ?EditionSectionStaff
    {
        foreach ($sectionAssignments as $la) {
            if ($la->editionSection === null) {
                continue;
            }
            if ($preferHq && $la->editionSection->isHeadquarters()) {
                return $la;
            }
            if (! $preferHq && ! $la->editionSection->isHeadquarters() && $la->isFlexible()) {
                return $la;
            }
        }

        return $sectionAssignments[0] ?? null;
    }

    /**
     * @param  array<int, StaffBusyIntervalDTO>  $busyIntervals
     * @return array<int, array{0: int, 1: int}>
     */
    protected function mergeRanges(array $busyIntervals, int $min, int $max): array
    {
        $ranges = [];
        foreach ($busyIntervals as $busy) {
            $s = max($min, $busy->startMinutes);
            $e = min($max, $busy->endMinutes);
            if ($e > $s) {
                $ranges[] = [$s, $e];
            }
        }
        usort($ranges, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        $merged = [];
        foreach ($ranges as [$s, $e]) {
            if ($merged === [] || $s > $merged[count($merged) - 1][1]) {
                $merged[] = [$s, $e];
            } else {
                $merged[count($merged) - 1][1] = max($merged[count($merged) - 1][1], $e);
            }
        }

        return $merged;
    }

    /**
     * @param  array<int, StaffBusyIntervalDTO>  $busyIntervals
     */
    protected function calculateMergedDuration(array $busyIntervals): int
    {
        $merged = $this->mergeRanges($busyIntervals, 0, 24 * 60);
        $total = 0;
        foreach ($merged as [$s, $e]) {
            $total += ($e - $s);
        }

        return $total;
    }

    /**
     * @return array<int, array{label: string, pct: float}>
     */
    protected function buildTimeMarkers(int $windowStartMinutes, int $windowEndMinutes, int $windowDuration): array
    {
        $markers = [];
        $startHour = (int) ceil($windowStartMinutes / 60);
        $endHour = (int) floor($windowEndMinutes / 60);
        $step = ($endHour - $startHour) > 10 ? 2 : 1;

        for ($h = $startHour; $h <= $endHour; $h += $step) {
            $m = $h * 60;
            $markers[] = [
                'label' => sprintf('%02d:00', $h),
                'pct' => round((($m - $windowStartMinutes) / $windowDuration) * 100, 2),
            ];
        }

        return $markers;
    }

    protected function resolveReferenceMinutes(
        Carbon $date,
        ?Carbon $referenceTime,
        int $windowStartMinutes,
        int $windowEndMinutes,
        ?string $filterFromHi,
    ): int {
        $cleanFrom = $this->normalizeOptionalHi($filterFromHi);
        if ($cleanFrom !== null) {
            return $this->hiToMinutes($cleanFrom);
        }

        if ($referenceTime !== null) {
            return $referenceTime->hour * 60 + $referenceTime->minute;
        }

        $now = Carbon::now('Asia/Tokyo');
        if ($date->toDateString() === $now->toDateString()) {
            return $now->hour * 60 + $now->minute;
        }

        // 未来日/過去日は運行開始時刻から1時間後または開始時刻を参照基準に
        return min($windowEndMinutes - 1, $windowStartMinutes);
    }

    protected function normalizeHi(?string $value, string $default): string
    {
        if ($value === null || trim($value) === '') {
            return $default;
        }

        return substr(trim($value), 0, 5);
    }

    protected function normalizeOptionalHi(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $clean = substr(trim($value), 0, 5);

        return preg_match('/^\d{2}:\d{2}$/', $clean) === 1 ? $clean : null;
    }

    protected function hiToMinutes(string $hi): int
    {
        [$h, $m] = array_map('intval', explode(':', substr($hi, 0, 5)));

        return $h * 60 + $m;
    }

    protected function minutesToHi(int $minutes): string
    {
        if ($minutes >= 24 * 60) {
            return '24:00';
        }
        $h = intdiv(max(0, $minutes), 60);
        $m = max(0, $minutes) % 60;

        return sprintf('%02d:%02d', $h, $m);
    }
}
