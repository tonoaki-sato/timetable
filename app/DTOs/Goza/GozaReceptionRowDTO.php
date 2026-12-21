<?php

namespace App\DTOs\Goza;

use App\Enums\Goza\GozaAttendanceStatus;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;

readonly class GozaReceptionRowDTO
{
    /**
     * @param  list<string>  $boothCodes
     * @param  list<array{
     *   name: string,
     *   unit_label: string,
     *   requested_qty: int,
     *   bundled_qty: int,
     *   unit_pack_size: int,
     *   physical_qty: int,
     *   subtotal_fee: int
     * }>  $rentalEquipments
     * @param  list<array{
     *   category_label: string,
     *   booth_units: float,
     *   subtotal_fee: int
     * }>  $applicationLines
     * @param  list<array{
     *   timetable_name: string,
     *   attendance_label: string,
     *   payment_completed: bool,
     *   collected_amount: int
     * }>  $otherDayStatuses
     * @param  list<GozaDayItemSaleRowDTO>  $todayItemSales
     */
    public function __construct(
        public GozaApplication $application,
        public ?GozaDayCheckin $checkin,
        public string $primaryCode,
        public array $boothCodes,
        public string $attendanceStatus,
        public GozaAttendanceStatus $attendanceEnum,
        public bool $paidToday,
        public bool $paidOtherDay,
        public string $paidOtherDayLabel,
        public bool $paidAnywhere,
        public int $dueAmountToday,
        public int $collectedAmountToday,
        public int $itemSalesTodayAmount,
        public array $rentalEquipments,
        public array $applicationLines,
        public array $otherDayStatuses,
        public array $todayItemSales,
    ) {}
}
