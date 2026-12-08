<?php

namespace App\Actions\Timetable\Cloners;

use App\Models\Timetable;
use App\Repositories\Contracts\TimetableCloneRepositoryInterface;

class TimetableLaneTaskCloner
{
    public function __construct(
        protected TimetableCloneRepositoryInterface $cloneRepository,
    ) {}

    /**
     * 担当班（レーン）・指揮系統（親子関係）・固定スタッフを2パス方式で複製し、旧ID→新IDのマップを返却
     *
     * @return array<int, int>
     */
    public function cloneLanes(Timetable $source, Timetable $newTimetable, bool $copyLaneStaff): array
    {
        $laneIdMap = [];
        $clonedLanesBySourceId = [];
        $sourceLanesById = [];
        $sourceLanes = $this->cloneRepository->getLanesWithFixedStaff($source->id);

        // 1パス目: parent_timetable_lane_id = null で全編成を作成し、旧ID→新IDの対応表を確立
        foreach ($sourceLanes as $sourceLane) {
            $fixedStaffIds = $copyLaneStaff && $sourceLane->fixedStaff->isNotEmpty()
                ? $sourceLane->fixedStaff->pluck('id')->all()
                : [];

            $newLane = $this->cloneRepository->createTimetableLane([
                'timetable_id' => $newTimetable->id,
                'lane_id' => $sourceLane->lane_id,
                'parent_timetable_lane_id' => null,
                'lead_staff_id' => $copyLaneStaff ? $sourceLane->lead_staff_id : null,
                'display_order' => $sourceLane->display_order,
                'notes' => $sourceLane->notes,
            ], $fixedStaffIds);

            $laneIdMap[$sourceLane->id] = $newLane->id;
            $clonedLanesBySourceId[$sourceLane->id] = $newLane;
            $sourceLanesById[$sourceLane->id] = $sourceLane;
        }

        // 2パス目: 防御的整合性ガードをすべて満たす場合のみ親班IDを新IDへ解決・反映
        foreach ($sourceLanes as $sourceLane) {
            if ($sourceLane->parent_timetable_lane_id === null) {
                continue;
            }

            $sourceParent = $sourceLanesById[$sourceLane->parent_timetable_lane_id] ?? null;
            if (! $sourceParent || $sourceParent->parent_timetable_lane_id !== null || ! $sourceParent->isFullDay()) {
                continue;
            }

            $newLane = $clonedLanesBySourceId[$sourceLane->id];
            $newParentId = $laneIdMap[$sourceParent->id] ?? null;
            if ($newParentId === null || $newParentId === $newLane->id) {
                continue;
            }

            $this->cloneRepository->updateTimetableLaneParent($newLane, $newParentId);
        }

        return $laneIdMap;
    }

    /**
     * 作業タスクを複製し、作成件数を返却
     *
     * @param  array<int, int>  $laneIdMap
     */
    public function cloneTasks(
        Timetable $source,
        Timetable $newTimetable,
        array $laneIdMap,
    ): int {
        $tasksCount = 0;

        $sourceTasks = $this->cloneRepository->getTasks($source->id);

        foreach ($sourceTasks as $sourceTask) {
            $newLaneId = $sourceTask->timetable_lane_id ? ($laneIdMap[$sourceTask->timetable_lane_id] ?? null) : null;
            if (! $newLaneId) {
                continue;
            }

            $this->cloneRepository->createTimetableTask([
                'timetable_id' => $newTimetable->id,
                'timetable_lane_id' => $newLaneId,
                'task_type' => $sourceTask->task_type_enum->value,
                'title' => $sourceTask->title,
                'content' => $sourceTask->content,
                'location' => $sourceTask->location,
                'start_time' => $sourceTask->start_time,
                'end_time' => $sourceTask->end_time,
                'required_people_count' => $sourceTask->required_people_count,
                'is_at_least' => $sourceTask->is_at_least,
                'is_critical' => $sourceTask->is_critical,
            ]);
            $tasksCount++;
        }

        return $tasksCount;
    }
}
