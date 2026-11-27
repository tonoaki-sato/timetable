<?php

namespace App\Actions\Goza;

use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\LayoutItemType;
use App\Models\FestivalEdition;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\Timetable;
use App\Services\PdfService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadGozaPermitsPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
    ) {}

    public function execute(Timetable $timetable): Response
    {
        $viewData = $this->buildViewData($timetable);
        $filename = 'goza_permits_'.($timetable->target_date?->format('Ymd') ?? $timetable->id).'.pdf';

        return $this->pdfService->download('pdf.goza_permits', $viewData, $filename, 'portrait');
    }

    public function renderDompdf(Timetable $timetable): Dompdf
    {
        return $this->pdfService->renderDompdf('pdf.goza_permits', $this->buildViewData($timetable), 'portrait');
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(Timetable $timetable): array
    {
        $timetable->loadMissing('festivalEdition');
        $mapIds = LayoutMap::query()->where('timetable_id', $timetable->id)->pluck('id');

        $boothItems = $mapIds->isEmpty()
            ? collect()
            : LayoutItem::query()
                ->whereIn('layout_map_id', $mapIds)
                ->where('item_type', LayoutItemType::Booth->value)
                ->whereHas('gozaApplication', fn ($q) => $q->where('status', GozaApplicationStatus::Approved->value))
                ->with(['area', 'vendor', 'gozaApplication.lines', 'extinguisherAllocation'])
                ->orderBy('code')
                ->get();

        return [
            'timetable' => $timetable,
            'edition' => $timetable->festivalEdition ?? FestivalEdition::orderedDesc()->first(),
            'boothItems' => $boothItems,
            'generatedAt' => now()->format('Y年m月d日'),
        ];
    }
}
