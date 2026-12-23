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
     * 複製元運行日の対象日に重なるタスクを、日数差オフセット加算で同一タスクグループ配下へ複製
     *
     * @param  array<int, int>  $laneIdMap
     */
    public function cloneTasks(
        Timetable $source,
        Timetable $newTimetable,
        array $laneIdMap,
    ): int {
        if (! $source->target_date || ! $newTimetable->target_date) {
            return 0;
        }

        $sourceMasterLaneIds = $this->cloneRepository->getLanesWithFixedStaff($source->id)
            ->filter(fn ($tl): bool => isset($laneIdMap[$tl->id]))
            ->pluck('lane_id')
            ->unique()
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        if ($sourceMasterLaneIds === []) {
            return 0;
        }

        $dayOffset = (int) $source->target_date->copy()->startOfDay()->diffInDays(
            $newTimetable->target_date->copy()->startOfDay(),
            false
        );

        $sourceTasks = $this->cloneRepository->getTasksForDateAndLaneIds(
            $source->target_date,
            $sourceMasterLaneIds
        );

        $tasksCount = 0;
        foreach ($sourceTasks as $sourceTask) {
            if (! $sourceTask->start_at || ! $sourceTask->end_at) {
                continue;
            }

            $this->cloneRepository->createTask([
                'task_group_id' => $sourceTask->task_group_id,
                'task_type' => $sourceTask->task_type_enum->value,
                'title' => $sourceTask->title,
                'content' => $sourceTask->content,
                'location' => $sourceTask->location,
                'start_at' => $sourceTask->start_at->copy()->addDays($dayOffset),
                'end_at' => $sourceTask->end_at->copy()->addDays($dayOffset),
                'required_people_count' => $sourceTask->required_people_count,
                'is_at_least' => (bool) $sourceTask->is_at_least,
                'is_critical' => $sourceTask->is_critical,
            ]);
            $tasksCount++;
        }

        return $tasksCount;
    }
}
