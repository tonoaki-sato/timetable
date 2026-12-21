<?php

namespace App\Actions\Goza;

use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\ParticipationDay;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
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

    public function execute(FestivalEdition $edition): Response
    {
        $viewData = $this->buildViewData($edition);
        $filename = 'goza_permits_'.$edition->year.'.pdf';

        return $this->pdfService->download('pdf.goza_permits', $viewData, $filename, 'portrait');
    }

    public function renderDompdf(FestivalEdition $edition): Dompdf
    {
        return $this->pdfService->renderDompdf('pdf.goza_permits', $this->buildViewData($edition), 'portrait');
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(FestivalEdition $edition): array
    {
        $periodLabel = $this->checkinService->resolvePeriodLabel($edition);

        $applications = GozaApplication::query()
            ->where('festival_edition_id', $edition->id)
            ->where('status', GozaApplicationStatus::Approved->value)
            ->with(['vendor', 'lines'])
            ->orderBy('application_code')
            ->get();

        $boothMastersByVendor = $this->checkinService->resolveBoothMastersByVendorForEdition((int) $edition->id);

        $permitRows = [];
        foreach ($applications as $app) {
            $vendorBooths = $app->vendor_id !== null
                ? ($boothMastersByVendor->get($app->vendor_id) ?? collect())
                : collect();
            /** @var BoothFacilityMaster|null $primary */
            $primary = $vendorBooths->first();
            $participationDay = $this->checkinService->resolveParticipationDay($vendorBooths);

            $codes = $vendorBooths
                ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
                ->filter()
                ->unique()
                ->values()
                ->all();
            $primaryCode = $codes[0] ?? null;

            $participationLabel = match ($participationDay) {
                ParticipationDay::Day1 => '1日目のみ',
                ParticipationDay::Day2 => '2日目のみ',
                ParticipationDay::Both => '両日',
            };

            $permitRows[] = [
                'application' => $app,
                'vendor_name' => $app->vendor?->name ?? '(名称未設定)',
                'code' => $codes !== [] ? implode(', ', $codes) : '未配置',
                'sort_code' => $primaryCode ?? 'ZZZZ',
                'area_name' => $primary?->area?->name ?? '通り',
                'location_description' => $primary?->location_description,
                'participation_label' => $participationLabel,
            ];
        }

        usort($permitRows, static function (array $a, array $b): int {
            return strcmp($a['sort_code'], $b['sort_code'])
                ?: strcmp($a['application']->application_code, $b['application']->application_code);
        });

        return [
            'edition' => $edition,
            'periodLabel' => $periodLabel,
            'permitRows' => $permitRows,
            'generatedAt' => now()->format('Y年m月d日'),
        ];
    }
}
