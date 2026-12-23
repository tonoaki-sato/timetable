<?php

namespace App\Services;

use App\DTOs\NowTasksContext;
use App\Models\EditionLane;
use App\Models\Task;
use App\Models\Timetable;
use App\Repositories\Contracts\TaskRepositoryInterface;
use Carbon\Carbon;

class NowTasksService
{
    public function __construct(
        protected ?TaskRepositoryInterface $taskRepository = null,
    ) {
        $this->taskRepository ??= app(TaskRepositoryInterface::class);
    }

    /**
     * 現在（または指定日時）の進行中タスク状況を日時ベースで一括取得
     */
    public function getCurrentContext(?Carbon $now = null): NowTasksContext
    {
        $now = $now ?? Carbon::now('Asia/Tokyo');
        $todayStr = $now->toDateString();
        $currentTimeLabel = $now->format('H:i');

        $timetable = Timetable::query()
            ->whereDate('target_date', $todayStr)
            ->orderBy('id')
            ->first();

        $ongoingTasks = $this->taskRepository->getOngoingAt($now);

        if ($timetable === null && $ongoingTasks->isEmpty()) {
            return new NowTasksContext(
                isMainEventDay: false,
                activeTimetable: null,
                tasks: collect(),
                currentTimeLabel: $currentTimeLabel,
                actionUrl: route('tasks.index', ['date' => $todayStr]),
            );
        }

        // 当日運行日の開催回次体制があれば班長表示用に紐づけマップを作成
        $laneLeadMap = [];
        if ($timetable?->festival_edition_id !== null) {
            $editionLanes = EditionLane::query()
                ->where('festival_edition_id', $timetable->festival_edition_id)
                ->with(['lane', 'leadStaff'])
                ->get();
            foreach ($editionLanes as $el) {
                $laneLeadMap[(int) $el->lane_id] = $el;
            }
        }

        $nowTasks = $ongoingTasks
            ->sort(function (Task $a, Task $b): int {
                if ($a->is_critical !== $b->is_critical) {
                    return $b->is_critical <=> $a->is_critical;
                }

                if ($a->isSpot() !== $b->isSpot()) {
                    return $b->isSpot() <=> $a->isSpot();
                }

                $startCmp = ($a->start_at?->getTimestamp() ?? 0) <=> ($b->start_at?->getTimestamp() ?? 0);
                if ($startCmp !== 0) {
                    return $startCmp;
                }

                $endCmp = ($a->end_at?->getTimestamp() ?? 0) <=> ($b->end_at?->getTimestamp() ?? 0);
                if ($endCmp !== 0) {
                    return $endCmp;
                }

                return $a->id <=> $b->id;
            })
            ->each(function (Task $task) use ($laneLeadMap): void {
                $laneId = $task->taskGroup?->lane_id;
                if ($laneId !== null && isset($laneLeadMap[(int) $laneId])) {
                    $task->setAttribute('context_edition_lane', $laneLeadMap[(int) $laneId]);
                }
            })
            ->values();

        return new NowTasksContext(
            isMainEventDay: $timetable !== null,
            activeTimetable: $timetable,
            tasks: $nowTasks,
            currentTimeLabel: $currentTimeLabel,
            actionUrl: $timetable !== null
                ? route('timetable.index', ['timetable_id' => $timetable->id])
                : route('tasks.index', ['date' => $todayStr]),
        );
    }
}
