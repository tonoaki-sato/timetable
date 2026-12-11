<?php

namespace App\Actions\Equipment;

use App\DTOs\EquipmentRequirementItemDTO;
use App\Models\FestivalEdition;
use App\Services\EquipmentRequirementAggregationService;
use App\Services\PdfService;
use Dompdf\Dompdf;
use Illuminate\Http\Response;

class DownloadEquipmentRequirementsPdfAction
{
    public function __construct(
        protected PdfService $pdfService,
        protected EquipmentRequirementAggregationService $aggregationService,
    ) {}

    public function execute(FestivalEdition $edition): Response
    {
        $filename = 'equipment_requirements_'.$edition->year.'_'.now()->format('Ymd_His').'.pdf';

        return $this->pdfService->download(
            'pdf.equipment_requirements',
            $this->buildViewData($edition),
            $filename,
            'portrait'
        );
    }

    public function renderDompdf(FestivalEdition $edition): Dompdf
    {
        return $this->pdfService->renderDompdf(
            'pdf.equipment_requirements',
            $this->buildViewData($edition),
            'portrait'
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildViewData(FestivalEdition $edition): array
    {
        $edition->loadMissing('timetables');
        $aggregated = $this->aggregationService->aggregateForEdition($edition);

        $filterNeeded = static fn (array $items): array => array_values(array_filter(
            $items,
            static fn (EquipmentRequirementItemDTO $item): bool => $item->totalRequiredQuantity > 0
                || $item->stockQuantity !== null
                || $item->bringInQuantity !== null
        ));

        return [
            'edition' => $edition,
            'committeeItems' => $filterNeeded($aggregated['committee_items']),
            'rentalItems' => $filterNeeded($aggregated['rental_items']),
            'personalItems' => $filterNeeded($aggregated['personal_items']),
            'summary' => $aggregated['summary'],
            'generatedAt' => now()->format('Y年m月d日 H:i'),
        ];
    }
}
