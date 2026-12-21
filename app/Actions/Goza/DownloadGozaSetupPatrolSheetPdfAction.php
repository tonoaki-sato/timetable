<?php

namespace App\Actions\Goza;

use App\Models\FestivalEdition;
use App\Models\Timetable;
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

    public function execute(Timetable $timetable): Response
    {
        $viewData = $this->buildViewData($timetable);
        $filename = 'goza_setup_patrol_sheet_'.($timetable->target_date?->format('Ymd') ?? $timetable->id).'.pdf';

        return $this->pdfService->download('pdf.goza_setup_patrol_sheet', $viewData, $filename, 'landscape');
    }

    public function renderDompdf(Timetable $timetable): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.goza_setup_patrol_sheet',
            $this->buildViewData($timetable),
            'landscape'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(Timetable $timetable): array
    {
        $timetable->loadMissing('festivalEdition');
        $rows = $this->checkinService->getSetupPatrolSheetData($timetable);

        return [
            'timetable' => $timetable,
            'edition' => $timetable->festivalEdition ?? FestivalEdition::orderedDesc()->first(),
            'rows' => $rows,
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
