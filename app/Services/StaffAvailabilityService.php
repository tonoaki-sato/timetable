<?php

namespace App\Services;

use App\DTOs\StaffAvailability\DispatchCandidateDTO;
use App\DTOs\StaffAvailability\StaffBusyIntervalDTO;
use App\DTOs\StaffAvailability\StaffConflictDTO;
use App\DTOs\StaffAvailability\StaffFreeIntervalDTO;
use App\DTOs\StaffAvailability\StaffTimelineRowDTO;
use App\Enums\StaffAttendanceStatus;
use App\Enums\StaffAvailabilityStatus;
use App\Enums\TaskType;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use App\Models\SectionDispatch;
use App\Models\Staff;
use App\Models\StaffDayCheckin;
use App\Models\Task;
use App\Models\Timetable;
use App\Repositories\Contracts\EditionSectionRepositoryInterface;
use App\Repositories\Contracts\SectionDispatchRepositoryInterface;
use App\Repositories\Contracts\StaffDayCheckinRepositoryInterface;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class StaffAvailabilityService
{
    public function __construct(
        protected EditionSectionRepositoryInterface $editionSectionRepository,
        protected StaffDayCheckinRepositoryInterface $checkinRepository,
        protected TaskRepositoryInterface $taskRepository,
        protected SectionDispatchRepositoryInterface $dispatchRepository,
    ) {}

    /**
     * 指定開催回次・対象日における全配置スタッフの稼働・空き時間・兼務競合・応援候補レポートを構築
     * 拘束時間帯は所属班（edition_section_staff）→ task_groups.section_id → tasks の1本道から算出する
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
        ?Collection $dayTasks = null,
        ?Collection $activeDispatches = null,
        ?Collection $checkinsByStaffId = null,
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
        $dayTasks = $dayTasks ?? $this->taskRepository->getOverlappingDate($dateStr);
        $activeDispatches = $activeDispatches ?? $this->dispatchRepository->getActiveForDate($dateStr);
        $activeDispatchByStaffId = $activeDispatches->keyBy('staff_id');
        $checkinsByStaffId = $checkinsByStaffId ?? $this->checkinRepository
            ->getForEditionAndDate($edition, $dateStr)
            ->keyBy('staff_id');

        // 担当班IDごとの当日タスク一覧
        $tasksBySectionId = [];
        foreach ($dayTasks as $task) {
            $sectionId = $task->taskGroup?->section_id;
            if ($sectionId === null) {
                continue;
            }
            $tasksBySectionId[(int) $sectionId][] = $task;
        }

        // スタッフIDごとの所属情報（班長・メンバー統一）
        $staffMap = [];
        $sectionAssignmentsByStaffId = [];

        /** @var EditionSection $editionSection */
        foreach ($editionSections as $editionSection) {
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

        $timelineRows = [];
        $conflictCount = 0;
        $hqStandbyCandidates = [];
        $availableOtherSectionCandidates = [];

        foreach ($staffMap as $staffId => $staff) {
            /** @var Staff $staff */
            /** @var array<int, EditionSectionStaff> $sectionAssignments */
            $sectionAssignments = $sectionAssignmentsByStaffId[$staffId] ?? [];
            /** @var StaffDayCheckin|null $checkin */
            $checkin = $checkinsByStaffId->get($staffId);
            $attendanceStatus = $checkin?->attendance_status_enum ?? StaffAttendanceStatus::Unconfirmed;

            $isLeader = false;
            $isHeadquarters = false;
            $isFixed = false;
            $hasDayOfAssignment = false;
            $affiliations = [];

            foreach ($sectionAssignments as $la) {
                $el = $la->editionSection;
                if ($el === null) {
                    continue;
                }
                if ($la->isLeader()) {
                    $isLeader = true;
                }
                if ($el->isHeadquarters()) {
                    $isHeadquarters = true;
                }
                if (! $el->isHeadquarters() && $la->isFixed()) {
                    $isFixed = true;
                }
                if ($la->isDayOf()) {
                    $hasDayOfAssignment = true;
                }
                $affiliations[] = [
                    'section_id' => (int) $el->section_id,
                    'section_name' => $el->name,
                    'section_icon' => $el->presenter()->iconLabel(),
                    'is_lead' => $la->isLeader(),
                    'is_hq' => $el->isHeadquarters(),
                    'role_label' => $la->isLeader() ? $el->leadRoleLabel() : 'メンバー',
                    'mobility_label' => $el->isHeadquarters() ? '流動' : ($la->isFixed() ? '固定' : '流動'),
                    'is_day_of' => $la->isDayOf(),
                ];
            }

            $busyIntervals = $this->buildBusyIntervals(
                $sectionAssignments,
                $tasksBySectionId,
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
                busyIntervals: $busyIntervals,
                freeIntervals: $freeIntervals,
                conflicts: $conflicts,
                activeDispatch: $activeDispatch,
                currentStatus: $currentStatus,
                nextTaskStartHi: $nextTaskStartHi,
                minutesUntilNextTask: $minutesUntilNextTask,
                totalBusyMinutes: $totalBusyMinutes,
                totalFreeMinutes: $totalFreeMinutes,
                attendanceStatus: $attendanceStatus,
            );
            $timelineRows[] = $row;

            // 欠席（absent）スタッフは応援派遣候補から自動除外する
            if ($attendanceStatus->isAbsent()) {
                continue;
            }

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
                        isDayOf: $hqAssignment->isDayOf(),
                        attendanceStatus: $attendanceStatus,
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
                        isDayOf: $flexAssignment->isDayOf(),
                        attendanceStatus: $attendanceStatus,
                    );
                }
            }
        }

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
                        if ($row->attendanceStatus->isAbsent()
                            || $row->activeDispatch !== null
                            || $row->currentStatus === StaffAvailabilityStatus::Pinned) {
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
     * 指定スタッフが特定時刻に所属班のタスクで稼働中か検証（応援派遣時のガード用）
     */
    public function findActiveTaskForStaffAt(
        FestivalEdition $edition,
        int $staffId,
        Carbon|string $targetDate,
        ?Carbon $at = null,
    ): ?Task {
        $date = ($targetDate instanceof Carbon ? $targetDate->copy() : Carbon::parse($targetDate))->startOfDay();
        $dateStr = $date->toDateString();

        $editionSections = $this->editionSectionRepository->getForEdition($edition);
        $assignedSectionIds = [];
        foreach ($editionSections as $editionSection) {
            $hasStaff = $editionSection->staffAssignmentsForDate($dateStr)
                ->contains(static fn (EditionSectionStaff $a): bool => (int) $a->staff_id === $staffId);
            if ($hasStaff) {
                $assignedSectionIds[(int) $editionSection->section_id] = true;
            }
        }

        if ($assignedSectionIds === []) {
            return null;
        }

        $checkTime = $at ?? Carbon::now('Asia/Tokyo');
        $ref = $date->copy()->setTime($checkTime->hour, $checkTime->minute, 0);

        $tasks = $this->taskRepository->getOverlappingDate($dateStr);
        foreach ($tasks as $task) {
            $sectionId = $task->taskGroup?->section_id;
            if ($sectionId === null || ! isset($assignedSectionIds[(int) $sectionId])) {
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
     * 所属班に紐づく当日タスクから拘束時間帯DTO配列を構築
     *
     * @param  array<int, EditionSectionStaff>  $sectionAssignments
     * @param  array<int, array<int, Task>>  $tasksBySectionId
     * @return array<int, StaffBusyIntervalDTO>
     */
    protected function buildBusyIntervals(
        array $sectionAssignments,
        array $tasksBySectionId,
        Carbon $date,
        int $windowStartMinutes,
        int $windowEndMinutes,
        int $windowDuration,
    ): array {
        $intervals = [];
        $seenTaskIds = [];

        foreach ($sectionAssignments as $assignment) {
            $editionSection = $assignment->editionSection;
            if ($editionSection === null) {
                continue;
            }
            $sectionId = (int) $editionSection->section_id;
            $sectionTasks = $tasksBySectionId[$sectionId] ?? [];
            $roleLabel = $assignment->isLeader() ? $editionSection->leadRoleLabel() : 'メンバー';

            foreach ($sectionTasks as $task) {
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
                    taskGroupId: (int) $task->task_group_id,
                    taskGroupName: $task->taskGroup?->name ?? $editionSection->name,
                    taskGroupIcon: $task->taskGroup?->presenter()->iconLabel() ?? $editionSection->presenter()->iconLabel(),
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
                    roleLabel: $roleLabel,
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
            if ($la->isLeader()) {
                continue;
            }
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
            if ($la->editionSection === null || $la->isLeader()) {
                continue;
            }
            if ($preferHq && $la->editionSection->isHeadquarters()) {
                return $la;
            }
            if (! $preferHq && ! $la->editionSection->isHeadquarters() && $la->isFlexible()) {
                return $la;
            }
        }

        foreach ($sectionAssignments as $la) {
            if ($la->editionSection !== null && ! $la->isLeader()) {
                return $la;
            }
        }

        return null;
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
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);
        if (preg_match('/^\d{1,2}:\d{2}/', $trimmed) !== 1) {
            return null;
        }

        return sprintf('%02d:%02d', (int) substr($trimmed, 0, strpos($trimmed, ':')), (int) substr($trimmed, strpos($trimmed, ':') + 1, 2));
    }

    protected function hiToMinutes(string $hi): int
    {
        [$h, $m] = explode(':', $hi);

        return ((int) $h) * 60 + ((int) $m);
    }

    protected function minutesToHi(int $minutes): string
    {
        $clamped = max(0, min(24 * 60, $minutes));

        return sprintf('%02d:%02d', intdiv($clamped, 60), $clamped % 60);
    }
}
