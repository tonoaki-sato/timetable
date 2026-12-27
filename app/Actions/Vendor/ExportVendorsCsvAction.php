<?php

namespace App\Actions\Vendor;

use App\Repositories\Contracts\VendorRepositoryInterface;
use App\Support\Csv\CsvCellSanitizer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportVendorsCsvAction
{
    public function __construct(
        protected VendorRepositoryInterface $vendorRepository
    ) {}

    /**
     * 出展・出店者マスターのCSVエクスポート（UTF-8 with BOM）
     */
    public function execute(bool $includeSensitive = false): StreamedResponse
    {
        $fileName = 'vendors_'.now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $vendors = $this->vendorRepository->getAll();

        return response()->stream(function () use ($vendors, $includeSensitive): void {
            $handle = fopen('php://output', 'w');

            // Excel文字化け防止用 UTF-8 BOM
            fwrite($handle, "\xEF\xBB\xBF");

            $csvHeaders = [
                'ID',
                '出展・出店者名',
            ];
            if ($includeSensitive) {
                $csvHeaders[] = '窓口担当者';
                $csvHeaders[] = '連絡先';
                $csvHeaders[] = '特記事項・備考';
            }
            fputcsv($handle, $csvHeaders);

            foreach ($vendors as $vendor) {
                $row = [
                    $vendor->id,
                    CsvCellSanitizer::sanitizeForExport($vendor->name),
                ];

                if ($includeSensitive) {
                    $row[] = CsvCellSanitizer::sanitizeForExport($vendor->contact_person);
                    $row[] = CsvCellSanitizer::sanitizeForExport($vendor->contact);
                    $row[] = CsvCellSanitizer::sanitizeForExport($vendor->notes);
                }

                fputcsv($handle, $row);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
