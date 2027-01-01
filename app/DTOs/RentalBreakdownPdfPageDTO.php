<?php

namespace App\DTOs;

readonly class RentalBreakdownPdfPageDTO
{
    /**
     * @param  list<RentalBreakdownColumnDTO>  $columns
     * @param  array{name: float, spec?: float, qty?: float, unit: float, price: float, amt?: float}  $fixedWidths
     * @param  list<array{outer_mm: float, qty_css_mm: float, amt_css_mm: float}>  $columnWidths
     */
    public function __construct(
        public int $pageNumber,
        public int $totalPages,
        public bool $isFirstPage,
        public string $groupSummaryLabel,
        public array $columns,
        public array $fixedWidths = [],
        public array $columnWidths = [],
    ) {}
}
