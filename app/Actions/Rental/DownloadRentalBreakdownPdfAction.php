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

        return $this->pdfService->downloadPages(
            'pdf.rental_breakdown',
            $this->buildPageViewDataList($edition, $includeZeroColumns),
            $filename,
            'landscape'
        );
    }

    public function renderDompdf(FestivalEdition $edition, bool $includeZeroColumns = true): Dompdf
    {
        return $this->pdfService->renderPagesDompdf(
            'pdf.rental_breakdown',
            $this->buildPageViewDataList($edition, $includeZeroColumns),
            'landscape'
        );
    }

    /**
     * 1ページずつ逐次レンダリングするためのビューデータ配列を構築
     *
     * @return list<array<string, mixed>>
     */
    public function buildPageViewDataList(FestivalEdition $edition, bool $includeZeroColumns = true): array
    {
        $viewData = $this->buildViewData($edition, $includeZeroColumns);
        $pages = $viewData['pages'];

        $pageDataList = [];
        foreach ($pages as $page) {
            $pageDataList[] = array_merge($viewData, ['pages' => [$page]]);
        }

        return $pageDataList;
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(FestivalEdition $edition, bool $includeZeroColumns = true): array
    {
        $matrix = $this->breakdownService->buildMatrix($edition, $includeZeroColumns);
        $equipmentRows = $matrix->activeEquipmentRows();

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

        $pages = $this->breakdownService->buildPdfPages($matrix, $densityClass);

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
