<?php

namespace App\Services;

use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaAttendanceStatus;
use App\Enums\Goza\GozaEvaluationGrade;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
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
                'summary' => $this->emptySummary(),
                'day_stats' => [],
            ];
        }

        $timetables = $edition->timetables()->get();

        $applications = GozaApplication::query()
            ->where('festival_edition_id', $edition->id)
            ->where('status', GozaApplicationStatus::Approved->value)
            ->with([
                'vendor',
                'equipments.rentalItem',
                'equipments.dayHandovers',
                'dayCheckins',
                'incidents',
            ])
            ->orderBy('application_code')
            ->get();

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
                'extra_bag_sales_amount' => 0,
            ];
        }

        $rows = [];
        foreach ($applications as $app) {
            $contractBoothFee = (int) $app->booth_fee_subtotal;
            $contractRentalFee = (int) $app->rental_fee_subtotal;
            $contractAdjustment = (int) $app->fee_adjustment;
            $contractTotalFee = (int) $app->total_fee;

            $collectedTotal = (int) $app->dayCheckins->sum('collected_amount');
            $extraBagSales = (int) $app->dayCheckins->sum('extra_bag_sales_amount');
            $paymentCompleted = $app->dayCheckins->contains(fn ($c): bool => (bool) $c->payment_completed);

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
                $dayStatsMap[$tt->id]['extra_bag_sales_amount'] += (int) ($ci?->extra_bag_sales_amount ?? 0);
            }

            // 未返却・破損集計
            $unreturnedQty = 0;
            $handoverIssueNotes = [];
            foreach ($app->equipments as $eq) {
                foreach ($eq->dayHandovers as $handover) {
                    $diff = max(0, (int) $handover->delivered_qty - (int) $handover->returned_qty);
                    $unreturnedQty += $diff;
                    if ($handover->condition_notes) {
                        $handoverIssueNotes[] = ($eq->rentalItem?->name ?? '備品').': '.$handover->condition_notes;
                    }
                }
            }

            $incidentCount = $app->incidents->count();
            $balance = max(0, $contractTotalFee - $collectedTotal);

            $summary['contract_booth_fee_total'] += $contractBoothFee;
            $summary['contract_rental_fee_total'] += $contractRentalFee;
            $summary['contract_adjustment_total'] += $contractAdjustment;
            $summary['contract_total_fee'] += $contractTotalFee;
            $summary['collected_total'] += $collectedTotal;
            $summary['extra_bag_sales_total'] += $extraBagSales;
            $summary['total_cash_revenue'] += $collectedTotal + $extraBagSales;
            $summary['incident_total'] += $incidentCount;
            $summary['unreturned_total'] += $unreturnedQty;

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
            if ($unreturnedQty > 0 || $app->incidents->contains(fn ($inc): bool => $inc->severity === 'critical')) {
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
                'extra_bag_sales' => $extraBagSales,
                'balance' => $balance,
                'unreturned_qty' => $unreturnedQty,
                'handover_issue_notes' => $handoverIssueNotes,
                'incident_count' => $incidentCount,
                'incidents' => $app->incidents,
            ];
        }

        return [
            'edition' => $edition,
            'timetables' => $timetables,
            'rows' => $rows,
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
            'extra_bag_sales_total' => 0,
            'total_cash_revenue' => 0,
            'unpaid_attending_amount' => 0,
            'all_days_cancelled_count' => 0,
            'all_days_cancelled_amount' => 0,
            'incident_total' => 0,
            'unreturned_total' => 0,
        ];
    }
}
