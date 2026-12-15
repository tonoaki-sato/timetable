<?php

namespace App\Actions\Timetable;

use App\Actions\Timetable\Cloners\TimetableBoothFacilityCloner;
use App\Actions\Timetable\Cloners\TimetableLaneTaskCloner;
use App\DTOs\Timetable\CloneTimetableOptionsDTO;
use App\Models\Timetable;
use App\Models\User;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CloneTimetableAction
{
    public function __construct(
        protected TimetableRepositoryInterface $timetableRepository,
        protected TimetableLaneTaskCloner $laneTaskCloner,
        protected TimetableBoothFacilityCloner $boothFacilityCloner,
    ) {}

    /**
     * 過去の運行情報をもとに新しい運行情報をディープコピーで作成する
     *
     * @param  array<string, mixed>  $attributes
     * @return array{
     *     timetable: Timetable,
     *     counts: array{
     *         lanes: int,
     *         tasks: int,
     *         booth_facility_masters: int,
     *         placements: int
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

            $lanesCount = 0;
            $tasksCount = 0;

            if ($options->copyLanes) {
                $laneIdMap = $this->laneTaskCloner->cloneLanes($source, $newTimetable, $options->copyLaneStaff);
                $lanesCount = count($laneIdMap);

                if ($options->copyTasks) {
                    $tasksCount = $this->laneTaskCloner->cloneTasks(
                        $source,
                        $newTimetable,
                        $laneIdMap
                    );
                }
            }

            $boothFacilityMastersCount = 0;
            $placementsCount = 0;
            if ($options->copyBoothFacilityMasters) {
                [$boothFacilityMastersCount, $placementsCount] = $this->boothFacilityCloner->cloneBoothFacilityMastersAndMaps(
                    $source,
                    $newTimetable
                );
            }

            return [
                'timetable' => $newTimetable,
                'counts' => [
                    'lanes' => $lanesCount,
                    'tasks' => $tasksCount,
                    'booth_facility_masters' => $boothFacilityMastersCount,
                    'placements' => $placementsCount,
                ],
            ];
        });
    }
}
