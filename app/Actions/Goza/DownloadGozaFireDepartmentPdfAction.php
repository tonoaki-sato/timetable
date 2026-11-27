<?php

namespace App\Actions\Goza;

use App\Models\FestivalEdition;
use App\Models\Timetable;
use App\Services\GozaExtinguisherCalculatorService;
use App\Services\PdfService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadGozaFireDepartmentPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected GozaExtinguisherCalculatorService $calculatorService,
    ) {}

    public function execute(Timetable $timetable): Response
    {
        $viewData = $this->buildViewData($timetable);
        $filename = 'goza_fire_department_'.($timetable->target_date?->format('Ymd') ?? $timetable->id).'.pdf';

        return $this->pdfService->download('pdf.goza_fire_department', $viewData, $filename, 'landscape');
    }

    public function renderDompdf(Timetable $timetable): Dompdf
    {
        return $this->pdfService->renderDompdf('pdf.goza_fire_department', $this->buildViewData($timetable), 'landscape');
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(Timetable $timetable): array
    {
        $timetable->loadMissing('festivalEdition');
        $screenData = $this->calculatorService->getScreenData($timetable);

        return [
            'timetable' => $timetable,
            'edition' => $timetable->festivalEdition ?? FestivalEdition::orderedDesc()->first(),
            'allocations' => $screenData['allocations'],
            'eligibleItems' => $screenData['eligible_items'],
            'excludedItems' => $screenData['excluded_items'],
            'summary' => $screenData['summary'],
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
