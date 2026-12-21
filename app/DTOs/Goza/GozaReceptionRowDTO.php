<?php

namespace App\DTOs\Goza;

use App\Enums\Goza\GozaAttendanceStatus;
use App\Enums\ParticipationDay;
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
     * @param  list<GozaDayItemSaleRowDTO>  $itemSales
     */
    public function __construct(
        public GozaApplication $application,
        public ?GozaDayCheckin $checkin,
        public string $primaryCode,
        public array $boothCodes,
        public ParticipationDay $participationDays,
        public bool $participatesDay1,
        public bool $participatesDay2,
        public string $day1AttendanceStatus,
        public GozaAttendanceStatus $day1AttendanceEnum,
        public string $day2AttendanceStatus,
        public GozaAttendanceStatus $day2AttendanceEnum,
        public bool $paymentCompleted,
        public int $collectedAmount,
        public ?int $collectedDay,
        public int $itemSalesAmount,
        public array $rentalEquipments,
        public array $applicationLines,
        public array $itemSales,
    ) {}
}
