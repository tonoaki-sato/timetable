<?php

namespace App\Actions\Goza;

use App\Models\GozaApplication;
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
                '契約確定額(2日分)',
                '本日要集金額',
                '本日集金済額',
                '他日程集金済',
                '許可証交付状態',
                '基本ゴミ袋交付状態',
                '追加ゴミ袋売上',
                '貸出備品明細',
                '消火器番号',
                '備考',
            ]);

            foreach ($rows as $row) {
                /** @var GozaApplication $app */
                $app = $row['application'];
                $ci = $row['checkin'];
                $extCodes = $app->layoutItems->map(fn ($i) => $i->extinguisherAllocation?->extinguisher_code)->filter()->unique()->implode(', ');
                $handoverText = collect($row['handovers'])
                    ->map(static fn (array $h): string => sprintf('%s×%d%s(引%d/返%d)', $h['name'], $h['requested_qty'], $h['unit_label'], $h['delivered_qty'], $h['returned_qty']))
                    ->implode(' / ');

                fputcsv($handle, [
                    CsvSanitizer::sanitizeForExport($timetable->target_date?->format('Y-m-d') ?? $timetable->name),
                    CsvSanitizer::sanitizeForExport(implode(', ', $row['booth_codes']) ?: '未配置'),
                    CsvSanitizer::sanitizeForExport($app->application_code),
                    CsvSanitizer::sanitizeForExport($app->vendor?->name ?? ''),
                    CsvSanitizer::sanitizeForExport($includeSensitive ? ($app->vendor?->contact_person ?? '') : '非公開'),
                    CsvSanitizer::sanitizeForExport($includeSensitive ? ($app->vendor?->contact ?? '') : '非公開'),
                    CsvSanitizer::sanitizeForExport($app->member_type_enum->shortLabel()),
                    CsvSanitizer::sanitizeForExport($row['attendance_enum']->label()),
                    (int) $app->total_fee,
                    (int) $row['due_amount_today'],
                    (int) ($ci?->collected_amount ?? 0),
                    $row['paid_other_day'] ? '済('.$row['paid_other_day_label'].')' : '未',
                    $row['permit_anywhere'] ? '済' : '未',
                    $row['bags_anywhere'] ? '済' : '未',
                    (int) ($ci?->extra_bag_sales_amount ?? 0),
                    CsvSanitizer::sanitizeForExport($handoverText),
                    CsvSanitizer::sanitizeForExport($extCodes ?: '対象外'),
                    CsvSanitizer::sanitizeForExport($ci?->notes ?? ($app->adjustment_reason ?? '')),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
