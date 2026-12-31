<?php

namespace App\DTOs;

readonly class RentalBreakdownPdfPageDTO
{
    /**
     * @param  list<RentalBreakdownColumnDTO>  $columns
     */
    public function __construct(
        public int $pageNumber,
        public int $totalPages,
        public bool $isFirstPage,
        public string $groupSummaryLabel,
        public array $columns,
    ) {}
}

