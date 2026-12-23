<?php

namespace App\Services;

use App\DTOs\NextTasksContext;
use App\Models\EditionSection;
use App\Models\Task;
use App\Models\Timetable;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Carbon\Carbon;

class NextTasksService
{
    public const int DEFAULT_LIMIT = 6;

    public function __construct(
        protected ?TaskRepositoryInterface $taskRepository = null,
    ) {
        $this->taskRepository ??= app(TaskRepositoryInterface::class);
    }

    /**
     * 現在（または指定日時）における次に控えるタスク状況を日時ベースで一括取得
     */
    public function getCurrentContext(?Carbon $now = null, int $limit = self::DEFAULT_LIMIT): NextTasksContext
    {
        $now = $now ?? Carbon::now('Asia/Tokyo');
        $todayStr = $now->toDateString();
        $endOfDay = $now->copy()->endOfDay();

        $timetable = Timetable::query()
            ->whereDate('target_date', $todayStr)
            ->orderBy('id')
            ->first();

        $upcoming = $this->taskRepository->getUpcomingAfter($now, $endOfDay, 0);

        if ($timetable === null && $upcoming->isEmpty()) {
            return new NextTasksContext(
                isMainEventDay: false,
                activeTimetable: null,
                tasks: collect(),
                totalNextCount: 0,
                nextStartTimeLabel: null,
                remainingTimeLabel: null,
                actionUrl: route('tasks.index', ['date' => $todayStr]),
            );
        }

        $sectionLeadMap = [];
        if ($timetable?->festival_edition_id !== null) {
            $editionSections = EditionSection::query()
                ->where('festival_edition_id', $timetable->festival_edition_id)
                ->with(['section', 'staffAssignments.staff'])
                ->get();
            foreach ($editionSections as $el) {
                $sectionLeadMap[(int) $el->section_id] = $el;
            }
        }

        $allNextTasks = $upcoming
            ->sort(function (Task $a, Task $b): int {
                $startCmp = ($a->start_at?->getTimestamp() ?? 0) <=> ($b->start_at?->getTimestamp() ?? 0);
                if ($startCmp !== 0) {
                    return $startCmp;
                }

                if ($a->is_critical !== $b->is_critical) {
                    return $b->is_critical <=> $a->is_critical;
                }

                if ($a->isSpot() !== $b->isSpot()) {
                    return $b->isSpot() <=> $a->isSpot();
                }

                $endCmp = ($a->end_at?->getTimestamp() ?? 0) <=> ($b->end_at?->getTimestamp() ?? 0);
                if ($endCmp !== 0) {
                    return $endCmp;
                }

                return $a->id <=> $b->id;
            })
            ->each(function (Task $task) use ($sectionLeadMap): void {
                $sectionId = $task->taskGroup?->section_id;
                if ($sectionId !== null && isset($sectionLeadMap[(int) $sectionId])) {
                    $task->setAttribute('context_edition_section', $sectionLeadMap[(int) $sectionId]);
                }
            })
            ->values();

        $totalNextCount = $allNextTasks->count();
        $tasks = $limit > 0 ? $allNextTasks->take($limit)->values() : $allNextTasks;

        $nextStartTimeLabel = null;
        $remainingTimeLabel = null;

        /** @var Task|null $firstTask */
        $firstTask = $allNextTasks->first();
        if ($firstTask !== null && $firstTask->start_at !== null) {
            $nextStartTimeLabel = $firstTask->start_at->format('H:i');
            $remainingTimeLabel = $this->formatRemainingTime($now, $firstTask->start_at);
        }

        return new NextTasksContext(
            isMainEventDay: $timetable !== null,
            activeTimetable: $timetable,
            tasks: $tasks,
            totalNextCount: $totalNextCount,
            nextStartTimeLabel: $nextStartTimeLabel,
            remainingTimeLabel: $remainingTimeLabel,
            actionUrl: $timetable !== null
                ? route('timetable.index', ['timetable_id' => $timetable->id])
                : route('tasks.index', ['date' => $todayStr]),
        );
    }

    /**
     * 現在日時から次のタスク開始日時までの残り時間ラベルを算出
     */
    public function formatRemainingTime(Carbon $now, Carbon|string $startAt): string
    {
        if ($startAt instanceof Carbon) {
            $targetTime = $startAt->copy();
        } else {
            $parts = explode(':', $startAt);
            $hour = (int) ($parts[0] ?? 0);
            $minute = (int) ($parts[1] ?? 0);
            $second = (int) ($parts[2] ?? 0);
            $targetTime = $now->copy()->setTime($hour, $minute, $second);
        }

        $diffSeconds = max(1, (int) $now->diffInSeconds($targetTime, false));
        $diffMinutes = max(1, (int) ceil($diffSeconds / 60));

        if ($diffMinutes < 60) {
            return "あと {$diffMinutes}分後 開始";
        }

        $hours = intdiv($diffMinutes, 60);
        $mins = $diffMinutes % 60;

        if ($mins > 0) {
            return "あと {$hours}時間{$mins}分後 開始";
        }

        return "あと {$hours}時間後 開始";
    }
}
