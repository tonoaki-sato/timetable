<?php

namespace App\Actions\Equipment;

use App\DTOs\EquipmentRequirementItemDTO;
use App\Models\FestivalEdition;
use App\Services\EquipmentRequirementAggregationService;
use App\Support\Csv\CsvCellSanitizer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportEquipmentRequirementsCsvAction
{
    public function __construct(
        protected EquipmentRequirementAggregationService $aggregationService,
    ) {}

    /**
     * 開催回次別の年次資機材必要数・在庫一覧を CSV 出力（UTF-8 with BOM）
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
                '所有者',
                '自動算定数',
                '確定必要数',
                '在庫数/持込数',
                '過不足',
                '単位',
                '年次メモ',
                '算出内訳',
            ]);

            foreach ($allItems as $item) {
                $breakdownText = implode(' ／ ', array_map(
                    static fn (array $b): string => "{$b['label']}: {$b['quantity']}{$b['unit']}",
                    $item->breakdowns
                ));
                $supplyQty = $item->stockQuantity ?? $item->bringInQuantity;

                fputcsv($handle, [
                    CsvCellSanitizer::sanitizeForExport($item->equipment->type_enum->shortLabel()),
                    CsvCellSanitizer::sanitizeForExport($item->code),
                    CsvCellSanitizer::sanitizeForExport($item->name),
                    CsvCellSanitizer::sanitizeForExport($item->specification),
                    CsvCellSanitizer::sanitizeForExport($item->storageLocationName),
                    CsvCellSanitizer::sanitizeForExport($item->ownerStaffName),
                    $item->autoRequiredQuantity,
                    $item->totalRequiredQuantity,
                    $supplyQty !== null ? $supplyQty : '',
                    $item->shortageOrSurplus !== null ? $item->shortageOrSurplus : '',
                    CsvCellSanitizer::sanitizeForExport($item->unit),
                    CsvCellSanitizer::sanitizeForExport($item->editionNotes),
                    CsvCellSanitizer::sanitizeForExport($breakdownText),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
