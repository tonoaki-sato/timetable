<?php

namespace App\DTOs;

readonly class TimetableOverviewDTO
{
    /**
     * @param  array<int, mixed>  $criticalTasks
     * @param  array<int, mixed>  $pendingLaneRequests
     */
    public function __construct(
        // 運行時間関連
        public string $startFormatted,
        public string $endFormatted,
        public string $durationLabel,
        public string $weekdayLabel,
        public bool $isWeekend,

        // 作業タスク計画
        public int $totalTasks,
        public int $spotTasksCount,
        public int $routineTasksCount,
        public int $totalRequiredPeople,
        public int $criticalTasksCount,
        public array $criticalTasks,

        // 担当班編成・人員配置
        public int $lanesCount,
        public int $leadConfiguredCount,
        public int $fixedStaffCount,
        public int $activeDispatchesCount,

        // 資材搬入出・物流配備
        public int $uniqueEquipmentCount,
        public int $totalLogisticsOperations,
        public int $completedLogisticsOperations,
        public int $inProgressLogisticsOperations,
        public int $logisticsProgressPercent,
        public int $witnessRequiredOperations,

        // 道路規制・現場要請
        public int $roadPeriodsCount,
        public int $festivalPeriodsCount,
        public int $pendingLaneRequestsCount,
        public array $pendingLaneRequests,
        public bool $hasActiveRoadClosure,

        // 会場配置・図面・ござ市当日実績
        public int $layoutItemsCount = 0,
        public int $siteMapPlacementsCount = 0,
        public int $coneMapObjectsCount = 0,
        public int $gozaExtinguishersCount = 0,
        public int $gozaCheckinsCount = 0,
        public int $gozaIncidentsCount = 0,
    ) {}
}
