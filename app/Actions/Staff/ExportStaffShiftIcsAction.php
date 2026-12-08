<?php

namespace App\Actions\Staff;

use App\Models\Staff;
use App\Models\TimetableTask;
use App\Services\IcsGeneratorService;
use App\Services\StaffShiftViewService;
use Illuminate\Http\Response;

class ExportStaffShiftIcsAction
{
    public function __construct(
        protected StaffShiftViewService $shiftViewService,
        protected IcsGeneratorService $icsGenerator,
    ) {}

    /**
     * スタッフ所属班・応援先班のスケジュール一覧を .ics レスポンスとして生成
     */
    public function execute(Staff $staff, ?string $timetableFilter = null): Response
    {
        $viewData = $this->shiftViewService->getMyShiftViewData($staff, $timetableFilter);

        $events = $viewData->tasks
            ->filter(fn (TimetableTask $task): bool => ($task->timetableLane?->timetable?->target_date ?? $task->timetable?->target_date) !== null)
            ->map(function (TimetableTask $task) use ($staff): array {
                $timetable = $task->timetableLane?->timetable ?? $task->timetable;
                $laneName = $task->timetableLane?->name;

                $summary = $laneName
                    ? "[{$laneName}] {$task->title}"
                    : $task->title;

                $descLines = [];
                if ($timetable->name) {
                    $descLines[] = "運行日: {$timetable->name}";
                }
                $descLines[] = '必要人員: '.$task->presenter()->requiredPeopleLabel();
                if ($task->content) {
                    $descLines[] = $task->content;
                }

                return [
                    'uid' => "shift-{$staff->id}-task-{$task->id}@festival-timetable",
                    'summary' => $summary,
                    'start_date' => $timetable->target_date,
                    'end_date' => $timetable->target_date,
                    'start_time' => $task->start_time,
                    'end_time' => $task->end_time,
                    'location' => $task->location,
                    'description' => implode("\n", $descLines),
                ];
            })
            ->values()
            ->all();

        $content = $this->icsGenerator->generate(
            events: $events,
            calendarName: "{$staff->name} マイシフト"
        );

        return response($content, 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"myshift_{$staff->id}.ics\"",
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }
}
