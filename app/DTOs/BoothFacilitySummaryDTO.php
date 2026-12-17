<?php

namespace App\DTOs;

readonly class BoothFacilitySummaryDTO
{
    /**
     * @param  array<string, array{key: string, label: string, icon: string, count: int, badge: string}>  $boothCategories
     * @param  array<string, array{key: string, label: string, icon: string, count: int, badge: string}>  $facilityCategories
     * @param  array<int, int>  $areaTotals
     * @param  array<int, array{area_id: int, area_name: string, is_active: bool, total_count: int, types: array<int, array{value: string, label: string, count: int}>}>  $areaBoothTypes
     * @param  array<string, int>  $participationDayCounts
     */
    public function __construct(
        public int $totalBooths,
        public int $totalFacilities,
        public int $totalMasters,
        public int $placedCount,
        public int $unplacedCount,
        public array $boothCategories,
        public array $facilityCategories,
        public array $areaTotals,
        public array $areaBoothTypes,
        public array $participationDayCounts = [],
    ) {}
}
