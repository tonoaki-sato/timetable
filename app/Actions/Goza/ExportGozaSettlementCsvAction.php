<?php

namespace App\Actions\Goza;

use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Services\GozaSettlementService;
use App\Support\Csv\CsvCellSanitizer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportGozaSettlementCsvAction
{
    public function __construct(
        protected GozaSettlementService $settlementService,
    ) {}

    public function execute(FestivalEdition $edition, bool $includeSensitive = false): StreamedResponse
    {
        $data = $this->settlementService->getSettlementData($edition);
        $rows = $data['rows'];
        $dayStats = $data['day_stats'] ?? [];
        $unassigned = $data['unassigned_item_sales'] ?? ['total_amount' => 0, 'count' => 0, 'items' => []];

        $fileName = 'goza_settlement_'.$edition->year.'_'.now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($edition, $rows, $dayStats, $unassigned, $includeSensitive): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            $dayHeaders = array_map(
                static fn (array $ds): string => ($ds['day_label'] ?? ($ds['day_number'].'日目')).'出欠',
                $dayStats
            );

            $baseHeaders = [
                '開催回次',
                '申込番号',
                '屋号・出店者',
                '加盟区分',
                '契約出店料',
                '契約貸出備品料',
                '特例調整額',
                '契約確定合計',
                '現金集金実績',
                '当日追加販売売上',
                '未収残額',
            ];
            if ($includeSensitive) {
                $baseHeaders[] = 'インシデント件数';
            }

            $tailHeaders = $includeSensitive
                ? ['確定評価ランク', '悪い点タグ', '評価・振り返りメモ']
                : [];

            fputcsv($handle, array_merge($baseHeaders, $dayHeaders, $tailHeaders));

            foreach ($rows as $row) {
                /** @var GozaApplication $app */
                $app = $row['application'];
                $eval = $row['evaluation'];

                $dayCols = [];
                foreach ($dayStats as $ds) {
                    $dayNum = (int) $ds['day_number'];
                    $attEnum = $row['day_statuses'][$dayNum] ?? null;
                    $dayCols[] = CsvCellSanitizer::sanitizeForExport($attEnum ? $attEnum->label() : '');
                }

                $baseCols = [
                    CsvCellSanitizer::sanitizeForExport($edition->name),
                    CsvCellSanitizer::sanitizeForExport($app->application_code),
                    CsvCellSanitizer::sanitizeForExport($row['vendor']?->name ?? ''),
                    CsvCellSanitizer::sanitizeForExport($app->member_type_enum->shortLabel()),
                    (int) $app->booth_fee_subtotal,
                    (int) $app->rental_fee_subtotal,
                    (int) $app->fee_adjustment,
                    (int) $app->total_fee,
                    (int) $row['collected_total'],
                    (int) $row['item_sales_amount'],
                    (int) $row['balance'],
                ];
                if ($includeSensitive) {
                    $baseCols[] = (int) $row['incident_count'];
                }

                $tailCols = [];
                if ($includeSensitive) {
                    $tagsText = $eval && is_array($eval->issue_tags) ? implode(', ', $eval->issue_tags) : '';
                    $tailCols = [
                        CsvCellSanitizer::sanitizeForExport($eval?->grade_enum->label() ?? '未確定'),
                        CsvCellSanitizer::sanitizeForExport($tagsText),
                        CsvCellSanitizer::sanitizeForExport($eval?->notes ?? ''),
                    ];
                }

                fputcsv($handle, array_merge($baseCols, $dayCols, $tailCols));
            }

            if ((int) ($unassigned['total_amount'] ?? 0) > 0) {
                $memo = collect($unassigned['items'] ?? [])
                    ->map(static fn (array $item): string => sprintf('%s %s×%d%s(¥%s)', $item['day_label'], $item['item_name'], $item['quantity'], $item['unit_label'], number_format($item['subtotal_amount'])))
                    ->implode(' / ');

                $unassignedBase = [
                    CsvCellSanitizer::sanitizeForExport($edition->name),
                    'UNASSIGNED',
                    '店舗未指定（日計まとめ）当日販売',
                    '—',
                    0,
                    0,
                    0,
                    0,
                    0,
                    (int) $unassigned['total_amount'],
                    0,
                ];
                if ($includeSensitive) {
                    $unassignedBase[] = 0;
                }

                $unassignedTail = $includeSensitive
                    ? ['—', '', CsvCellSanitizer::sanitizeForExport($memo)]
                    : [];

                fputcsv($handle, array_merge($unassignedBase, array_fill(0, count($dayHeaders), ''), $unassignedTail));
            }

            fclose($handle);
        }, 200, $headers);
    }
}
