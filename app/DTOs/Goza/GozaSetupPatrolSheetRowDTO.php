<?php

namespace App\DTOs\Goza;

use App\Enums\Goza\GozaAttendanceStatus;
use App\Models\GozaApplication;

readonly class GozaSetupPatrolSheetRowDTO
{
    /**
     * @param  list<string>  $boothCodes
     */
    public function __construct(
        public GozaApplication $application,
        public string $primaryCode,
        public array $boothCodes,
        public string $areaName,
        public bool $needsScreen,
        public GozaAttendanceStatus $attendanceEnum,
    ) {}
}
