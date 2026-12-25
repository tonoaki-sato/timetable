<?php

namespace App\Services\Timetable;

use App\DTOs\Timetable\MatrixColumnDTO;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TimetableMatrixGridBuilder
{
    public function __construct(
        protected TaskClusterBuilder $clusterBuilder,
    ) {}

    /**
     * スロット × 列DTOのセル情報（タスク・並行タスククラスタ、空枠、rowspan縦結合）を算出
     *
     * @param  array<int, array<string, mixed>>  $timeSlots
     * @param  array<int, MatrixColumnDTO>  $columns
     * @param  array<int, Collection<int, Task>>  $tasksBySection
     * @return array<int, array<string, array{
     *     type: string,
     *     rowspan?: int,
     *     task?: Task,
     *     tasks?: Collection<int, Task>
     * }>>
     */
    public function buildMatrixGrid(array $timeSlots, array $columns, array $tasksBySection, Carbon|string|null $targetDate = null): array
    {
        $grid = [];
        $coveredUntil = [];
        $clustersByColumn = [];
        $renderedClusters = [];

        foreach ($columns as $column) {
            $colTasks = $this->clusterBuilder->collectTasksForColumn($column, $tasksBySection);
            $coveredUntil[$column->key] = -1;
            $clustersByColumn[$column->key] = $this->clusterBuilder->buildSectionTaskClusters($colTasks, $targetDate);
            $renderedClusters[$column->key] = [];
        }

        $totalSlots = count($timeSlots);
        $baseDay = Carbon::today();

        foreach ($timeSlots as $sIdx => $slot) {
            $slotTime = $slot['time'];
            $slotCarbon = $baseDay->copy()->setTime((int) substr($slotTime, 0, 2), (int) substr($slotTime, 3, 2), 0);
            $slotEndCarbon = $slotCarbon->copy()->addMinutes(30);

            $grid[$sIdx] = [];

            foreach ($columns as $column) {
                $colKey = $column->key;
                if (($coveredUntil[$colKey] ?? -1) >= $sIdx) {
                    $grid[$sIdx][$colKey] = ['type' => 'skip'];

                    continue;
                }

                $found = $this->clusterBuilder->findNextMatchingCluster(
                    $clustersByColumn[$colKey],
                    $renderedClusters[$colKey],
                    $slotCarbon,
                    $slotEndCarbon
                );

                if ($found !== null) {
                    $matchedIdx = $found['index'];
                    $matchedCluster = $found['cluster'];
                    $renderedClusters[$colKey][$matchedIdx] = true;

                    $diffMinutes = max(30, $slotCarbon->diffInMinutes($matchedCluster['end'], false));
                    $span = (int) ceil($diffMinutes / 30);
                    $span = min($span, $totalSlots - $sIdx);
                    $span = max(1, $span);

                    $coveredUntil[$colKey] = $sIdx + $span - 1;

                    $grid[$sIdx][$colKey] = [
                        'type' => 'task',
                        'rowspan' => $span,
                        'task' => $matchedCluster['tasks']->first(),
                        'tasks' => $matchedCluster['tasks'],
                    ];
                } else {
                    $grid[$sIdx][$colKey] = [
                        'type' => 'empty',
                        'rowspan' => 1,
                    ];
                }
            }
        }

        return $grid;
    }

    /**
     * PDF出力用：DomPDFの改ページ跨ぎrowspan欠損を防ぐスロット × 列DTOのグリッドセルを算出
     *
     * @param  array<int, array<string, mixed>>  $timeSlots
     * @param  array<int, MatrixColumnDTO>  $columns
     * @param  array<int, Collection<int, Task>>  $tasksBySection
     * @return array<int, array<string, array{
     *     type: string,
     *     task?: Task,
     *     tasks?: Collection<int, Task>,
     *     has_next?: bool
     * }>>
     */
    public function buildPdfMatrixGrid(array $timeSlots, array $columns, array $tasksBySection, Carbon|string|null $targetDate = null): array
    {
        $grid = [];
        $activeCluster = [];
        $clustersByColumn = [];
        $renderedClusters = [];

        foreach ($columns as $column) {
            $colTasks = $this->clusterBuilder->collectTasksForColumn($column, $tasksBySection);
            $clustersByColumn[$column->key] = $this->clusterBuilder->buildSectionTaskClusters($colTasks, $targetDate);
            $renderedClusters[$column->key] = [];
        }

        $baseDay = Carbon::today();

        foreach ($timeSlots as $sIdx => $slot) {
            $slotTime = $slot['time'];
            $slotCarbon = $baseDay->copy()->setTime((int) substr($slotTime, 0, 2), (int) substr($slotTime, 3, 2), 0);
            $slotEndCarbon = $slotCarbon->copy()->addMinutes(30);

            $grid[$sIdx] = [];

            foreach ($columns as $column) {
                $colKey = $column->key;
                if (isset($activeCluster[$colKey])) {
                    $cluster = $activeCluster[$colKey];
                    if ($cluster['end']->gt($slotCarbon)) {
                        $grid[$sIdx][$colKey] = [
                            'type' => 'task_continue',
                            'task' => $cluster['tasks']->first(),
                            'tasks' => $cluster['tasks'],
                            'has_next' => $cluster['end']->gt($slotEndCarbon),
                        ];

                        continue;
                    }

                    unset($activeCluster[$colKey]);
                }

                $found = $this->clusterBuilder->findNextMatchingCluster(
                    $clustersByColumn[$colKey],
                    $renderedClusters[$colKey],
                    $slotCarbon,
                    $slotEndCarbon
                );

                if ($found !== null) {
                    $matchedIdx = $found['index'];
                    $matchedCluster = $found['cluster'];
                    $renderedClusters[$colKey][$matchedIdx] = true;
                    $activeCluster[$colKey] = $matchedCluster;

                    $grid[$sIdx][$colKey] = [
                        'type' => 'task',
                        'task' => $matchedCluster['tasks']->first(),
                        'tasks' => $matchedCluster['tasks'],
                        'has_next' => $matchedCluster['end']->gt($slotEndCarbon),
                    ];

                    continue;
                }

                $grid[$sIdx][$colKey] = ['type' => 'empty'];
            }
        }

        return $grid;
    }
}
