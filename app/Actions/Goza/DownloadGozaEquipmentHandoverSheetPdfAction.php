<?php

namespace App\Actions\Goza;

use App\Models\FestivalEdition;
use App\Services\GozaCheckinService;
use App\Services\PdfService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadGozaEquipmentHandoverSheetPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected GozaCheckinService $checkinService,
    ) {}

    public function execute(FestivalEdition $edition, bool $includeSensitive = false): Response
    {
        $viewData = $this->buildViewData($edition, $includeSensitive);
        $filename = 'goza_equipment_handover_sheet_'.$edition->year.'.pdf';

        return $this->pdfService->download('pdf.goza_equipment_handover_sheet', $viewData, $filename, 'landscape');
    }

    public function renderDompdf(FestivalEdition $edition, bool $includeSensitive = false): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.goza_equipment_handover_sheet',
            $this->buildViewData($edition, $includeSensitive),
            'landscape'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(FestivalEdition $edition, bool $includeSensitive = false): array
    {
        $data = $this->checkinService->getEquipmentHandoverSheetData($edition);

        return [
            'edition' => $edition,
            'daySections' => $data['day_sections'],
            'includeSensitive' => $includeSensitive,
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
