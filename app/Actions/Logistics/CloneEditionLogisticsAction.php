<?php

namespace App\Actions\Logistics;

use App\Enums\LogisticsOperationStatus;
use App\Models\FestivalEdition;
use App\Models\LogisticsOperation;
use App\Services\LogisticsOperationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CloneEditionLogisticsAction
{
    public function __construct(
        protected LogisticsOperationService $logisticsService,
    ) {}

    /**
     * 過去の開催回次から搬入出作業（便）および対象機材明細を日付自動シフト付きで複製する。
     *
     * @return array{operation_count: int, item_count: int}
     */
    public function execute(
        FestivalEdition $sourceEdition,
        FestivalEdition $targetEdition,
        bool $overrideExisting = true,
        ?int $createdBy = null,
    ): array {
        $sourceDates = $this->logisticsService->resolveEditionDates($sourceEdition);
        $targetDates = $this->logisticsService->resolveEditionDates($targetEdition);

        $dayOffset = (int) Carbon::parse($sourceDates['day1'])
            ->startOfDay()
            ->diffInDays(Carbon::parse($targetDates['day1'])->startOfDay(), false);

        $sourceOperations = LogisticsOperation::query()
            ->forEdition($sourceEdition)
            ->with('items')
            ->ordered()
            ->get();

        return DB::transaction(function () use ($sourceOperations, $targetEdition, $overrideExisting, $dayOffset, $createdBy): array {
            if ($overrideExisting) {
                LogisticsOperation::query()->forEdition($targetEdition)->delete();
            }

            $existingSourceKeys = $overrideExisting
                ? []
                : LogisticsOperation::query()
                    ->forEdition($targetEdition)
                    ->whereNotNull('source_key')
                    ->pluck('source_key')
                    ->all();

            $createdOps = 0;
            $createdItems = 0;

            foreach ($sourceOperations as $sourceOp) {
                $sourceKey = $sourceOp->source_key;
                if ($sourceKey !== null && in_array($sourceKey, $existingSourceKeys, true)) {
                    $sourceKey = null;
                }

                $newOperation = LogisticsOperation::create([
                    'festival_edition_id' => $targetEdition->id,
                    'day_phase' => $sourceOp->day_phase,
                    'operation_type' => $sourceOp->operation_type,
                    'title' => $sourceOp->title,
                    'target_date' => $sourceOp->target_date?->copy()->addDays($dayOffset)->format('Y-m-d'),
                    'start_time' => $sourceOp->start_time,
                    'end_time' => $sourceOp->end_time,
                    'from_location_id' => $sourceOp->from_location_id,
                    'from_location' => $sourceOp->from_location,
                    'to_location_id' => $sourceOp->to_location_id,
                    'to_location' => $sourceOp->to_location,
                    'operator_type' => $sourceOp->operator_type,
                    'section_id' => $sourceOp->section_id,
                    'witness_required' => (bool) $sourceOp->witness_required,
                    'witness_staff_id' => $sourceOp->witness_staff_id,
                    'status' => LogisticsOperationStatus::Planned->value,
                    'source_key' => $sourceKey,
                    'notes' => $sourceOp->notes,
                    'display_order' => $sourceOp->display_order,
                    'created_by' => $createdBy,
                ]);
                $createdOps++;

                if ($sourceKey !== null) {
                    $existingSourceKeys[] = $sourceKey;
                }

                foreach ($sourceOp->items as $sourceItem) {
                    $newOperation->items()->create([
                        'equipment_id' => $sourceItem->equipment_id,
                        'item_name' => $sourceItem->item_name,
                        'quantity' => $sourceItem->quantity,
                        'unit' => $sourceItem->unit,
                        'quantity_note' => $sourceItem->quantity_note,
                        'is_checked' => false,
                        'checked_at' => null,
                        'display_order' => $sourceItem->display_order,
                    ]);
                    $createdItems++;
                }
            }

            return [
                'operation_count' => $createdOps,
                'item_count' => $createdItems,
            ];
        });
    }
}
