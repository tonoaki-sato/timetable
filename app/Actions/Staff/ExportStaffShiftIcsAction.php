<?php

namespace App\Actions\Staff;

use App\Models\Staff;
use App\Models\Task;
use App\Models\Timetable;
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
            ->filter(fn (Task $task): bool => $task->start_at !== null && $task->end_at !== null)
            ->map(function (Task $task) use ($staff): array {
                /** @var Timetable|null $timetable */
                $timetable = $task->getAttribute('context_timetable');
                $sectionName = $task->taskGroup?->section?->name;
                $groupName = $task->taskGroup?->name;

                $prefixParts = [];
                if ($sectionName) {
                    $prefixParts[] = $sectionName;
                }
                if ($groupName && $groupName !== $sectionName) {
                    $prefixParts[] = $groupName;
                }

                $summary = $prefixParts !== []
                    ? '['.implode(' / ', $prefixParts)."] {$task->title}"
                    : $task->title;

                $descLines = [];
                if ($timetable?->name) {
                    $descLines[] = "運行日: {$timetable->name}";
                }
                if ($task->content) {
                    $descLines[] = $task->content;
                }

                return [
                    'uid' => "shift-{$staff->id}-task-{$task->id}@festival-timetable",
                    'summary' => $summary,
                    'start_date' => $task->start_at,
                    'end_date' => $task->end_at,
                    'start_time' => $task->start_at->format('H:i:s'),
                    'end_time' => $task->end_at->format('H:i:s'),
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
