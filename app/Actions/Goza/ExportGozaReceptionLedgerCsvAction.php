<?php

namespace App\Actions\Goza;

use App\DTOs\Goza\GozaReceptionRowDTO;
use App\Models\FestivalEdition;
use App\Services\GozaCheckinService;
use App\Support\Csv\CsvCellSanitizer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportGozaReceptionLedgerCsvAction
{
    public function __construct(
        protected GozaCheckinService $checkinService,
    ) {}

    public function execute(FestivalEdition $edition, bool $includeSensitive = false): StreamedResponse
    {
        $reception = $this->checkinService->getReceptionData($edition);
        $rows = $reception['rows'];

        $fileName = 'goza_reception_ledger_'.$edition->year.'_'.now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($edition, $rows, $includeSensitive): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                '開催回次',
                '参加日程',
                'コマ番号',
                '申込番号',
                '屋号・出店者',
                '担当者',
                '連絡先',
                '加盟区分',
                '1日目出欠',
                '2日目出欠',
                '出店料小計',
                '貸出備品料小計',
                '特例調整額',
                '契約確定額(2日分)',
                '集金状態',
                '集金済額',
                '集金日',
                '当日追加販売合計',
                '貸出備品契約明細',
                '備考',
            ]);

            foreach ($rows as $row) {
                /** @var GozaReceptionRowDTO $row */
                $app = $row->application;
                $ci = $row->checkin;
                $equipText = collect($row->rentalEquipments)
                    ->map(static fn (array $eq): string => sprintf('%s×%d%s', $eq['name'], $eq['requested_qty'], $eq['unit_label']))
                    ->implode(' / ');

                fputcsv($handle, [
                    CsvCellSanitizer::sanitizeForExport($edition->name),
                    CsvCellSanitizer::sanitizeForExport($row->participationDays->label()),
                    CsvCellSanitizer::sanitizeForExport(implode(', ', $row->boothCodes) ?: '未配置'),
                    CsvCellSanitizer::sanitizeForExport($app->application_code),
                    CsvCellSanitizer::sanitizeForExport($app->vendor?->name ?? ''),
                    CsvCellSanitizer::sanitizeForExport($includeSensitive ? ($app->vendor?->contact_person ?? '') : '非公開'),
                    CsvCellSanitizer::sanitizeForExport($includeSensitive ? ($app->vendor?->contact ?? '') : '非公開'),
                    CsvCellSanitizer::sanitizeForExport($app->member_type_enum->shortLabel()),
                    CsvCellSanitizer::sanitizeForExport($row->participatesDay1 ? $row->day1AttendanceEnum->label() : '対象外'),
                    CsvCellSanitizer::sanitizeForExport($row->participatesDay2 ? $row->day2AttendanceEnum->label() : '対象外'),
                    (int) $app->booth_fee_subtotal,
                    (int) $app->rental_fee_subtotal,
                    (int) $app->fee_adjustment,
                    (int) $app->total_fee,
                    $row->paymentCompleted ? '済' : '未',
                    (int) $row->collectedAmount,
                    $row->collectedDay !== null ? "{$row->collectedDay}日目" : '',
                    (int) $row->itemSalesAmount,
                    CsvCellSanitizer::sanitizeForExport($equipText),
                    CsvCellSanitizer::sanitizeForExport($ci?->notes ?? ($app->adjustment_reason ?? '')),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
