<?php

namespace App\Actions\Timetable;

use App\Actions\Timetable\Cloners\TimetableTaskCloner;
use App\DTOs\Timetable\CloneTimetableOptionsDTO;
use App\Models\Timetable;
use App\Models\User;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CloneTimetableAction
{
    public function __construct(
        protected TimetableRepositoryInterface $timetableRepository,
        protected TimetableTaskCloner $taskCloner,
    ) {}

    /**
     * 過去の運行情報をもとに新しい運行情報を複製作成する（担当班体制は開催回次で管理）
     *
     * @param  array<string, mixed>  $attributes
     * @return array{
     *     timetable: Timetable,
     *     counts: array{
     *         tasks: int
     *     }
     * }
     */
    public function execute(array $attributes, CloneTimetableOptionsDTO $options, ?User $creator): array
    {
        $source = $this->timetableRepository->findOrFail($options->sourceTimetableId);

        return DB::transaction(function () use ($source, $attributes, $options, $creator): array {
            $timetableData = [
                'festival_edition_id' => $attributes['festival_edition_id'] ?? $source->festival_edition_id,
                'target_date' => $attributes['target_date'],
                'name' => $attributes['name'],
                'description' => $attributes['description'] ?? null,
                'start_time' => $attributes['start_time'],
                'end_time' => $attributes['end_time'],
                'road_periods' => $attributes['road_periods'] ?? null,
                'festival_periods' => $attributes['festival_periods'] ?? null,
                'created_by' => $creator?->id,
            ];

            $newTimetable = $this->timetableRepository->create($timetableData);

            $tasksCount = $options->copyTasks
                ? $this->taskCloner->cloneTasks($source, $newTimetable)
                : 0;

            return [
                'timetable' => $newTimetable,
                'counts' => [
                    'tasks' => $tasksCount,
                ],
            ];
        });
    }
}
