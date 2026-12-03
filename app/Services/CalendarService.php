<?php

namespace App\Services;

use App\Enums\ScheduleCategory;
use App\Enums\ScheduleStatus;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Repositories\Contracts\TimetableRepositoryInterface;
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

        // 2. 指定月の本番運行日（タイムテーブル）取得
        $timetables = $this->timetableRepository->getForMonth($year, $month, $search);

        // 日付ごとのイベント辞書を組み立て
        $weeks = [];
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

            // B. スケジュールイベント（会議含む、タイムテーブル連動はAで優先表示済みのためスキップ）をマッピング
            foreach ($schedules as $schedule) {
                if ($schedule->timetable_id !== null) {
                    continue;
                }

                $startStr = $schedule->start_date?->toDateString();
                $endStr = $schedule->end_date?->toDateString() ?? $startStr;

                if ($startStr && $dateStr >= $startStr && $dateStr <= $endStr) {
                    $isPeriod = $schedule->end_date && $startStr !== $endStr;
                    $isPeriodStart = $isPeriod && $startStr === $dateStr;

                    $categoryEnum = ScheduleCategory::tryFrom((string) $schedule->category) ?? ScheduleCategory::Other;
                    $hoverClass = match ($categoryEnum) {
                        ScheduleCategory::Committee => 'hover:bg-indigo-100',
                        ScheduleCategory::Permit => 'hover:bg-amber-100',
                        ScheduleCategory::Briefing => 'hover:bg-sky-100',
                        ScheduleCategory::Operation => 'hover:bg-emerald-100',
                        ScheduleCategory::Other => 'hover:bg-slate-200',
                    };
                    $meta = [
                        'icon' => $categoryEnum->icon(),
                        'label' => $categoryEnum->label(),
                        'class' => $categoryEnum->badgeClasses().' '.$hoverClass,
                    ];

                    $dayEvents[] = [
                        'id' => $schedule->id,
                        'source' => 'schedule',
                        'title' => $schedule->title,
                        'category' => $schedule->category,
                        'category_label' => $meta['label'],
                        'icon' => $meta['icon'],
                        'badge_class' => $meta['class'],
                        'time' => $schedule->presenter()->formattedTimeRange(),
                        'start_time' => $schedule->start_time ? substr($schedule->start_time, 0, 5) : null,
                        'end_time' => $schedule->end_time ? substr($schedule->end_time, 0, 5) : null,
                        'location' => $schedule->location,
                        'staff_id' => $schedule->staff_id,
                        'staff_name' => $schedule->assignee?->name,
                        'has_unassigned_host' => $schedule->staff_id === null,
                        'is_period' => $isPeriod,
                        'is_period_start' => $isPeriodStart,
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
            }

            $weekIndex = (int) floor($i / 7);
            $weeks[$weekIndex][] = [
                'date' => $dateStr,
                'day' => (int) $currentCellDate->day,
                'isCurrentMonth' => $isCurrentMonth,
                'isToday' => $isToday,
                'dayOfWeek' => $dayOfWeek,
                'events' => $dayEvents,
            ];

            $currentCellDate->addDay();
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
}
