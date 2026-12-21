<?php

namespace App\Actions\Goza;

use App\Models\FestivalEdition;
use App\Services\GozaCheckinService;
use App\Services\PdfService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadGozaSetupPatrolSheetPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected GozaCheckinService $checkinService,
    ) {}

    public function execute(FestivalEdition $edition): Response
    {
        $viewData = $this->buildViewData($edition);
        $filename = 'goza_setup_patrol_sheet_'.$edition->year.'.pdf';

        return $this->pdfService->download('pdf.goza_setup_patrol_sheet', $viewData, $filename, 'landscape');
    }

    public function renderDompdf(FestivalEdition $edition): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.goza_setup_patrol_sheet',
            $this->buildViewData($edition),
            'landscape'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(FestivalEdition $edition): array
    {
        $data = $this->checkinService->getSetupPatrolSheetData($edition);

        return [
            'edition' => $edition,
            'daySections' => $data['day_sections'],
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
