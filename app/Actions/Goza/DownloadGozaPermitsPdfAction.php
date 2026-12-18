<?php

namespace App\Actions\Goza;

use App\Enums\Goza\GozaApplicationStatus;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\Timetable;
use App\Services\GozaCheckinService;
use App\Services\PdfService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadGozaPermitsPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected GozaCheckinService $checkinService,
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

        $permitRows = [];
        if ($editionId !== null) {
            $applications = GozaApplication::query()
                ->where('festival_edition_id', $editionId)
                ->where('status', GozaApplicationStatus::Approved->value)
                ->with(['vendor', 'lines'])
                ->orderBy('application_code')
                ->get();

            $boothMastersByVendor = $this->checkinService->resolveBoothMastersByVendorForDay((int) $editionId, $dayNumber);

            foreach ($applications as $app) {
                $vendorBooths = $app->vendor_id !== null
                    ? ($boothMastersByVendor->get($app->vendor_id) ?? collect())
                    : collect();
                /** @var BoothFacilityMaster|null $primary */
                $primary = $vendorBooths->first();

                $codes = $vendorBooths
                    ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
                    ->filter()
                    ->values()
                    ->all();
                $primaryCode = $codes[0] ?? null;

                $permitRows[] = [
                    'application' => $app,
                    'vendor_name' => $app->vendor?->name ?? '(名称未設定)',
                    'code' => $codes !== [] ? implode(', ', $codes) : '未配置',
                    'sort_code' => $primaryCode ?? 'ZZZZ',
                    'area_name' => $primary?->area?->name ?? '通り',
                    'location_description' => $primary?->location_description,
                ];
            }

            usort($permitRows, static function (array $a, array $b): int {
                return strcmp($a['sort_code'], $b['sort_code'])
                    ?: strcmp($a['application']->application_code, $b['application']->application_code);
            });
        }

        return [
            'timetable' => $timetable,
            'edition' => $timetable->festivalEdition ?? FestivalEdition::orderedDesc()->first(),
            'permitRows' => $permitRows,
            'generatedAt' => now()->format('Y年m月d日'),
        ];
    }
}
