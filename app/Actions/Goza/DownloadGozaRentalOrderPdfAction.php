<?php

namespace App\Actions\Goza;

use App\Models\FestivalEdition;
use App\Services\GozaEquipmentAggregationService;
use App\Services\PdfService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadGozaRentalOrderPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected GozaEquipmentAggregationService $aggregationService,
    ) {}

    public function execute(FestivalEdition $edition): Response
    {
        $viewData = $this->buildViewData($edition);
        $filename = 'goza_rental_order_'.$edition->year.'_'.now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.goza_rental_order',
            $viewData,
            $filename,
            'portrait'
        );
    }

    public function renderDompdf(FestivalEdition $edition): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.goza_rental_order',
            $this->buildViewData($edition),
            'portrait'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(FestivalEdition $edition): array
    {
        $edition->loadMissing('timetables');
        $aggregated = $this->aggregationService->aggregateForEdition($edition);

        $rentalItems = array_values(array_filter(
            $aggregated['rental_items'],
            static fn (array $item): bool => (int) $item['total_physical_qty'] > 0
        ));

        return [
            'edition' => $edition,
            'rentalItems' => $rentalItems,
            'summary' => $aggregated['summary'],
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
