<?php

namespace App\Actions\Equipment;

use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Support\Csv\CsvCellSanitizer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportEquipmentsCsvAction
{
    public function __construct(
        protected EquipmentRepositoryInterface $equipmentRepository
    ) {}

    /**
     * 資機材マスターのCSVエクスポート（UTF-8 with BOM・8列形式）
     */
    public function execute(): StreamedResponse
    {
        $fileName = 'equipments_'.now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $equipments = $this->equipmentRepository->getAllOrdered();

        return response()->stream(function () use ($equipments): void {
            $handle = fopen('php://output', 'w');

            // Excel文字化け防止用 UTF-8 BOM
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID',
                '備品名',
                '規格・寸法',
                '区分',
                '単位',
                '保管場所',
                '所有者',
                '備考',
            ]);

            foreach ($equipments as $equipment) {
                $typeLabel = $equipment->type_enum->label();

                fputcsv($handle, [
                    $equipment->id,
                    CsvCellSanitizer::sanitizeForExport($equipment->name),
                    CsvCellSanitizer::sanitizeForExport($equipment->specification),
                    CsvCellSanitizer::sanitizeForExport($typeLabel),
                    CsvCellSanitizer::sanitizeForExport($equipment->unit),
                    CsvCellSanitizer::sanitizeForExport($equipment->presenter()->storageLocationName()),
                    CsvCellSanitizer::sanitizeForExport($equipment->presenter()->ownerStaffName()),
                    CsvCellSanitizer::sanitizeForExport($equipment->description),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
