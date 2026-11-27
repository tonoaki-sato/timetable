<?php

namespace App\Actions\Goza;

use App\Models\FestivalEdition;
use App\Models\Timetable;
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

    public function execute(Timetable $timetable, bool $includeSensitive = false): Response
    {
        $viewData = $this->buildViewData($timetable, $includeSensitive);
        $filename = 'goza_reception_ledger_'.($timetable->target_date?->format('Ymd') ?? $timetable->id).'.pdf';

        return $this->pdfService->download('pdf.goza_reception_ledger', $viewData, $filename, 'landscape');
    }

    public function renderDompdf(Timetable $timetable, bool $includeSensitive = false): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.goza_reception_ledger',
            $this->buildViewData($timetable, $includeSensitive),
            'landscape'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(Timetable $timetable, bool $includeSensitive = false): array
    {
        $timetable->loadMissing('festivalEdition');
        $reception = $this->checkinService->getReceptionData($timetable);

        return [
            'timetable' => $timetable,
            'edition' => $timetable->festivalEdition ?? FestivalEdition::orderedDesc()->first(),
            'rows' => $reception['rows'],
            'summary' => $reception['summary'],
            'includeSensitive' => $includeSensitive,
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
