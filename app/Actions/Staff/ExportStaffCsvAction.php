<?php

namespace App\Actions\Staff;

use App\Repositories\Contracts\StaffRepositoryInterface;
use App\Support\Csv\CsvCellSanitizer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportStaffCsvAction
{
    public function __construct(
        protected StaffRepositoryInterface $staffRepository
    ) {}

    /**
     * スタッフ名簿のCSVエクスポート（UTF-8 with BOM）StreamedResponseを生成
     */
    public function execute(): StreamedResponse
    {
        $fileName = 'staff_list_'.now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function (): void {
            $handle = fopen('php://output', 'w');

            // Excel文字化け防止用 UTF-8 BOM
            fwrite($handle, "\xEF\xBB\xBF");

            // CSVヘッダー行
            fputcsv($handle, [
                'ID',
                '氏名',
                'フリガナ',
                '属性',
                '所属',
                '登録経路',
                '稼働状態',
                'マイシフトURL',
            ]);

            $this->staffRepository->chunkAllOrderedById(200, function ($staffList) use ($handle): void {
                foreach ($staffList as $staff) {
                    $shiftUrl = route('staff.myshift', ['token' => $staff->access_token]);

                    fputcsv($handle, [
                        $staff->id,
                        CsvCellSanitizer::sanitizeForExport($staff->name),
                        CsvCellSanitizer::sanitizeForExport($staff->kana),
                        CsvCellSanitizer::sanitizeForExport($staff->presenter()->attributeLabel()),
                        CsvCellSanitizer::sanitizeForExport($staff->affiliation),
                        $staff->registered_via === 'self' ? 'セルフ登録' : '本部登録',
                        $staff->is_active ? '稼働可能' : '停止中',
                        $shiftUrl,
                    ]);
                }
            });

            fclose($handle);
        }, 200, $headers);
    }
}
