<?php

namespace App\Services;

use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaAttendanceStatus;
use App\Enums\Goza\GozaEvaluationGrade;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaDayItemSale;
use App\Models\Timetable;
use App\Models\VendorEvaluation;
use App\Repositories\Contracts\VendorEvaluationRepositoryInterface;
use Illuminate\Support\Facades\DB;

class GozaSettlementService
{
    public function __construct(
        protected VendorEvaluationRepositoryInterface $evaluationRepository,
    ) {}

    /**
     * 指定開催回次の事後収支サマリー・日別出欠・年度評価一括確定用データを集計
     *
     * @return array{
     *   edition: ?FestivalEdition,
     *   rows: array<int, array<string, mixed>>,
     *   unassigned_item_sales: array{
     *     total_amount: int,
     *     count: int,
     *     items: list<array{
     *       day_label: string,
     *       item_name: string,
     *       unit_label: string,
     *       quantity: int,
     *       unit_price: int,
     *       subtotal_amount: int,
     *       notes: string
     *     }>
     *   },
     *   summary: array<string, int>,
     *   day_stats: array<int, array<string, mixed>>
     * }
     */
    public function getSettlementData(?FestivalEdition $edition): array
    {
        if (! $edition) {
            return [
                'edition' => null,
                'rows' => [],
                'unassigned_item_sales' => ['total_amount' => 0, 'count' => 0, 'items' => []],
                'summary' => $this->emptySummary(),
                'day_stats' => [],
            ];
        }

        $timetables = $edition->timetables()->get()->values();

        $applications = GozaApplication::query()
            ->where('festival_edition_id', $edition->id)
            ->where('status', GozaApplicationStatus::Approved->value)
            ->with([
                'vendor',
                'dayCheckin',
                'incidents',
            ])
            ->orderBy('application_code')
            ->get();

        $allItemSales = GozaDayItemSale::query()
            ->where('festival_edition_id', $edition->id)
            ->with('rentalItem')
            ->orderBy('sale_day')
            ->orderBy('id')
            ->get();

        $itemSalesByAppId = [];
        $unassignedTotalAmount = 0;
        $unassignedItems = [];

        $evaluationsByVendorId = VendorEvaluation::query()
            ->where('festival_edition_id', $edition->id)
            ->get()
            ->keyBy('vendor_id');

        $summary = $this->emptySummary();
        $summary['approved_count'] = $applications->count();

        $dayStatsMap = [];
        foreach ([1, 2] as $dayNumber) {
            /** @var Timetable|null $tt */
            $tt = $timetables->get($dayNumber - 1);
            $dayStatsMap[$dayNumber] = [
                'day_number' => $dayNumber,
                'name' => $tt?->name ?? "{$dayNumber}日目",
                'target_date' => $tt?->target_date?->format('m/d'),
                'day_label' => $tt?->target_date ? "{$dayNumber}日目（{$tt->target_date->format('m/d')}）" : "{$dayNumber}日目",
                'checked_in_count' => 0,
                'absent_count' => 0,
                'collected_amount' => 0,
                'item_sales_amount' => 0,
            ];
        }

        foreach ($allItemSales as $sale) {
            /** @var GozaDayItemSale $sale */
            $subtotal = (int) $sale->subtotal_amount;
            $saleDay = (int) ($sale->sale_day === 2 ? 2 : 1);
            $dayStatsMap[$saleDay]['item_sales_amount'] += $subtotal;
            $summary['item_sales_total'] += $subtotal;

            if ($sale->goza_application_id !== null) {
                $itemSalesByAppId[(int) $sale->goza_application_id] = ($itemSalesByAppId[(int) $sale->goza_application_id] ?? 0) + $subtotal;
            } else {
                $unassignedTotalAmount += $subtotal;
                $unassignedItems[] = [
                    'day_label' => $dayStatsMap[$saleDay]['day_label'],
                    'item_name' => (string) ($sale->rentalItem?->name ?? '当日販売品'),
                    'unit_label' => (string) ($sale->rentalItem?->unit_label ?? '点'),
                    'quantity' => (int) $sale->quantity,
                    'unit_price' => (int) $sale->unit_price,
                    'subtotal_amount' => $subtotal,
                    'notes' => (string) ($sale->notes ?? ''),
                ];
            }
        }

        $rows = [];
        foreach ($applications as $app) {
            $contractBoothFee = (int) $app->booth_fee_subtotal;
            $contractRentalFee = (int) $app->rental_fee_subtotal;
            $contractAdjustment = (int) $app->fee_adjustment;
            $contractTotalFee = (int) $app->total_fee;

            /** @var GozaDayCheckin|null $ci */
            $ci = $app->dayCheckin;
            $collectedTotal = (int) ($ci?->collected_amount ?? 0);
            $collectedDay = $ci?->collected_day !== null ? (int) $ci->collected_day : null;
            $itemSalesAmount = (int) ($itemSalesByAppId[(int) $app->id] ?? 0);
            $paymentCompleted = (bool) ($ci?->payment_completed ?? false);

            if ($paymentCompleted && $collectedDay === 1) {
                $dayStatsMap[1]['collected_amount'] += $collectedTotal;
            } elseif ($paymentCompleted && $collectedDay === 2) {
                $dayStatsMap[2]['collected_amount'] += $collectedTotal;
            }

            $checkedInDays = 0;
            $absentDays = 0;
            $dayStatuses = [
                1 => $ci?->day1_attendance_status_enum ?? GozaAttendanceStatus::Expected,
                2 => $ci?->day2_attendance_status_enum ?? GozaAttendanceStatus::Expected,
            ];

            foreach ([1, 2] as $dayNumber) {
                $enum = $dayStatuses[$dayNumber];
                if ($enum === GozaAttendanceStatus::CheckedIn) {
                    $checkedInDays++;
                    $dayStatsMap[$dayNumber]['checked_in_count']++;
                } elseif ($enum->isAbsent()) {
                    $absentDays++;
                    $dayStatsMap[$dayNumber]['absent_count']++;
                }
            }

            $incidentCount = $app->incidents->count();
            $balance = max(0, $contractTotalFee - $collectedTotal);

            $summary['contract_booth_fee_total'] += $contractBoothFee;
            $summary['contract_rental_fee_total'] += $contractRentalFee;
            $summary['contract_adjustment_total'] += $contractAdjustment;
            $summary['contract_total_fee'] += $contractTotalFee;
            $summary['collected_total'] += $collectedTotal;
            $summary['incident_total'] += $incidentCount;

            if (! $paymentCompleted && $checkedInDays > 0) {
                $summary['unpaid_attending_amount'] += $balance;
            }
            if (! $paymentCompleted && $absentDays >= 2) {
                $summary['all_days_cancelled_count']++;
                $summary['all_days_cancelled_amount'] += $contractTotalFee;
            }

            /** @var VendorEvaluation|null $evaluation */
            $evaluation = $app->vendor_id ? $evaluationsByVendorId->get($app->vendor_id) : null;

            $suggestedGrade = GozaEvaluationGrade::Good->value;
            if ($app->incidents->contains(static fn ($inc): bool => $inc->severity === 'critical')) {
                $suggestedGrade = GozaEvaluationGrade::Caution->value;
            } elseif ($incidentCount > 0 || $absentDays > 0) {
                $suggestedGrade = GozaEvaluationGrade::Normal->value;
            }

            $rows[] = [
                'application' => $app,
                'vendor' => $app->vendor,
                'evaluation' => $evaluation,
                'suggested_grade' => $suggestedGrade,
                'day_statuses' => $dayStatuses,
                'payment_completed' => $paymentCompleted,
                'collected_total' => $collectedTotal,
                'collected_day' => $collectedDay,
                'item_sales_amount' => $itemSalesAmount,
                'balance' => $balance,
                'incident_count' => $incidentCount,
                'incidents' => $app->incidents,
            ];
        }

        $summary['total_cash_revenue'] = $summary['collected_total'] + $summary['item_sales_total'];

        return [
            'edition' => $edition,
            'rows' => $rows,
            'unassigned_item_sales' => [
                'total_amount' => $unassignedTotalAmount,
                'count' => count($unassignedItems),
                'items' => $unassignedItems,
            ],
            'summary' => $summary,
            'day_stats' => array_values($dayStatsMap),
        ];
    }

    /**
     * 事後振り返り評価を vendor_evaluations へ一括確定保存
     *
     * @param  array<int, array{vendor_id: int, grade: string, issue_tags?: ?string, notes?: ?string}>  $evaluations
     */
    public function bulkSaveEvaluations(FestivalEdition $edition, array $evaluations): int
    {
        return DB::transaction(function () use ($edition, $evaluations): int {
            $savedCount = 0;

            foreach ($evaluations as $row) {
                $vendorId = (int) ($row['vendor_id'] ?? 0);
                if ($vendorId <= 0) {
                    continue;
                }

                $rawTags = (string) ($row['issue_tags'] ?? '');
                $tags = array_values(array_filter(array_map('trim', explode(',', $rawTags))));

                $this->evaluationRepository->upsertForEdition(
                    $vendorId,
                    $edition->id,
                    [
                        'grade' => (string) $row['grade'],
                        'issue_tags' => $tags,
                        'notes' => isset($row['notes']) && trim((string) $row['notes']) !== '' ? trim((string) $row['notes']) : null,
                    ]
                );
                $savedCount++;
            }

            return $savedCount;
        });
    }

    /**
     * @return array<string, int>
     */
    protected function emptySummary(): array
    {
        return [
            'approved_count' => 0,
            'contract_booth_fee_total' => 0,
            'contract_rental_fee_total' => 0,
            'contract_adjustment_total' => 0,
            'contract_total_fee' => 0,
            'collected_total' => 0,
            'item_sales_total' => 0,
            'total_cash_revenue' => 0,
            'unpaid_attending_amount' => 0,
            'all_days_cancelled_count' => 0,
            'all_days_cancelled_amount' => 0,
            'incident_total' => 0,
        ];
    }
}
