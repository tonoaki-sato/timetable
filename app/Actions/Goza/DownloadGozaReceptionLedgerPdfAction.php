<?php

namespace App\Actions\Goza;

use App\Models\FestivalEdition;
use App\Services\GozaCheckinService;
use App\Services\PdfService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadGozaReceptionLedgerPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected GozaCheckinService $checkinService,
    ) {}

    public function execute(FestivalEdition $edition, bool $includeSensitive = false): Response
    {
        $viewData = $this->buildViewData($edition, $includeSensitive);
        $filename = 'goza_reception_ledger_'.$edition->year.'.pdf';

        return $this->pdfService->download('pdf.goza_reception_ledger', $viewData, $filename, 'landscape');
    }

    public function renderDompdf(FestivalEdition $edition, bool $includeSensitive = false): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.goza_reception_ledger',
            $this->buildViewData($edition, $includeSensitive),
            'landscape'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(FestivalEdition $edition, bool $includeSensitive = false): array
    {
        $reception = $this->checkinService->getReceptionData($edition);

        return [
            'edition' => $edition,
            'periodLabel' => $reception['period_label'],
            'dayLabels' => $reception['day_labels'],
            'rows' => $reception['rows'],
            'summary' => $reception['summary'],
            'includeSensitive' => $includeSensitive,
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
