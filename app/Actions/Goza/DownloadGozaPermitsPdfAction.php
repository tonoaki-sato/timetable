<?php

namespace App\Actions\Goza;

use App\Enums\BoothFacilityCategory;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\SiteMapType;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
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
        $editionId = $timetable->festival_edition_id;
        $dayNumber = $timetable->resolveEditionDayNumber();

        $boothItems = $editionId !== null
            ? BoothFacilityMaster::query()
                ->where('festival_edition_id', $editionId)
                ->forParticipationDayNumber($dayNumber)
                ->whereIn('category', BoothFacilityCategory::boothValues())
                ->whereHas('gozaBoothAssignment.gozaApplication', fn ($q) => $q->where('status', GozaApplicationStatus::Approved->value))
                ->with([
                    'area',
                    'vendor',
                    'gozaBoothAssignment.gozaApplication.lines',
                    'siteMapPlacements' => static function ($pq) use ($editionId): void {
                        $pq->whereHas('siteMap', static function ($sq) use ($editionId): void {
                            $sq->where('festival_edition_id', $editionId)
                                ->where('map_type', SiteMapType::BoothFacility->value);
                        })->orderBy('site_map_id')->orderBy('id');
                    },
                ])
                ->orderBy('id')
                ->get()
                ->sortBy(static fn (BoothFacilityMaster $m): array => [
                    $m->presenter()->primaryPlacementCode() ?? 'ZZZZ',
                    $m->id,
                ])
                ->values()
            : collect();

        return [
            'timetable' => $timetable,
            'edition' => $timetable->festivalEdition ?? FestivalEdition::orderedDesc()->first(),
            'boothItems' => $boothItems,
            'generatedAt' => now()->format('Y年m月d日'),
        ];
    }
}
