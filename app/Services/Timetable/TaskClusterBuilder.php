<?php

namespace App\Services\Timetable;

use App\DTOs\Timetable\MatrixColumnDTO;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TaskClusterBuilder
{
    /**
     * 同一班のタスクリストから、時間帯の全部または一部が重なり合うタスク群（並行タスククラスタ）を構築
     *
     * @param  Collection<int, Task>  $sectionTasks
     * @return array<int, array{start: Carbon, end: Carbon, tasks: Collection<int, Task>}>
     */
    public function buildSectionTaskClusters(Collection $sectionTasks, Carbon|string|null $targetDate = null): array
    {
        $resolveTimes = function (Task $task) use ($targetDate): ?array {
            if (! $task->start_at || ! $task->end_at) {
                return null;
            }
            $date = $targetDate ?? $task->start_at;
            $clipped = $task->clippedTimeRangeForDate($date);
            $sHour = (int) substr($clipped['start'], 0, 2);
            $sMin = (int) substr($clipped['start'], 3, 2);
            $eHour = (int) substr($clipped['end'], 0, 2);
            $eMin = (int) substr($clipped['end'], 3, 2);

            $base = Carbon::today();

            return [
                'start' => $base->copy()->setTime($sHour, $sMin, 0),
                'end' => $eHour >= 24
                    ? $base->copy()->addDay()->startOfDay()
                    : $base->copy()->setTime($eHour, $eMin, 0),
                'start_str' => $clipped['start'],
                'end_str' => $clipped['end'],
            ];
        };

        $sorted = $sectionTasks
            ->filter(fn (Task $t): bool => $t->start_at !== null && $t->end_at !== null)
            ->sort(function (Task $a, Task $b) use ($resolveTimes): int {
                $rA = $resolveTimes($a);
                $rB = $resolveTimes($b);
                if ($rA['start_str'] !== $rB['start_str']) {
                    return $rA['start_str'] <=> $rB['start_str'];
                }
                if ($rA['end_str'] !== $rB['end_str']) {
                    return $rA['end_str'] <=> $rB['end_str'];
                }

                return $a->id <=> $b->id;
            })
            ->values();

        $clusters = [];
        $currentCluster = null;

        foreach ($sorted as $task) {
            $resolved = $resolveTimes($task);
            if ($resolved === null) {
                continue;
            }

            $tStart = $resolved['start'];
            $tEnd = $resolved['end'];

            if ($currentCluster === null) {
                $currentCluster = [
                    'start' => $tStart,
                    'end' => $tEnd,
                    'tasks' => new Collection([$task]),
                ];

                continue;
            }

            if ($tStart->lt($currentCluster['end'])) {
                $currentCluster['tasks']->push($task);
                if ($tEnd->gt($currentCluster['end'])) {
                    $currentCluster['end'] = $tEnd;
                }
            } else {
                $clusters[] = $currentCluster;
                $currentCluster = [
                    'start' => $tStart,
                    'end' => $tEnd,
                    'tasks' => new Collection([$task]),
                ];
            }
        }

        if ($currentCluster !== null) {
            $clusters[] = $currentCluster;
        }

        return $clusters;
    }

    /**
     * 列DTOに紐づく全担当班（集約時は複数班）のタスクを統合して取得
     *
     * @param  array<int, Collection<int, Task>>  $tasksBySection
     * @return Collection<int, Task>
     */
    public function collectTasksForColumn(MatrixColumnDTO $column, array $tasksBySection): Collection
    {
        $merged = new Collection;
        foreach ($column->sourceSectionIds as $sectionId) {
            foreach ($tasksBySection[$sectionId] ?? [] as $task) {
                $merged->push($task);
            }
        }

        return $merged;
    }

    /**
     * 指定スロットの時間帯と重なる未描画の最初のクラスタを検索して返却
     *
     * @param  array<int, array{start: Carbon, end: Carbon, tasks: Collection<int, Task>}>  $clusters
     * @param  array<int, bool>  $renderedFlags
     * @return array{index: int, cluster: array{start: Carbon, end: Carbon, tasks: Collection<int, Task>}}|null
     */
    public function findNextMatchingCluster(
        array $clusters,
        array $renderedFlags,
        Carbon $slotCarbon,
        Carbon $slotEndCarbon
    ): ?array {
        foreach ($clusters as $cIdx => $cluster) {
            if (isset($renderedFlags[$cIdx])) {
                continue;
            }
            if ($cluster['start']->lt($slotEndCarbon) && $cluster['end']->gt($slotCarbon)) {
                return [
                    'index' => $cIdx,
                    'cluster' => $cluster,
                ];
            }
        }

        return null;
    }
}
