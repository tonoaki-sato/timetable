<?php

namespace App\Actions\Timetable\Cloners;

use App\Actions\BoothFacility\CopyBoothFacilityMastersAction;
use App\DTOs\CopyBoothFacilityMastersOptionsDTO;
use App\Models\Timetable;
use App\Repositories\Contracts\TimetableCloneRepositoryInterface;

class TimetableBoothFacilityCloner
{
    public function __construct(
        protected TimetableCloneRepositoryInterface $cloneRepository,
        protected CopyBoothFacilityMastersAction $copyBoothFacilityMastersAction,
    ) {}

    /**
     * ブース・設備マスター（同開催年次内では白地図配置も）を一括複製
     *
     * @return array{0: int, 1: int}
     */
    public function cloneBoothFacilityMastersAndMaps(
        Timetable $source,
        Timetable $newTimetable,
    ): array {
        $result = $this->copyBoothFacilityMastersAction->execute(new CopyBoothFacilityMastersOptionsDTO(
            sourceTimetable: $source,
            targetTimetable: $newTimetable,
            overwrite: false,
            copyMapPlacements: true,
        ));

        return [$result['masters_count'], $result['placements_count']];
    }
}
