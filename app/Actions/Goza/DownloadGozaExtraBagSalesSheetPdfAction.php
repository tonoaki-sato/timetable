<?php

namespace App\Actions\Goza;

use App\Models\FestivalEdition;
use App\Services\GozaCheckinService;
use App\Services\PdfService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadGozaExtraBagSalesSheetPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected GozaCheckinService $checkinService,
    ) {}

    public function execute(FestivalEdition $edition): Response
    {
        $viewData = $this->buildViewData($edition);
        $filename = 'goza_extra_bag_sales_sheet_'.$edition->year.'.pdf';

        return $this->pdfService->download('pdf.goza_extra_bag_sales_sheet', $viewData, $filename, 'portrait');
    }

    public function renderDompdf(FestivalEdition $edition): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.goza_extra_bag_sales_sheet',
            $this->buildViewData($edition),
            'portrait'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(FestivalEdition $edition): array
    {
        $data = $this->checkinService->getExtraBagSalesSheetData($edition);

        return [
            'edition' => $edition,
            'consumableItems' => $data['consumable_items'],
            'blankRowCount' => $data['blank_row_count'],
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
