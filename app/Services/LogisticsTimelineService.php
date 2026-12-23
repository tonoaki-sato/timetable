<?php

namespace App\Services;

use App\Enums\LogisticsOperationStatus;
use App\Enums\LogisticsOperatorType;
use App\Models\FestivalEdition;
use App\Models\LogisticsOperation;
use App\Models\Section;
use App\Models\Timetable;
use App\Repositories\Contracts\LogisticsOperationRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Support\TimeSlotHelper;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class LogisticsTimelineService
{
    public function __construct(
        protected LogisticsOperationRepositoryInterface $operationRepository,
        protected SectionRepositoryInterface $sectionRepository,
    ) {}

    /**
     * 班別・作業主体別 搬入出タイムライン画面用の表示データを構築
     *
     * @return array<string, mixed>
     */
    public function getTimelineViewData(FestivalEdition $edition): array
    {
        $edition->loadMissing('timetables');
        $operations = $this->operationRepository->getForEdition($edition);
        $activeSections = $this->sectionRepository->getActiveOrdered();

        $timetablesByDate = $edition->timetables
            ->filter(fn (Timetable $t): bool => $t->target_date !== null)
            ->keyBy(fn (Timetable $t): string => $t->target_date->format('Y-m-d'));

        $dates = $operations
            ->pluck('target_date')
            ->filter()
            ->map(fn ($date): string => $date->format('Y-m-d'))
            ->merge($timetablesByDate->keys())
            ->unique()
            ->sort()
            ->values();

        $day1Date = $timetablesByDate->keys()->sort()->first();
        $day2Date = $timetablesByDate->keys()->sort()->skip(1)->first() ?? $day1Date;

        $actorRows = $this->buildActorRows($operations, $activeSections);
        $weekdayNames = ['日', '月', '火', '水', '木', '金', '土'];

        $dateBlocks = [];
        foreach ($dates as $dateStr) {
            $dateOps = $operations->filter(
                fn (LogisticsOperation $op): bool => $op->target_date?->format('Y-m-d') === $dateStr
            )->values();

            /** @var Timetable|null $matchedTimetable */
            $matchedTimetable = $timetablesByDate->get($dateStr);
            $timeSlots = $this->generateTimelineSlotsForDate($dateOps, $matchedTimetable);
            $grid = $this->buildTimelineGrid($timeSlots, $actorRows, $dateOps);
            $unspecifiedTimeOps = $dateOps->filter(
                fn (LogisticsOperation $op): bool => blank($op->start_time)
            )->values();

            $carbonDate = Carbon::parse($dateStr);

            $dateBlocks[] = [
                'date' => $dateStr,
                'date_formatted' => $carbonDate->format('Y年m月d日')." ({$weekdayNames[$carbonDate->dayOfWeek]})",
                'label' => $this->resolveTimelineDateLabel($dateStr, $day1Date, $day2Date),
                'is_festival_day' => $matchedTimetable !== null,
                'operations_count' => $dateOps->count(),
                'time_slots' => $timeSlots,
                'grid' => $grid,
                'unspecified_time_operations' => $unspecifiedTimeOps,
            ];
        }

        $unspecifiedDateOperations = $operations->filter(
            fn (LogisticsOperation $op): bool => $op->target_date === null
        )->values();

        return [
            'edition' => $edition,
            'operations' => $operations,
            'actorRows' => $actorRows,
            'dateBlocks' => $dateBlocks,
            'unspecifiedDateOperations' => $unspecifiedDateOperations,
            'totalCount' => $operations->count(),
            'plannedCount' => $operations->where('status', LogisticsOperationStatus::Planned->value)->count(),
            'inProgressCount' => $operations->where('status', LogisticsOperationStatus::InProgress->value)->count(),
            'completedCount' => $operations->where('status', LogisticsOperationStatus::Completed->value)->count(),
        ];
    }

    /**
     * 縦軸となる「担当班・作業主体」行一覧を構築
     *
     * @param  Collection<int, LogisticsOperation>  $operations
     * @param  Collection<int, Section>  $activeSections
     * @return array<int, array<string, mixed>>
     */
    private function buildActorRows(Collection $operations, Collection $activeSections): array
    {
        $rows = [];

        $hasEventCompanyOps = $operations->contains(
            fn (LogisticsOperation $op): bool => $op->operator_type_enum === LogisticsOperatorType::EventCompany && $op->section_id === null
        );
        if ($hasEventCompanyOps || $operations->isEmpty()) {
            $rows[] = [
                'key' => 'event_company',
                'label' => 'イベント会社',
                'icon' => '🏢',
                'badge_class' => 'bg-sky-50 text-sky-800 border-sky-200',
                'operator_type' => LogisticsOperatorType::EventCompany->value,
                'section_id' => null,
            ];
        }

        $usedSectionIds = $operations->pluck('section_id')->filter()->unique()->map(fn (mixed $id): int => (int) $id)->all();
        $sectionsById = $activeSections->keyBy('id');

        foreach ($usedSectionIds as $sectionId) {
            $section = $sectionsById->get($sectionId) ?? $operations->firstWhere('section_id', $sectionId)?->section;
            if ($section !== null) {
                $rows[] = [
                    'key' => 'section_'.$section->id,
                    'label' => $section->name,
                    'icon' => $section->icon ?: '🏷️',
                    'badge_class' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
                    'operator_type' => 'committee',
                    'section_id' => (int) $section->id,
                ];
            }
        }

        $hasUnassignedCommittee = $operations->contains(
            fn (LogisticsOperation $op): bool => $op->operator_type_enum !== LogisticsOperatorType::EventCompany && $op->section_id === null
        );
        if ($hasUnassignedCommittee) {
            $rows[] = [
                'key' => 'committee_unassigned',
                'label' => '委員会（班未指定）',
                'icon' => '👥',
                'badge_class' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                'operator_type' => 'committee',
                'section_id' => null,
            ];
        }

        return $rows;
    }

    /**
     * 作業がどの縦軸キーに属するか解決
     */
    private function resolveActorKey(LogisticsOperation $operation): string
    {
        if ($operation->section_id !== null) {
            return 'section_'.$operation->section_id;
        }

        if ($operation->operator_type_enum === LogisticsOperatorType::EventCompany) {
            return 'event_company';
        }

        return 'committee_unassigned';
    }

    /**
     * 日付ラベルを判定
     */
    private function resolveTimelineDateLabel(string $dateStr, ?string $day1Date, ?string $day2Date): string
    {
        if ($day1Date === null) {
            return '搬入出実施日';
        }

        if ($dateStr === $day1Date) {
            return '本祭 1日目';
        }

        if ($day2Date !== null && $dateStr === $day2Date) {
            return '本祭 2日目';
        }

        $diffFromDay1 = (int) Carbon::parse($day1Date)->diffInDays(Carbon::parse($dateStr), false);

        return match (true) {
            $diffFromDay1 === -1 => '前日準備',
            $diffFromDay1 < -1 => '事前準備',
            default => '翌日撤収・回収',
        };
    }

    /**
     * 特定日付における30分刻みの時間スロット配列を生成
     *
     * @param  Collection<int, LogisticsOperation>  $dateOps
     * @return array<int, array{time: string}>
     */
    private function generateTimelineSlotsForDate(Collection $dateOps, ?Timetable $timetable): array
    {
        $minMinutes = null;
        $maxMinutes = null;

        if ($timetable !== null) {
            if (! empty($timetable->start_time)) {
                $minMinutes = TimeSlotHelper::hhmmToMinutes(substr((string) $timetable->start_time, 0, 5));
            }
            if (! empty($timetable->end_time)) {
                $maxMinutes = TimeSlotHelper::hhmmToMinutes(substr((string) $timetable->end_time, 0, 5));
            }
        }

        foreach ($dateOps as $op) {
            if (! blank($op->start_time)) {
                $startMins = TimeSlotHelper::hhmmToMinutes(substr((string) $op->start_time, 0, 5));
                $minMinutes = $minMinutes === null ? $startMins : min($minMinutes, $startMins);

                $endMins = ! blank($op->end_time)
                    ? TimeSlotHelper::hhmmToMinutes(substr((string) $op->end_time, 0, 5))
                    : $startMins + 30;
                $maxMinutes = $maxMinutes === null ? $endMins : max($maxMinutes, $endMins);
            }
        }

        $minMinutes ??= TimeSlotHelper::hhmmToMinutes('08:00');
        $maxMinutes ??= TimeSlotHelper::hhmmToMinutes('18:00');

        $startSlotMins = (int) (floor($minMinutes / 30) * 30);
        $endSlotMins = (int) (ceil($maxMinutes / 30) * 30);

        if ($endSlotMins <= $startSlotMins) {
            $endSlotMins = $startSlotMins + 30;
        }

        $slots = [];
        for ($mins = $startSlotMins; $mins < $endSlotMins; $mins += 30) {
            $slots[] = ['time' => TimeSlotHelper::minutesToHhmm($mins)];
        }

        return $slots;
    }

    /**
     * 担当班・作業主体ごとのガントチャートグリッドを構築
     *
     * @param  array<int, array{time: string}>  $timeSlots
     * @param  array<int, array<string, mixed>>  $actorRows
     * @param  Collection<int, LogisticsOperation>  $dateOps
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function buildTimelineGrid(array $timeSlots, array $actorRows, Collection $dateOps): array
    {
        $grid = [];
        $totalSlots = count($timeSlots);

        foreach ($actorRows as $actorRow) {
            $actorKey = $actorRow['key'];
            $rowGrid = [];
            $coveredUntil = -1;

            $timedOps = $dateOps->filter(
                fn (LogisticsOperation $op): bool => $this->resolveActorKey($op) === $actorKey && ! blank($op->start_time)
            )->values();

            foreach ($timeSlots as $sIdx => $slot) {
                if ($coveredUntil >= $sIdx) {
                    $rowGrid[$sIdx] = ['type' => 'skip'];

                    continue;
                }

                $slotStartMins = TimeSlotHelper::hhmmToMinutes($slot['time']);
                $slotEndMins = $slotStartMins + 30;

                $match = $timedOps->first(function (LogisticsOperation $op) use ($slotStartMins, $slotEndMins): bool {
                    $pStart = TimeSlotHelper::hhmmToMinutes(substr((string) $op->start_time, 0, 5));

                    return $pStart >= $slotStartMins && $pStart < $slotEndMins;
                });

                if (! $match) {
                    $match = $timedOps->first(function (LogisticsOperation $op) use ($slotStartMins): bool {
                        $pStart = TimeSlotHelper::hhmmToMinutes(substr((string) $op->start_time, 0, 5));
                        $pEnd = ! blank($op->end_time)
                            ? TimeSlotHelper::hhmmToMinutes(substr((string) $op->end_time, 0, 5))
                            : $pStart + 30;

                        return $pStart <= $slotStartMins && $pEnd > $slotStartMins;
                    });
                }

                if ($match) {
                    $pStart = TimeSlotHelper::hhmmToMinutes(substr((string) $match->start_time, 0, 5));
                    $pEnd = ! blank($match->end_time)
                        ? TimeSlotHelper::hhmmToMinutes(substr((string) $match->end_time, 0, 5))
                        : $pStart + 30;

                    if ($pEnd <= $pStart) {
                        $pEnd = $pStart + 30;
                    }

                    $spanStartMins = max($slotStartMins, $pStart);
                    $durationMins = max(30, $pEnd - $spanStartMins);
                    $colspan = (int) ceil($durationMins / 30);
                    $colspan = max(1, min($colspan, $totalSlots - $sIdx));

                    $coveredUntil = $sIdx + $colspan - 1;

                    $rowGrid[$sIdx] = [
                        'type' => 'operation',
                        'colspan' => $colspan,
                        'operation' => $match,
                        'badge_bg' => $match->presenter()->ganttBadgeClass(),
                    ];
                } else {
                    $rowGrid[$sIdx] = ['type' => 'empty'];
                }
            }

            $grid[$actorKey] = $rowGrid;
        }

        return $grid;
    }
}
