<?php

namespace App\Actions\Goza;

use App\DTOs\Goza\GozaReceptionRowDTO;
use App\Models\Timetable;
use App\Services\GozaCheckinService;
use App\Support\CsvSanitizer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportGozaReceptionLedgerCsvAction
{
    public function __construct(
        protected GozaCheckinService $checkinService,
    ) {}

    public function execute(Timetable $timetable, bool $includeSensitive = false): StreamedResponse
    {
        $reception = $this->checkinService->getReceptionData($timetable);
        $rows = $reception['rows'];

        $fileName = 'goza_reception_ledger_'.($timetable->target_date?->format('Ymd') ?? $timetable->id).'_'.now()->format('His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($timetable, $rows, $includeSensitive): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                '運行日',
                'コマ番号',
                '申込番号',
                '屋号・出店者',
                '担当者',
                '連絡先',
                '加盟区分',
                '当日出欠',
                '出店料小計',
                '貸出備品料小計',
                '特例調整額',
                '契約確定額(2日分)',
                '本日要集金額',
                '本日集金済額',
                '他日程集金済',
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
                    CsvSanitizer::sanitizeForExport($timetable->target_date?->format('Y-m-d') ?? $timetable->name),
                    CsvSanitizer::sanitizeForExport(implode(', ', $row->boothCodes) ?: '未配置'),
                    CsvSanitizer::sanitizeForExport($app->application_code),
                    CsvSanitizer::sanitizeForExport($app->vendor?->name ?? ''),
                    CsvSanitizer::sanitizeForExport($includeSensitive ? ($app->vendor?->contact_person ?? '') : '非公開'),
                    CsvSanitizer::sanitizeForExport($includeSensitive ? ($app->vendor?->contact ?? '') : '非公開'),
                    CsvSanitizer::sanitizeForExport($app->member_type_enum->shortLabel()),
                    CsvSanitizer::sanitizeForExport($row->attendanceEnum->label()),
                    (int) $app->booth_fee_subtotal,
                    (int) $app->rental_fee_subtotal,
                    (int) $app->fee_adjustment,
                    (int) $app->total_fee,
                    (int) $row->dueAmountToday,
                    (int) $row->collectedAmountToday,
                    $row->paidOtherDay ? '済('.$row->paidOtherDayLabel.')' : '未',
                    (int) $row->itemSalesTodayAmount,
                    CsvSanitizer::sanitizeForExport($equipText),
                    CsvSanitizer::sanitizeForExport($ci?->notes ?? ($app->adjustment_reason ?? '')),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
