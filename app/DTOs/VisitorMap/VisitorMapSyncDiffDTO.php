<?php

namespace App\DTOs\VisitorMap;

readonly class VisitorMapSyncDiffDTO
{
    /**
     * @param  list<array<string, mixed>>  $items
     * @param  list<array<string, mixed>>  $facilityItems
     */
    public function __construct(
        public int $sourceTimetableId,
        public string $sourceTimetableName,
        public array $items,
        public array $facilityItems,
        public int $addedCount,
        public int $updatedCount,
        public int $movedCount,
        public int $removedCount,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'source_timetable_id' => $this->sourceTimetableId,
            'source_timetable_name' => $this->sourceTimetableName,
            'items' => $this->items,
            'facility_items' => $this->facilityItems,
            'summary' => [
                'added' => $this->addedCount,
                'updated' => $this->updatedCount,
                'moved' => $this->movedCount,
                'removed' => $this->removedCount,
                'facilities' => count($this->facilityItems),
            ],
        ];
    }
}
