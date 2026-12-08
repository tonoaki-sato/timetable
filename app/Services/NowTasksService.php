<?php

namespace App\Services;

use App\DTOs\NowTasksContext;
use App\Models\Timetable;
use App\Models\TimetableTask;
use Carbon\Carbon;

class NowTasksService
{
    /**
     * 現在（または指定日時）の進行中タスク状況を時刻ベースで一括取得
     */
    public function getCurrentContext(?Carbon $now = null): NowTasksContext
    {
        $now = $now ?? Carbon::now('Asia/Tokyo');
        $todayStr = $now->toDateString();
        $currentTime = $now->format('H:i:s');
        $currentTimeLabel = $now->format('H:i');

        $timetable = Timetable::with([
            'tasks.timetableLane.lane',
            'tasks.timetableLane.leadStaff',
        ])
            ->whereDate('target_date', $todayStr)
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();

        if ($timetable === null) {
            return new NowTasksContext(
                isMainEventDay: false,
                activeTimetable: null,
                tasks: collect(),
                currentTimeLabel: $currentTimeLabel,
                actionUrl: route('timetables.index'),
            );
        }

        $nowTasks = $timetable->tasks
            ->filter(function (TimetableTask $task) use ($currentTime): bool {
                $start = (string) $task->start_time;
                $end = (string) $task->end_time;

                if ($start === '' || $end === '') {
                    return false;
                }

                if ($start === $end) {
                    return $start <= $currentTime && $currentTime <= $end;
                }

                return $start <= $currentTime && $currentTime < $end;
            })
            ->sort(function (TimetableTask $a, TimetableTask $b): int {
                if ($a->is_critical !== $b->is_critical) {
                    return $b->is_critical <=> $a->is_critical;
                }

                // 同時優先度内ではスポットタスクを定常タスクより上位に表示
                if ($a->isSpot() !== $b->isSpot()) {
                    return $b->isSpot() <=> $a->isSpot();
                }

                if ($a->start_time !== $b->start_time) {
                    return $a->start_time <=> $b->start_time;
                }

                if ($a->end_time !== $b->end_time) {
                    return $a->end_time <=> $b->end_time;
                }

                return $a->id <=> $b->id;
            })
            ->values();

        return new NowTasksContext(
            isMainEventDay: true,
            activeTimetable: $timetable,
            tasks: $nowTasks,
            currentTimeLabel: $currentTimeLabel,
            actionUrl: route('timetable.index', ['timetable_id' => $timetable->id]),
        );
    }
}
