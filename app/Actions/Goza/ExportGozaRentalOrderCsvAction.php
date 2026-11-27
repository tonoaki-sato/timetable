<?php

namespace App\Actions\Goza;

use App\Models\FestivalEdition;
use App\Services\GozaEquipmentAggregationService;
use App\Support\CsvSanitizer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportGozaRentalOrderCsvAction
{
    public function __construct(
        protected GozaEquipmentAggregationService $aggregationService,
    ) {}

    /**
     * オーバーカム発注用の確定レンタル資機材リストを UTF-8 BOM 付き CSV で出力
     */
    public function execute(FestivalEdition $edition): StreamedResponse
    {
        $aggregated = $this->aggregationService->aggregateForEdition($edition);
        $rentalItems = array_values(array_filter(
            $aggregated['rental_items'],
            static fn (array $item): bool => (int) $item['total_physical_qty'] > 0
        ));

        $fileName = 'goza_rental_order_'.$edition->year.'_'.now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($edition, $rentalItems): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                '開催回次',
                '発注先',
                '資材コード',
                '品目名',
                '規格・サイズ',
                '確定発注数量',
                '単位',
                '貸出プラン別内訳',
                '備考',
            ]);

            foreach ($rentalItems as $item) {
                $breakdownText = collect($item['breakdowns'])
                    ->map(static fn (array $b): string => sprintf(
                        '%s: %d%s(実数%d)',
                        $b['name'],
                        $b['requested_qty'],
                        $b['unit_label'],
                        $b['physical_qty']
                    ))
                    ->implode(' / ');

                fputcsv($handle, [
                    CsvSanitizer::sanitizeForExport($edition->name),
                    CsvSanitizer::sanitizeForExport('株式会社オーバーカム'),
                    CsvSanitizer::sanitizeForExport((string) ($item['code'] ?? '')),
                    CsvSanitizer::sanitizeForExport((string) $item['name']),
                    CsvSanitizer::sanitizeForExport((string) ($item['specification'] ?? '')),
                    (int) $item['total_physical_qty'],
                    CsvSanitizer::sanitizeForExport((string) $item['stock_unit']),
                    CsvSanitizer::sanitizeForExport($breakdownText),
                    CsvSanitizer::sanitizeForExport('ござ市確定申込集計分（パイプテント・三方幕は全体管理のため除外）'),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
