<?php

namespace App\Actions\Rental;

use App\Models\FestivalEdition;
use App\Services\PdfService;
use App\Services\Rental\RentalBreakdownService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadRentalBreakdownPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected RentalBreakdownService $breakdownService,
    ) {}

    public function execute(FestivalEdition $edition, bool $includeZeroColumns = true): Response
    {
        $filename = 'rental_breakdown_'.$edition->year.'_'.now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.rental_breakdown',
            $this->buildViewData($edition, $includeZeroColumns),
            $filename,
            'landscape'
        );
    }

    public function renderDompdf(FestivalEdition $edition, bool $includeZeroColumns = true): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.rental_breakdown',
            $this->buildViewData($edition, $includeZeroColumns),
            'landscape'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(FestivalEdition $edition, bool $includeZeroColumns = true): array
    {
        $matrix = $this->breakdownService->buildMatrix($edition, $includeZeroColumns);
        $equipmentRows = $matrix->activeEquipmentRows();
        $pages = $this->breakdownService->buildPdfPages($matrix);

        $totalRowCount = count($equipmentRows)
            + 1
            + $matrix->laborExpenseLines->count()
            + 1
            + 1
            + $matrix->overheadLines->count()
            + $matrix->discountLines->count()
            + 3;

        $densityClass = match (true) {
            $totalRowCount <= 32 => 'density-normal',
            $totalRowCount <= 42 => 'density-compact',
            default => 'density-tight',
        };

        return [
            'matrix' => $matrix,
            'equipmentRows' => $equipmentRows,
            'pages' => $pages,
            'densityClass' => $densityClass,
            'totals' => $matrix->totals,
            'edition' => $edition,
            'vendorName' => $matrix->vendorName,
            'generatedAt' => $matrix->generatedAt,
        ];
    }
}
