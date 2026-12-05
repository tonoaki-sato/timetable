<?php

namespace App\Services;

use App\Enums\ScheduleCategory;
use App\Enums\ScheduleStatus;
use App\Models\Schedule;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class CalendarService
{
    public function __construct(
        protected ScheduleRepositoryInterface $scheduleRepository,
        protected TimetableRepositoryInterface $timetableRepository,
        protected StaffRepositoryInterface $staffRepository
    ) {}

    /**
     * 統合月間カレンダー表示に必要なデータ一式の取得・組み立て
     *
     * @return array<string, mixed>
     */
    public function getMonthCalendarViewData(
        int $year,
        int $month,
        ?string $category = null,
        ?string $status = null,
        ?string $search = null,
        ?int $staffId = null
    ): array {
        $firstDay = Carbon::createFromDate($year, $month, 1);
        $daysInMonth = $firstDay->daysInMonth;
        $startDayOfWeek = $firstDay->dayOfWeek; // 0=Sun, 1=Mon, ..., 6=Sat

        // グリッド開始日（日曜始まり）
        $gridStart = $firstDay->copy()->subDays($startDayOfWeek);
        $totalCells = (int) (ceil(($startDayOfWeek + $daysInMonth) / 7) * 7);

        // 1. 指定月のスケジュール取得（会議・協議・説明会・設営等すべて含む）
        $schedules = $this->scheduleRepository->getForMonth($year, $month, $category, $status, $staffId, $search);

        // 2. 指定月の本番運行日（タイムテーブル）取得（絞り込み時は「運行」または全区分時のみ）
        $timetables = ($category === null || $category === ScheduleCategory::Operation->value)
            ? $this->timetableRepository->getForMonth($year, $month, $search)
            : new Collection;

        // 複数日期間スケジュールと単日スケジュールを分離しつつ、週単位のカレンダーデータを構築
        $periodSchedules = [];
        foreach ($schedules as $schedule) {
            if ($schedule->timetable_id !== null) {
                continue;
            }

            $startStr = $schedule->start_date?->toDateString();
            $endStr = $schedule->end_date?->toDateString() ?? $startStr;

            if ($startStr && $endStr && $endStr > $startStr) {
                $periodSchedules[] = $this->buildScheduleEventPayload($schedule, $startStr, $endStr, $startStr, true);
            }
        }

        // 日付ごとのイベント辞書を組み立て
        $weekDays = [];
        $currentCellDate = $gridStart->copy();
        $todayStr = now()->toDateString();

        for ($i = 0; $i < $totalCells; $i++) {
            $dateStr = $currentCellDate->toDateString();
            $dayOfWeek = $currentCellDate->dayOfWeek;
            $isCurrentMonth = (int) $currentCellDate->month === $month;
            $isToday = $dateStr === $todayStr;

            $dayEvents = [];

            // A. 本番運行日（タイムテーブル）を最優先マッピング
            foreach ($timetables as $timetable) {
                if ($timetable->target_date?->toDateString() === $dateStr) {
                    $dayEvents[] = [
                        'id' => $timetable->id,
                        'source' => 'timetable',
                        'title' => $timetable->name,
                        'category' => 'operation',
                        'category_label' => 'まつり本番運行日',
                        'icon' => '🏮',
                        'badge_class' => 'bg-rose-100 text-rose-800 border-rose-300 hover:bg-rose-200 font-bold',
                        'time' => $timetable->start_time ? substr($timetable->start_time, 0, 5).' 〜 '.substr($timetable->end_time ?? '', 0, 5) : null,
                        'start_time' => substr($timetable->start_time ?? '', 0, 5),
                        'end_time' => $timetable->end_time ? substr($timetable->end_time, 0, 5) : null,
                        'location' => '会場一帯',
                        'staff_id' => null,
                        'staff_name' => null,
                        'has_unassigned_host' => false,
                        'is_period' => false,
                        'date' => $dateStr,
                        'start_date' => $dateStr,
                        'end_date' => null,
                        'status' => $timetable->status,
                        'status_label' => $timetable->presenter()->statusLabel(),
                        'description' => $timetable->description,
                        'has_announcement' => false,
                        'share_text' => null,
                        'show_url' => route('timetables.show', $timetable),
                        'edit_url' => route('timetables.show', $timetable),
                    ];
                }
            }

            // B. 単日スケジュールイベント（複数日期間イベントは週単位の期間バー層に分離、タイムテーブル連動はAで優先表示済み）
            foreach ($schedules as $schedule) {
                if ($schedule->timetable_id !== null) {
                    continue;
                }

                $startStr = $schedule->start_date?->toDateString();
                $endStr = $schedule->end_date?->toDateString() ?? $startStr;

                if ($startStr && $endStr && $endStr === $startStr && $dateStr === $startStr) {
                    $dayEvents[] = $this->buildScheduleEventPayload($schedule, $startStr, $endStr, $dateStr, false);
                }
            }

            $weekIndex = (int) floor($i / 7);
            $weekDays[$weekIndex][] = [
                'date' => $dateStr,
                'day' => (int) $currentCellDate->day,
                'isCurrentMonth' => $isCurrentMonth,
                'isToday' => $isToday,
                'dayOfWeek' => $dayOfWeek,
                'events' => $dayEvents,
            ];

            $currentCellDate->addDay();
        }

        $weeks = [];
        foreach ($weekDays as $days) {
            $weekStart = $days[0]['date'];
            $weekEnd = $days[6]['date'];

            $weeks[] = [
                'week_start' => $weekStart,
                'week_end' => $weekEnd,
                'days' => $days,
                'spanLanes' => $this->buildWeekSpanLanes($periodSchedules, $weekStart, $weekEnd),
            ];
        }

        $prevCarbon = $firstDay->copy()->subMonth();
        $nextCarbon = $firstDay->copy()->addMonth();

        $categoryOptions = [];
        foreach (ScheduleCategory::cases() as $categoryEnum) {
            $categoryOptions[$categoryEnum->value] = [
                'key' => $categoryEnum->value,
                'name' => $categoryEnum->label(),
                'icon' => $categoryEnum->icon(),
            ];
        }

        return [
            'calendarWeeks' => $weeks,
            'currentYear' => $year,
            'currentMonth' => $month,
            'prevYear' => $prevCarbon->year,
            'prevMonth' => $prevCarbon->month,
            'nextYear' => $nextCarbon->year,
            'nextMonth' => $nextCarbon->month,
            'categoryOptions' => $categoryOptions,
            'availableYears' => range($year - 2, $year + 2),
            'categories' => ScheduleCategory::options(),
            'statuses' => ScheduleStatus::options(),
            'staffs' => $this->staffRepository->getActiveStaffList(),
        ];
    }

    /**
     * スケジュールイベントのモーダル・カレンダー共通ペイロード配列を生成
     *
     * @return array<string, mixed>
     */
    private function buildScheduleEventPayload(
        Schedule $schedule,
        string $startStr,
        string $endStr,
        string $dateStr,
        bool $isPeriod,
    ): array {
        $categoryEnum = ScheduleCategory::tryFrom((string) $schedule->category);
        $badgeClass = $categoryEnum !== null
            ? $categoryEnum->badgeClasses().' '.$categoryEnum->hoverClasses()
            : 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200';

        return [
            'id' => $schedule->id,
            'source' => 'schedule',
            'title' => $schedule->title,
            'category' => $schedule->category,
            'category_label' => $categoryEnum?->label() ?? (string) $schedule->category,
            'icon' => $categoryEnum?->icon() ?? '📌',
            'badge_class' => $badgeClass,
            'time' => $schedule->presenter()->formattedTimeRange(),
            'start_time' => $schedule->start_time ? substr($schedule->start_time, 0, 5) : null,
            'end_time' => $schedule->end_time ? substr($schedule->end_time, 0, 5) : null,
            'location' => $schedule->location,
            'staff_id' => $schedule->staff_id,
            'staff_name' => $schedule->assignee?->name,
            'has_unassigned_host' => $schedule->staff_id === null,
            'is_period' => $isPeriod,
            'is_period_start' => $isPeriod && $startStr === $dateStr,
            'date' => $dateStr,
            'start_date' => $startStr,
            'end_date' => $endStr,
            'status' => $schedule->status,
            'status_label' => $schedule->presenter()->statusLabel(),
            'description' => $schedule->description,
            'has_announcement' => (bool) $schedule->has_announcement,
            'share_text' => $schedule->has_announcement ? $schedule->presenter()->shareText() : null,
            'update_url' => route('schedules.update', $schedule),
            'ics_url' => route('schedules.ics', $schedule),
            'index_url' => route('schedules.index', [
                'tab' => 'all',
                'search' => $schedule->title,
                'detail' => $schedule->id,
            ]),
            'is_linked_to_timetable' => false,
            'timetable_show_url' => null,
        ];
    }

    /**
     * 1週間分の複数日期間スケジュールをクリッピングし、重なりを避けてレーン分割する
     *
     * @param  array<int, array<string, mixed>>  $periodSchedules
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function buildWeekSpanLanes(array $periodSchedules, string $weekStart, string $weekEnd): array
    {
        $weekStartCarbon = Carbon::parse($weekStart);
        $bars = [];

        foreach ($periodSchedules as $event) {
            $startStr = (string) $event['start_date'];
            $endStr = (string) $event['end_date'];

            if ($startStr > $weekEnd || $endStr < $weekStart) {
                continue;
            }

            $clipStart = $startStr > $weekStart ? $startStr : $weekStart;
            $clipEnd = $endStr < $weekEnd ? $endStr : $weekEnd;

            $startCol = (int) $weekStartCarbon->diffInDays(Carbon::parse($clipStart)) + 1;
            $endCol = (int) $weekStartCarbon->diffInDays(Carbon::parse($clipEnd)) + 1;
            $span = $endCol - $startCol + 1;

            $startsInWeek = $startStr >= $weekStart;
            $endsInWeek = $endStr <= $weekEnd;

            $leftEdgeClass = $startsInWeek ? 'rounded-l-md ml-1 border-l' : 'rounded-l-none ml-0 border-l-0';
            $rightEdgeClass = $endsInWeek ? 'rounded-r-md mr-1 border-r' : 'rounded-r-none mr-0 border-r-0';

            $bars[] = [
                'id' => $event['id'],
                'source' => $event['source'],
                'title' => $event['title'],
                'badge_class' => $event['badge_class'],
                'start_date' => $startStr,
                'end_date' => $endStr,
                'start_col' => $startCol,
                'end_col' => $endCol,
                'span' => $span,
                'starts_in_week' => $startsInWeek,
                'ends_in_week' => $endsInWeek,
                'col_start_class' => $this->colStartClass($startCol),
                'col_span_class' => $this->colSpanClass($span),
                'rounding_class' => $leftEdgeClass.' '.$rightEdgeClass,
                'event' => $event,
            ];
        }

        usort($bars, static function (array $a, array $b): int {
            return [$a['start_col'], -$a['span'], $a['start_date'], $a['id']]
                <=> [$b['start_col'], -$b['span'], $b['start_date'], $b['id']];
        });

        $lanes = [];
        $laneEndCols = [];

        foreach ($bars as $bar) {
            $placed = false;
            foreach ($laneEndCols as $laneIndex => $lastEndCol) {
                if ($bar['start_col'] > $lastEndCol) {
                    $lanes[$laneIndex][] = $bar;
                    $laneEndCols[$laneIndex] = $bar['end_col'];
                    $placed = true;
                    break;
                }
            }

            if (! $placed) {
                $lanes[] = [$bar];
                $laneEndCols[] = $bar['end_col'];
            }
        }

        return $lanes;
    }

    /**
     * Tailwind CSS v4 静的スキャン対応の col-start-* クラスを返す
     */
    private function colStartClass(int $col): string
    {
        return match ($col) {
            1 => 'col-start-1',
            2 => 'col-start-2',
            3 => 'col-start-3',
            4 => 'col-start-4',
            5 => 'col-start-5',
            6 => 'col-start-6',
            default => 'col-start-7',
        };
    }

    /**
     * Tailwind CSS v4 静的スキャン対応の col-span-* クラスを返す
     */
    private function colSpanClass(int $span): string
    {
        return match ($span) {
            1 => 'col-span-1',
            2 => 'col-span-2',
            3 => 'col-span-3',
            4 => 'col-span-4',
            5 => 'col-span-5',
            6 => 'col-span-6',
            default => 'col-span-7',
        };
    }
}
