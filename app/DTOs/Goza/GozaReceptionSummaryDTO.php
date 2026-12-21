<?php

namespace App\DTOs\Goza;

readonly class GozaReceptionSummaryDTO
{
    public function __construct(
        public int $approvedCount = 0,
        public int $checkedInCount = 0,
        public int $expectedCount = 0,
        public int $absentCount = 0,
        public int $unpaidAttendingCount = 0,
        public int $unpaidAllCount = 0,
        public int $dueTotalAmount = 0,
        public int $collectedTodayAmount = 0,
        public int $itemSalesTodayAmount = 0,
        public int $totalCashTodayAmount = 0,
        public int $rentedAppsCount = 0,
    ) {}

    /**
     * @return array<string, int>
     */
    public function toArray(): array
    {
        return [
            'approved_count' => $this->approvedCount,
            'checked_in_count' => $this->checkedInCount,
            'expected_count' => $this->expectedCount,
            'absent_count' => $this->absentCount,
            'unpaid_attending_count' => $this->unpaidAttendingCount,
            'unpaid_all_count' => $this->unpaidAllCount,
            'due_total_amount' => $this->dueTotalAmount,
            'collected_today_amount' => $this->collectedTodayAmount,
            'item_sales_today_amount' => $this->itemSalesTodayAmount,
            'total_cash_today_amount' => $this->totalCashTodayAmount,
            'rented_apps_count' => $this->rentedAppsCount,
        ];
    }
}
