<?php

namespace App\Actions\Rental;

use App\Models\FestivalEdition;
use App\Models\RentalOrderLine;
use App\Repositories\Contracts\RentalOrderRepositoryInterface;
use App\Services\RentalOrderService;
use App\Support\Csv\CsvCellSanitizer;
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
            static fn (RentalOrderLine $line): bool => $line->isEquipment() && (int) $line->quantity > 0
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
                '数量',
                '単位',
                '適用単価(税抜)',
                '金額(税抜)',
                '備考',
            ]);

            foreach ($equipmentLines as $line) {
                fputcsv($handle, [
                    CsvCellSanitizer::sanitizeForExport($line->line_type_enum->label()),
                    CsvCellSanitizer::sanitizeForExport($line->name),
                    CsvCellSanitizer::sanitizeForExport((string) ($line->equipment?->specification ?? '')),
                    (int) $line->quantity,
                    CsvCellSanitizer::sanitizeForExport($line->unit),
                    (int) $line->unit_price,
                    $line->subtotal,
                    CsvCellSanitizer::sanitizeForExport((string) ($line->notes ?? '')),
                ]);
            }

            foreach ($expenseLines as $line) {
                if ($line->isOverhead()) {
                    $formattedRate = $line->presenter()->formattedRate();
                    fputcsv($handle, [
                        CsvCellSanitizer::sanitizeForExport($line->line_type_enum->label()),
                        CsvCellSanitizer::sanitizeForExport($line->name),
                        CsvCellSanitizer::sanitizeForExport("資機材費＋労務費等の{$formattedRate}%"),
                        (int) $line->quantity,
                        CsvCellSanitizer::sanitizeForExport($line->unit),
                        CsvCellSanitizer::sanitizeForExport("{$formattedRate}%"),
                        $totals->lineSubtotal($line),
                        CsvCellSanitizer::sanitizeForExport((string) ($line->notes ?? '')),
                    ]);
                } else {
                    fputcsv($handle, [
                        CsvCellSanitizer::sanitizeForExport($line->line_type_enum->label()),
                        CsvCellSanitizer::sanitizeForExport($line->name),
                        '',
                        (int) $line->quantity,
                        CsvCellSanitizer::sanitizeForExport($line->unit),
                        (int) $line->unit_price,
                        $totals->lineSubtotal($line),
                        CsvCellSanitizer::sanitizeForExport((string) ($line->notes ?? '')),
                    ]);
                }
            }

            fputcsv($handle, ['集計', '資機材費 計 (税抜)', '', '', '', '', $totals->equipmentSubtotal, '']);
            fputcsv($handle, ['集計', '労務費等 計 (税抜)', '', '', '', '', $totals->laborExpenseSubtotal, '']);
            fputcsv($handle, ['集計', '営業経費 計 (税抜)', '', '', '', '', $totals->overheadSubtotal, '（資機材費 計＋労務費等 計）×料率・円未満切り捨て']);
            fputcsv($handle, ['集計', '値引き・調整 計 (税抜)', '', '', '', '', $totals->discountSubtotal, '']);
            fputcsv($handle, ['集計', '税抜合計', '', '', '', '', $totals->subtotalExclTax, '']);
            fputcsv($handle, ['集計', sprintf('消費税 (%.1f%%)', $totals->taxRate), '', '', '', '', $totals->taxAmount, '円未満切り捨て']);
            fputcsv($handle, ['集計', '税込合計', '', '', '', '', $totals->totalInclTax, '']);

            fclose($handle);
        }, 200, $headers);
    }
}
