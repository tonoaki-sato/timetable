<?php

namespace App\Services;

use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaAttendanceStatus;
use App\Enums\Goza\GozaEvaluationGrade;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayItemSale;
use App\Models\Timetable;
use App\Models\VendorEvaluation;
use App\Repositories\Contracts\VendorEvaluationRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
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
     *   timetables?: Collection<int, Timetable>,
     *   rows: array<int, array<string, mixed>>,
     *   unassigned_item_sales: array{
     *     total_amount: int,
     *     count: int,
     *     items: list<array{
     *       timetable_name: string,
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

        $timetables = $edition->timetables()->get();
        $timetableIds = $timetables->pluck('id')->all();
        $timetablesById = $timetables->keyBy('id');

        $applications = GozaApplication::query()
            ->where('festival_edition_id', $edition->id)
            ->where('status', GozaApplicationStatus::Approved->value)
            ->with([
                'vendor',
                'dayCheckins',
                'incidents',
            ])
            ->orderBy('application_code')
            ->get();

        $allItemSales = $timetableIds !== []
            ? GozaDayItemSale::query()
                ->whereIn('timetable_id', $timetableIds)
                ->with('rentalItem')
                ->orderBy('timetable_id')
                ->orderBy('id')
                ->get()
            : collect();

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
        foreach ($timetables as $tt) {
            $dayStatsMap[$tt->id] = [
                'timetable_id' => $tt->id,
                'name' => $tt->name,
                'target_date' => $tt->target_date?->format('m/d'),
                'checked_in_count' => 0,
                'absent_count' => 0,
                'collected_amount' => 0,
                'item_sales_amount' => 0,
            ];
        }

        foreach ($allItemSales as $sale) {
            /** @var GozaDayItemSale $sale */
            $subtotal = (int) $sale->subtotal_amount;
            if (isset($dayStatsMap[$sale->timetable_id])) {
                $dayStatsMap[$sale->timetable_id]['item_sales_amount'] += $subtotal;
            }
            $summary['item_sales_total'] += $subtotal;

            if ($sale->goza_application_id !== null) {
                $itemSalesByAppId[(int) $sale->goza_application_id] = ($itemSalesByAppId[(int) $sale->goza_application_id] ?? 0) + $subtotal;
            } else {
                $unassignedTotalAmount += $subtotal;
                $tt = $timetablesById->get($sale->timetable_id);
                $unassignedItems[] = [
                    'timetable_name' => (string) ($tt?->target_date?->format('m/d') ? $tt->target_date->format('m/d').' '.$tt->name : ($tt?->name ?? '')),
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

            $collectedTotal = (int) $app->dayCheckins->sum('collected_amount');
            $itemSalesAmount = (int) ($itemSalesByAppId[(int) $app->id] ?? 0);
            $paymentCompleted = $app->dayCheckins->contains(static fn ($c): bool => (bool) $c->payment_completed);

            $checkedInDays = 0;
            $absentDays = 0;
            $dayStatuses = [];

            foreach ($timetables as $tt) {
                $ci = $app->dayCheckins->firstWhere('timetable_id', $tt->id);
                $statusVal = $ci?->attendance_status ?? GozaAttendanceStatus::Expected->value;
                $enum = GozaAttendanceStatus::tryFrom($statusVal) ?? GozaAttendanceStatus::Expected;
                $dayStatuses[$tt->id] = $enum;

                if ($enum === GozaAttendanceStatus::CheckedIn) {
                    $checkedInDays++;
                    $dayStatsMap[$tt->id]['checked_in_count']++;
                } elseif ($enum->isAbsent()) {
                    $absentDays++;
                    $dayStatsMap[$tt->id]['absent_count']++;
                }

                $dayStatsMap[$tt->id]['collected_amount'] += (int) ($ci?->collected_amount ?? 0);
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
            if (! $paymentCompleted && $timetables->isNotEmpty() && $absentDays >= $timetables->count()) {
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
                'item_sales_amount' => $itemSalesAmount,
                'balance' => $balance,
                'incident_count' => $incidentCount,
                'incidents' => $app->incidents,
            ];
        }

        $summary['total_cash_revenue'] = $summary['collected_total'] + $summary['item_sales_total'];

        return [
            'edition' => $edition,
            'timetables' => $timetables,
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
