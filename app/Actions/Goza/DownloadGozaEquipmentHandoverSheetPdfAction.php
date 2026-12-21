<?php

namespace App\Actions\Goza;

use App\Models\FestivalEdition;
use App\Models\Timetable;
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

    public function execute(Timetable $timetable, bool $includeSensitive = false): Response
    {
        $viewData = $this->buildViewData($timetable, $includeSensitive);
        $filename = 'goza_equipment_handover_sheet_'.($timetable->target_date?->format('Ymd') ?? $timetable->id).'.pdf';

        return $this->pdfService->download('pdf.goza_equipment_handover_sheet', $viewData, $filename, 'landscape');
    }

    public function renderDompdf(Timetable $timetable, bool $includeSensitive = false): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.goza_equipment_handover_sheet',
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
        $data = $this->checkinService->getEquipmentHandoverSheetData($timetable);

        return [
            'timetable' => $timetable,
            'edition' => $timetable->festivalEdition ?? FestivalEdition::orderedDesc()->first(),
            'rows' => $data['rows'],
            'itemTotals' => $data['item_totals'],
            'includeSensitive' => $includeSensitive,
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
