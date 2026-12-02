<?php

namespace App\Actions\Equipment;

use App\DTOs\EquipmentRequirementItemDTO;
use App\Models\FestivalEdition;
use App\Services\EquipmentRequirementAggregationService;
use App\Support\CsvSanitizer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportEquipmentRequirementsCsvAction
{
    public function __construct(
        protected EquipmentRequirementAggregationService $aggregationService,
    ) {}

    /**
     * 開催回次別の年次資機材必要数一覧を CSV 出力（UTF-8 with BOM）
     */
    public function execute(FestivalEdition $edition): StreamedResponse
    {
        $fileName = 'equipment_requirements_'.$edition->year.'_'.now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $aggregated = $this->aggregationService->aggregateForEdition($edition);
        /** @var array<int, EquipmentRequirementItemDTO> $allItems */
        $allItems = array_merge(
            $aggregated['committee_items'],
            $aggregated['rental_items'],
            $aggregated['personal_items']
        );

        return response()->stream(function () use ($allItems): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                '区分',
                '資材管理コード',
                '品目名',
                '規格・寸法',
                '保管場所/手配先',
                'ござ市確定分',
                'ブース・設備/算定最大分',
                '最終必要数',
                '単位',
                '算出内訳',
            ]);

            foreach ($allItems as $item) {
                $breakdownText = implode(' ／ ', array_map(
                    static fn (array $b): string => "{$b['label']}: {$b['quantity']}{$b['unit']}",
                    $item->breakdowns
                ));

                fputcsv($handle, [
                    CsvSanitizer::sanitizeForExport($item->equipment->type_enum->shortLabel()),
                    CsvSanitizer::sanitizeForExport($item->code),
                    CsvSanitizer::sanitizeForExport($item->name),
                    CsvSanitizer::sanitizeForExport($item->specification),
                    CsvSanitizer::sanitizeForExport($item->storageLocationName),
                    $item->gozaQuantity,
                    $item->boothPeakQuantity + $item->calculatedPeakQuantity,
                    $item->totalRequiredQuantity,
                    CsvSanitizer::sanitizeForExport($item->unit),
                    CsvSanitizer::sanitizeForExport($breakdownText),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
