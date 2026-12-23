<?php

namespace App\DTOs\PdfReport;

use App\Enums\PdfReportCategory;

readonly class PdfReportGroupDTO
{
    /**
     * @param  array<int, PdfReportCatalogItemDTO>  $items
     */
    public function __construct(
        public PdfReportCategory $category,
        public array $items,
    ) {}
}
