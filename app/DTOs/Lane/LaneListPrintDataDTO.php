<?php

namespace App\DTOs\Lane;

use App\Models\FestivalEdition;

/**
 * 担当班体制一覧PDFの帳票全体データ・ヘッダーサマリーを保持するDTO
 */
readonly class LaneListPrintDataDTO
{
    /**
     * @param  array<int, LanePrintRowDTO>  $rows
     */
    public function __construct(
        public FestivalEdition $edition,
        public string $title,
        public string $generatedAt,
        public int $totalLanes,
        public array $rows,
        public ?float $uniformRowHeightPt = null,
        public int $parentCount = 0,
        public int $childCount = 0,
        public int $fullDayCount = 0,
        public int $timeSlotCount = 0,
    ) {}
}
