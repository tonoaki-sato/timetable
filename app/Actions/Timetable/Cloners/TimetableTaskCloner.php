<?php

namespace App\Actions\Timetable\Cloners;

use App\Models\Timetable;
use App\Repositories\Contracts\TimetableCloneRepositoryInterface;

class TimetableTaskCloner
{
    public function __construct(
        protected TimetableCloneRepositoryInterface $cloneRepository,
    ) {}

    /**
     * 複製元運行日の対象日に重なるタスクを、日数差オフセット加算で同一タスクグループ配下へ複製
     */
    public function cloneTasks(Timetable $source, Timetable $newTimetable): int
    {
        if (! $source->target_date || ! $newTimetable->target_date) {
            return 0;
        }

        $dayOffset = (int) $source->target_date->copy()->startOfDay()->diffInDays(
            $newTimetable->target_date->copy()->startOfDay(),
            false
        );

        $sourceTasks = $this->cloneRepository->getTasksForDate($source->target_date);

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
