<?php

namespace App\DTOs\Goza;

readonly class GozaReceptionSummaryDTO
{
    public function __construct(
        public int $approvedCount = 0,
        public int $day1TargetCount = 0,
        public int $day1CheckedInCount = 0,
        public int $day1ExpectedCount = 0,
        public int $day1AbsentCount = 0,
        public int $day2TargetCount = 0,
        public int $day2CheckedInCount = 0,
        public int $day2ExpectedCount = 0,
        public int $day2AbsentCount = 0,
        public int $unpaidAllCount = 0,
        public int $unpaidAttendingCount = 0,
        public int $contractTotalAmount = 0,
        public int $collectedTotalAmount = 0,
        public int $collectedDay1Amount = 0,
        public int $collectedDay2Amount = 0,
        public int $itemSalesTotalAmount = 0,
        public int $itemSalesDay1Amount = 0,
        public int $itemSalesDay2Amount = 0,
        public int $totalCashAmount = 0,
        public int $totalCashDay1Amount = 0,
        public int $totalCashDay2Amount = 0,
        public int $rentedAppsCount = 0,
    ) {}

    /**
     * @return array<string, int>
     */
    public function toArray(): array
    {
        return [
            'approved_count' => $this->approvedCount,
            'day1_target_count' => $this->day1TargetCount,
            'day1_checked_in_count' => $this->day1CheckedInCount,
            'day1_expected_count' => $this->day1ExpectedCount,
            'day1_absent_count' => $this->day1AbsentCount,
            'day2_target_count' => $this->day2TargetCount,
            'day2_checked_in_count' => $this->day2CheckedInCount,
            'day2_expected_count' => $this->day2ExpectedCount,
            'day2_absent_count' => $this->day2AbsentCount,
            'unpaid_all_count' => $this->unpaidAllCount,
            'unpaid_attending_count' => $this->unpaidAttendingCount,
            'contract_total_amount' => $this->contractTotalAmount,
            'collected_total_amount' => $this->collectedTotalAmount,
            'collected_day1_amount' => $this->collectedDay1Amount,
            'collected_day2_amount' => $this->collectedDay2Amount,
            'item_sales_total_amount' => $this->itemSalesTotalAmount,
            'item_sales_day1_amount' => $this->itemSalesDay1Amount,
            'item_sales_day2_amount' => $this->itemSalesDay2Amount,
            'total_cash_amount' => $this->totalCashAmount,
            'total_cash_day1_amount' => $this->totalCashDay1Amount,
            'total_cash_day2_amount' => $this->totalCashDay2Amount,
            'rented_apps_count' => $this->rentedAppsCount,
        ];
    }

    /**
     * 指定開催日（1日目/2日目）の司令塔ダッシュボード用サマリーを返却
     *
     * @return array<string, int>
     */
    public function forDay(int $dayNumber): array
    {
        if ($dayNumber === 2) {
            return [
                'approved_count' => $this->day2TargetCount,
                'checked_in_count' => $this->day2CheckedInCount,
                'expected_count' => $this->day2ExpectedCount,
                'absent_count' => $this->day2AbsentCount,
                'unpaid_all_count' => $this->unpaidAllCount,
                'collected_today_amount' => $this->collectedDay2Amount,
                'item_sales_today_amount' => $this->itemSalesDay2Amount,
                'total_cash_today_amount' => $this->totalCashDay2Amount,
                'rented_apps_count' => $this->rentedAppsCount,
            ];
        }

        return [
            'approved_count' => $this->day1TargetCount,
            'checked_in_count' => $this->day1CheckedInCount,
            'expected_count' => $this->day1ExpectedCount,
            'absent_count' => $this->day1AbsentCount,
            'unpaid_all_count' => $this->unpaidAllCount,
            'collected_today_amount' => $this->collectedDay1Amount,
            'item_sales_today_amount' => $this->itemSalesDay1Amount,
            'total_cash_today_amount' => $this->totalCashDay1Amount,
            'rented_apps_count' => $this->rentedAppsCount,
        ];
    }
}
