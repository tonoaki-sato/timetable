<?php

namespace App\DTOs\VisitorMap;

readonly class VisitorMapSyncDiffDTO
{
    /**
     * @param  list<array<string, mixed>>  $items
     * @param  list<array<string, mixed>>  $facilityItems
     */
    public function __construct(
        public int $festivalEditionId,
        public string $festivalEditionName,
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
            'festival_edition_id' => $this->festivalEditionId,
            'festival_edition_name' => $this->festivalEditionName,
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
