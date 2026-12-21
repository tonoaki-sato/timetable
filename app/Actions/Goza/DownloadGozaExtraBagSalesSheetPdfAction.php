<?php

namespace App\Actions\Goza;

use App\Models\FestivalEdition;
use App\Models\Timetable;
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

    public function execute(Timetable $timetable): Response
    {
        $viewData = $this->buildViewData($timetable);
        $filename = 'goza_extra_bag_sales_sheet_'.($timetable->target_date?->format('Ymd') ?? $timetable->id).'.pdf';

        return $this->pdfService->download('pdf.goza_extra_bag_sales_sheet', $viewData, $filename, 'portrait');
    }

    public function renderDompdf(Timetable $timetable): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.goza_extra_bag_sales_sheet',
            $this->buildViewData($timetable),
            'portrait'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(Timetable $timetable): array
    {
        $timetable->loadMissing('festivalEdition');
        $data = $this->checkinService->getExtraBagSalesSheetData($timetable);

        return [
            'timetable' => $timetable,
            'edition' => $timetable->festivalEdition ?? FestivalEdition::orderedDesc()->first(),
            'consumableItems' => $data['consumable_items'],
            'blankRowCount' => $data['blank_row_count'],
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
