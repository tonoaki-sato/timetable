<?php

namespace App\Actions\Goza;

use App\DTOs\Goza\GozaRosterFilterDTO;
use App\Services\GozaRosterService;
use App\Services\PdfService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadGozaRosterPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected GozaRosterService $rosterService,
    ) {}

    public function execute(GozaRosterFilterDTO $filter, bool $includeSensitive = false): Response
    {
        $viewData = $this->buildViewData($filter, $includeSensitive);
        $editionYear = $viewData['activeEdition']?->year ?? now()->year;
        $filename = 'goza_roster_'.$editionYear.'_'.now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download('pdf.goza_roster', $viewData, $filename, 'landscape');
    }

    public function renderDompdf(GozaRosterFilterDTO $filter, bool $includeSensitive = false): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.goza_roster',
            $this->buildViewData($filter, $includeSensitive),
            'landscape',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(GozaRosterFilterDTO $filter, bool $includeSensitive = false): array
    {
        return array_merge(
            $this->rosterService->getRosterViewData($filter, $includeSensitive),
            [
                'includeSensitive' => $includeSensitive,
                'generatedAt' => now()->format('Y年m月d日 H:i'),
            ],
        );
    }
}
