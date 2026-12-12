<?php

namespace App\DTOs\Timetable;

readonly class CloneTimetableOptionsDTO
{
    public function __construct(
        public int $sourceTimetableId,
        public bool $copyLanes = true,
        public bool $copyLaneStaff = true,
        public bool $copyTasks = true,
        public bool $copyBoothFacilityMasters = true,
    ) {}

    /**
     * バリデーション済み入力配列から複製オプションDTOを生成
     *
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        $copyLanes = (bool) ($validated['copy_lanes'] ?? true);
        $copyLaneStaff = $copyLanes && (bool) ($validated['copy_lane_staff'] ?? true);
        $copyTasks = $copyLanes && (bool) ($validated['copy_tasks'] ?? true);

        return new self(
            sourceTimetableId: (int) $validated['source_timetable_id'],
            copyLanes: $copyLanes,
            copyLaneStaff: $copyLaneStaff,
            copyTasks: $copyTasks,
            copyBoothFacilityMasters: (bool) ($validated['copy_booth_facility_masters'] ?? true),
        );
    }
}
