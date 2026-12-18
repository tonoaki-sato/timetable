<?php

namespace App\Actions\Goza;

use App\DTOs\GozaApplicationFilterDTO;
use App\Enums\Goza\GozaApplicationSource;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaMemberType;
use App\Enums\Goza\GozaNotificationStatus;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Repositories\Contracts\GozaApplicationRepositoryInterface;
use App\Services\PdfService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadGozaApplicationsPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected GozaApplicationRepositoryInterface $applicationRepository,
    ) {}

    public function execute(GozaApplicationFilterDTO $filter, bool $includeSensitive = false): Response
    {
        $viewData = $this->buildViewData($filter, $includeSensitive);
        $editionYear = $viewData['edition']?->year ?? now()->year;
        $filename = 'goza_applications_'.$editionYear.'_'.now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download('pdf.goza_applications', $viewData, $filename, 'landscape');
    }

    public function renderDompdf(GozaApplicationFilterDTO $filter, bool $includeSensitive = false): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.goza_applications',
            $this->buildViewData($filter, $includeSensitive),
            'landscape'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(GozaApplicationFilterDTO $filter, bool $includeSensitive = false): array
    {
        $edition = $filter->festivalEditionId !== null
            ? FestivalEdition::find($filter->festivalEditionId)
            : FestivalEdition::orderedDesc()->first();

        $effectiveFilter = new GozaApplicationFilterDTO(
            festivalEditionId: $filter->festivalEditionId ?? $edition?->id,
            source: $filter->source,
            memberType: $filter->memberType,
            boothCategory: $filter->boothCategory,
            status: $filter->status,
            confirmed: $filter->confirmed,
            notificationStatus: $filter->notificationStatus,
            watchlistedOnly: $filter->watchlistedOnly,
            search: $filter->search,
            sort: $filter->sort,
            direction: $filter->direction,
            perPage: $filter->perPage,
        );

        $applications = $this->applicationRepository->getForPdfExport($effectiveFilter);

        $equipmentBuckets = [];
        $totalBoothUnits = 0.0;
        $totalFeeSum = 0;
        $approvedCount = 0;

        foreach ($applications as $app) {
            /** @var GozaApplication $app */
            $totalBoothUnits += (float) $app->total_booth_units;
            $totalFeeSum += (int) $app->total_fee;
            if ($app->status === GozaApplicationStatus::Approved->value) {
                $approvedCount++;
            }

            foreach ($app->equipments as $eqLine) {
                $requestedQty = (int) $eqLine->requested_qty;
                if ($requestedQty <= 0) {
                    continue;
                }

                $rentalItem = $eqLine->rentalItem;
                $rentalItemId = (int) $eqLine->goza_rental_item_id;
                $packSize = max(1, (int) ($eqLine->unit_pack_size ?: ($rentalItem?->unit_pack_size ?? 1)));
                $physicalQty = $requestedQty * $packSize;
                $unitLabel = (string) ($eqLine->unit_label ?: ($rentalItem?->unit_label ?? '個'));

                if (! isset($equipmentBuckets[$rentalItemId])) {
                    $equipmentBuckets[$rentalItemId] = [
                        'goza_rental_item_id' => $rentalItemId,
                        'name' => (string) ($rentalItem?->name ?? '貸出品'),
                        'role_label' => $rentalItem?->item_role_enum->shortLabel() ?? 'その他',
                        'unit_label' => $unitLabel,
                        'unit_pack_size' => $packSize,
                        'display_order' => (int) ($rentalItem?->display_order ?? 9999),
                        'application_count' => 0,
                        'total_requested_qty' => 0,
                        'total_physical_qty' => 0,
                        'total_bundled_qty' => 0,
                    ];
                }

                $equipmentBuckets[$rentalItemId]['application_count']++;
                $equipmentBuckets[$rentalItemId]['total_requested_qty'] += $requestedQty;
                $equipmentBuckets[$rentalItemId]['total_physical_qty'] += $physicalQty;
                $equipmentBuckets[$rentalItemId]['total_bundled_qty'] += (int) $eqLine->bundled_qty;
            }
        }

        $equipmentSummaries = array_values($equipmentBuckets);
        usort($equipmentSummaries, static function (array $a, array $b): int {
            return ($a['display_order'] <=> $b['display_order'])
                ?: ($a['goza_rental_item_id'] <=> $b['goza_rental_item_id']);
        });

        return [
            'edition' => $edition,
            'applications' => $applications,
            'filterLabels' => $this->buildFilterLabels($effectiveFilter),
            'equipmentSummaries' => $equipmentSummaries,
            'summary' => [
                'total_count' => $applications->count(),
                'approved_count' => $approvedCount,
                'total_booth_units' => $totalBoothUnits,
                'total_fee_sum' => $totalFeeSum,
            ],
            'includeSensitive' => $includeSensitive,
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }

    /**
     * @return list<string>
     */
    protected function buildFilterLabels(GozaApplicationFilterDTO $filter): array
    {
        $labels = [];

        if ($filter->source !== null) {
            $src = GozaApplicationSource::tryFrom($filter->source);
            $labels[] = '経路: '.($src?->shortLabel() ?? $filter->source);
        }

        if ($filter->memberType !== null) {
            $mType = GozaMemberType::tryFrom($filter->memberType);
            $labels[] = '区分: '.($mType?->shortLabel() ?? $filter->memberType);
        }

        if ($filter->boothCategory !== null) {
            $cat = GozaBoothCategory::tryFrom($filter->boothCategory);
            $labels[] = '店舗種類: '.($cat?->shortLabel() ?? $filter->boothCategory);
        }

        if ($filter->status !== null) {
            $st = GozaApplicationStatus::tryFrom($filter->status);
            $labels[] = '審査状況: '.($st?->label() ?? $filter->status);
        }

        if ($filter->notificationStatus !== null) {
            $ns = GozaNotificationStatus::tryFrom($filter->notificationStatus);
            $labels[] = '通知: '.($ns?->label() ?? $filter->notificationStatus);
        }

        if ($filter->confirmed === '1') {
            $labels[] = '確認: 確認済のみ';
        } elseif ($filter->confirmed === '0') {
            $labels[] = '確認: 未確認のみ';
        }

        if ($filter->watchlistedOnly) {
            $labels[] = '要注意のみ';
        }

        if ($filter->search !== null && $filter->search !== '') {
            $labels[] = '検索: '.$filter->search;
        }

        return $labels;
    }
}
