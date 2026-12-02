<?php

namespace App\Actions\Rental;

use App\Models\FestivalEdition;
use App\Models\RentalOrderLine;
use App\Repositories\Contracts\RentalOrderRepositoryInterface;
use App\Services\RentalOrderService;
use App\Support\CsvSanitizer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportRentalOrderCsvAction
{
    public function __construct(
        protected RentalOrderRepositoryInterface $rentalOrderRepository,
        protected RentalOrderService $rentalOrderService,
    ) {}

    /**
     * 開催回次のレンタル資機材数量・レンタル料内訳書を UTF-8 BOM 付き CSV で出力
     */
    public function execute(FestivalEdition $edition): StreamedResponse
    {
        $order = $this->rentalOrderRepository->findByEdition($edition);
        $totals = $this->rentalOrderService->calculateTotals($order);
        $lines = $order?->lines ?? collect();

        $equipmentLines = $lines->filter(
            static fn (RentalOrderLine $line): bool => $line->isEquipment() && $line->total_quantity > 0
        );
        $expenseLines = $lines->filter(
            static fn (RentalOrderLine $line): bool => ! $line->isEquipment()
        );

        $fileName = 'rental_order_'.$edition->year.'_'.now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($equipmentLines, $expenseLines, $totals): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                '区分',
                '品目・項目名',
                '規格・寸法',
                '運営分数量',
                'ござ市分数量',
                '合計数量',
                '単位',
                '適用単価(税抜)',
                '金額(税抜)',
                '備考',
            ]);

            foreach ($equipmentLines as $line) {
                fputcsv($handle, [
                    CsvSanitizer::sanitizeForExport($line->line_type_enum->label()),
                    CsvSanitizer::sanitizeForExport($line->name),
                    CsvSanitizer::sanitizeForExport((string) ($line->equipment?->specification ?? '')),
                    (int) $line->quantity,
                    (int) $line->goza_quantity,
                    $line->total_quantity,
                    CsvSanitizer::sanitizeForExport($line->unit),
                    (int) $line->unit_price,
                    $line->subtotal,
                    CsvSanitizer::sanitizeForExport((string) ($line->notes ?? '')),
                ]);
            }

            foreach ($expenseLines as $line) {
                fputcsv($handle, [
                    CsvSanitizer::sanitizeForExport($line->line_type_enum->label()),
                    CsvSanitizer::sanitizeForExport($line->name),
                    '',
                    (int) $line->quantity,
                    0,
                    $line->total_quantity,
                    CsvSanitizer::sanitizeForExport($line->unit),
                    (int) $line->unit_price,
                    $line->subtotal,
                    CsvSanitizer::sanitizeForExport((string) ($line->notes ?? '')),
                ]);
            }

            fputcsv($handle, ['集計', '資機材 税抜小計', '', '', '', '', '', '', $totals->equipmentSubtotal, '']);
            fputcsv($handle, ['集計', '諸経費・値引き 税抜小計', '', '', '', '', '', '', $totals->expenseSubtotal, '']);
            fputcsv($handle, ['集計', '税抜合計', '', '', '', '', '', '', $totals->subtotalExclTax, '']);
            fputcsv($handle, ['集計', sprintf('消費税 (%.1f%%)', $totals->taxRate), '', '', '', '', '', '', $totals->taxAmount, '円未満切り捨て']);
            fputcsv($handle, ['集計', '税込合計', '', '', '', '', '', '', $totals->totalInclTax, '']);

            fclose($handle);
        }, 200, $headers);
    }
}
