<?php

namespace App\Services;

use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsOperationStatus;
use App\Enums\LogisticsOperatorType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\GozaRentalItem;
use App\Models\LogisticsOperation;
use App\Models\LogisticsOperationItem;
use App\Repositories\Contracts\EquipmentRepositoryInterface;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Repositories\Contracts\LaneRepositoryInterface;
use App\Repositories\Contracts\LocationRepositoryInterface;
use App\Repositories\Contracts\LogisticsOperationRepositoryInterface;
use App\Repositories\Contracts\StaffRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LogisticsOperationService
{
    public function __construct(
        protected LogisticsOperationRepositoryInterface $operationRepository,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected EquipmentRepositoryInterface $equipmentRepository,
        protected LocationRepositoryInterface $locationRepository,
        protected LaneRepositoryInterface $laneRepository,
        protected StaffRepositoryInterface $staffRepository,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * リクエストまたはワークスペースコンテキストから対象開催回次を解決
     */
    public function resolveEdition(?int $editionId = null, ?Request $request = null): ?FestivalEdition
    {
        if ($editionId !== null && $editionId > 0) {
            $found = $this->editionRepository->findById($editionId);
            if ($found !== null) {
                return $found->load('timetables');
            }
        }

        $contextEdition = $this->workspaceContextService->getSelectedEdition($request);
        if ($contextEdition !== null) {
            return $contextEdition->loadMissing('timetables');
        }

        return FestivalEdition::with('timetables')->orderedDesc()->first();
    }

    /**
     * 開催回次の代表日程（事前準備・前日・1日目・2日目・翌日）を解決
     *
     * @return array{other: string, pre_day: string, day1: string, day2: string, post_day: string}
     */
    public function resolveEditionDates(FestivalEdition $edition): array
    {
        $edition->loadMissing('timetables');
        $timetables = $edition->timetables->sortBy('target_date')->values();

        $day1Carbon = $timetables->get(0)?->target_date
            ? Carbon::parse($timetables->get(0)->target_date)
            : Carbon::create($edition->year, 10, 10);

        $day2Carbon = $timetables->get(1)?->target_date
            ? Carbon::parse($timetables->get(1)->target_date)
            : $day1Carbon->copy()->addDay();

        return [
            'other' => $day1Carbon->copy()->subDays(2)->format('Y-m-d'),
            'pre_day' => $day1Carbon->copy()->subDay()->format('Y-m-d'),
            'day1' => $day1Carbon->format('Y-m-d'),
            'day2' => $day2Carbon->format('Y-m-d'),
            'post_day' => $day2Carbon->copy()->addDay()->format('Y-m-d'),
        ];
    }

    /**
     * 搬入出ボード画面用の全データを構築
     *
     * @param  array{phase?: ?string, lane_id?: ?int, operator_type?: ?string, witness_only?: bool, q?: ?string}  $filters
     * @return array<string, mixed>
     */
    public function getBoardViewData(FestivalEdition $edition, array $filters = []): array
    {
        $operations = $this->operationRepository->getForEdition($edition);
        $equipments = $this->equipmentRepository->getAllOrdered();
        $locations = $this->locationRepository->getActiveOrdered();
        $lanes = $this->laneRepository->getActiveOrdered();
        $staffs = $this->staffRepository->getActiveStaffList();

        $phaseGroups = $this->groupOperationsByPhase($operations, $edition);
        $stats = $this->countStatsForOperations($operations);

        $sourceEditions = FestivalEdition::query()
            ->where('id', '!=', $edition->id)
            ->whereHas('logisticsOperations')
            ->orderedDesc()
            ->get();

        $quickGroups = $this->buildEquipmentQuickGroups($equipments);

        return [
            'edition' => $edition,
            'operations' => $operations,
            'phaseGroups' => $phaseGroups,
            'stats' => $stats,
            'equipments' => $equipments,
            'quickGroups' => $quickGroups,
            'locations' => $locations,
            'lanes' => $lanes,
            'staffs' => $staffs,
            'sourceEditions' => $sourceEditions,
            'editionDates' => $this->resolveEditionDates($edition),
            'filters' => [
                'phase' => $filters['phase'] ?? 'all',
                'lane_id' => $filters['lane_id'] ?? null,
                'operator_type' => $filters['operator_type'] ?? 'all',
                'witness_only' => (bool) ($filters['witness_only'] ?? false),
                'q' => (string) ($filters['q'] ?? ''),
            ],
        ];
    }

    /**
     * PDF出力用の絞り込み済み作業一覧を取得
     *
     * @param  array{phase?: ?string, lane_id?: ?int, operator_type?: ?string, witness_only?: bool}  $filters
     * @return Collection<int, LogisticsOperation>
     */
    public function getFilteredOperationsForPrint(FestivalEdition $edition, array $filters = []): Collection
    {
        $operations = $this->operationRepository->getForEdition($edition);

        $phase = $filters['phase'] ?? null;
        $laneId = isset($filters['lane_id']) && $filters['lane_id'] !== '' ? (int) $filters['lane_id'] : null;
        $operatorType = $filters['operator_type'] ?? null;
        $witnessOnly = (bool) ($filters['witness_only'] ?? false);

        return $operations->filter(function (LogisticsOperation $op) use ($phase, $laneId, $operatorType, $witnessOnly): bool {
            if ($phase !== null && $phase !== '' && $phase !== 'all' && $op->day_phase !== $phase) {
                return false;
            }
            if ($laneId !== null && $laneId > 0 && (int) $op->lane_id !== $laneId) {
                return false;
            }
            if ($operatorType !== null && $operatorType !== '' && $operatorType !== 'all' && $op->operator_type !== $operatorType) {
                return false;
            }
            if ($witnessOnly && ! $op->witness_required) {
                return false;
            }

            return true;
        })->values();
    }

    /**
     * 拠点・機材 逆引きビュー用の集約データを構築
     *
     * @return array<string, mixed>
     */
    public function getLookupViewData(FestivalEdition $edition): array
    {
        $operations = $this->operationRepository->getForEdition($edition);
        $locations = $this->locationRepository->getActiveOrdered();
        $equipments = $this->equipmentRepository->getAllOrdered();

        $locationEntries = [];
        foreach ($locations as $location) {
            $movements = [];
            foreach ($operations as $operation) {
                if ((int) $operation->to_location_id === (int) $location->id) {
                    $movements[] = [
                        'direction' => 'in',
                        'direction_label' => '搬入',
                        'direction_icon' => '📥',
                        'operation' => $operation,
                        'counterpart' => $operation->presenter()->resolvedFromLocation(),
                    ];
                }
                if ((int) $operation->from_location_id === (int) $location->id) {
                    $movements[] = [
                        'direction' => 'out',
                        'direction_label' => '搬出',
                        'direction_icon' => '📤',
                        'operation' => $operation,
                        'counterpart' => $operation->presenter()->resolvedToLocation(),
                    ];
                }
            }

            $locationEntries[] = [
                'location' => $location,
                'movements' => collect($movements),
                'in_count' => collect($movements)->where('direction', 'in')->count(),
                'out_count' => collect($movements)->where('direction', 'out')->count(),
            ];
        }

        $equipmentEntries = [];
        foreach ($equipments as $equipment) {
            $opRows = [];
            foreach ($operations as $operation) {
                $matchedItems = $operation->items->where('equipment_id', $equipment->id)->values();
                if ($matchedItems->isNotEmpty()) {
                    $opRows[] = [
                        'operation' => $operation,
                        'items' => $matchedItems,
                    ];
                }
            }

            $equipmentEntries[] = [
                'equipment' => $equipment,
                'rows' => collect($opRows),
            ];
        }

        $freeTextRows = [];
        foreach ($operations as $operation) {
            $unlinked = $operation->items->whereNull('equipment_id')->values();
            if ($unlinked->isNotEmpty()) {
                $freeTextRows[] = [
                    'operation' => $operation,
                    'items' => $unlinked,
                ];
            }
        }

        return [
            'edition' => $edition,
            'operationsCount' => $operations->count(),
            'locationEntries' => collect($locationEntries),
            'equipmentEntries' => collect($equipmentEntries),
            'freeTextRows' => collect($freeTextRows),
        ];
    }

    /**
     * 搬入出作業（便）と対象機材明細を新規登録
     *
     * @param  array<string, mixed>  $validated
     */
    public function createOperation(FestivalEdition $edition, array $validated, ?int $userId = null): LogisticsOperation
    {
        return DB::transaction(function () use ($edition, $validated, $userId): LogisticsOperation {
            $itemsData = $validated['items'] ?? [];
            unset($validated['items'], $validated['festival_edition_id']);

            $validated['festival_edition_id'] = $edition->id;
            $validated['created_by'] = $userId;
            $validated['status'] ??= LogisticsOperationStatus::Planned->value;
            $validated['operator_type'] ??= LogisticsOperatorType::Committee->value;

            $operation = $this->operationRepository->create($validated);
            $this->syncOperationItems($operation, is_array($itemsData) ? $itemsData : []);

            return $operation->load([
                'items.equipment',
                'fromLocationModel',
                'toLocationModel',
                'lane',
                'witnessStaff',
            ]);
        });
    }

    /**
     * 搬入出作業（便）と対象機材明細を更新
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateOperation(LogisticsOperation $operation, array $validated): LogisticsOperation
    {
        return DB::transaction(function () use ($operation, $validated): LogisticsOperation {
            $hasItems = array_key_exists('items', $validated);
            $itemsData = $validated['items'] ?? [];
            unset($validated['items'], $validated['festival_edition_id']);

            $this->operationRepository->update($operation, $validated);

            if ($hasItems) {
                $this->syncOperationItems($operation, is_array($itemsData) ? $itemsData : []);
            }

            return $operation->fresh([
                'items.equipment',
                'fromLocationModel',
                'toLocationModel',
                'lane',
                'witnessStaff',
            ]) ?? $operation;
        });
    }

    /**
     * 搬入出作業の進捗ステータスのみを即時更新
     */
    public function updateStatus(LogisticsOperation $operation, string $status): LogisticsOperation
    {
        $this->operationRepository->update($operation, ['status' => $status]);

        return $operation->fresh([
            'items.equipment',
            'fromLocationModel',
            'toLocationModel',
            'lane',
            'witnessStaff',
        ]) ?? $operation;
    }

    /**
     * 対象機材明細の検品チェック状態を切り替え
     */
    public function toggleItemCheck(LogisticsOperationItem $item, ?bool $checked = null): LogisticsOperationItem
    {
        $nextState = $checked ?? ! (bool) $item->is_checked;
        $item->update([
            'is_checked' => $nextState,
            'checked_at' => $nextState ? now() : null,
        ]);

        return $item->fresh(['equipment', 'operation.items']) ?? $item;
    }

    /**
     * 指定作業（便）の全明細を一括でチェック済／未チェックに更新
     */
    public function checkAllItems(LogisticsOperation $operation, bool $checked = true): LogisticsOperation
    {
        $operation->items()->update([
            'is_checked' => $checked,
            'checked_at' => $checked ? now() : null,
        ]);

        return $operation->fresh([
            'items.equipment',
            'fromLocationModel',
            'toLocationModel',
            'lane',
            'witnessStaff',
        ]) ?? $operation;
    }

    /**
     * 搬入出作業を削除
     */
    public function deleteOperation(LogisticsOperation $operation): bool
    {
        return $this->operationRepository->delete($operation);
    }

    /**
     * 指定開催回次の KPI サマリー数値を算出
     *
     * @return array{
     *     total: int,
     *     active_total: int,
     *     planned: int,
     *     in_progress: int,
     *     completed: int,
     *     cancelled: int,
     *     progress_percent: int,
     *     items_total: int,
     *     items_checked: int,
     *     witness_total: int,
     *     witness_pending: int,
     *     time_unspecified: int
     * }
     */
    public function countStatsForEdition(FestivalEdition $edition): array
    {
        $operations = $this->operationRepository->getForEdition($edition);

        return $this->countStatsForOperations($operations);
    }

    /**
     * 便コレクションから KPI サマリー数値を算出
     *
     * @param  Collection<int, LogisticsOperation>  $operations
     * @return array{
     *     total: int,
     *     active_total: int,
     *     planned: int,
     *     in_progress: int,
     *     completed: int,
     *     cancelled: int,
     *     progress_percent: int,
     *     items_total: int,
     *     items_checked: int,
     *     witness_total: int,
     *     witness_pending: int,
     *     time_unspecified: int
     * }
     */
    public function countStatsForOperations(Collection $operations): array
    {
        $activeOps = $operations->filter(fn (LogisticsOperation $op): bool => ! $op->isCancelled());
        $activeTotal = $activeOps->count();
        $completed = $activeOps->filter(fn (LogisticsOperation $op): bool => $op->isCompleted())->count();

        $allItems = $activeOps->flatMap(fn (LogisticsOperation $op): Collection => $op->items);
        $itemsTotal = $allItems->count();
        $itemsChecked = $allItems->where('is_checked', true)->count();

        $witnessOps = $activeOps->where('witness_required', true);
        $witnessPending = $witnessOps->filter(fn (LogisticsOperation $op): bool => ! $op->isCompleted())->count();

        $timeUnspecified = $activeOps->filter(fn (LogisticsOperation $op): bool => $op->needsTimeWarning())->count();

        return [
            'total' => $operations->count(),
            'active_total' => $activeTotal,
            'planned' => $operations->where('status', LogisticsOperationStatus::Planned->value)->count(),
            'in_progress' => $operations->where('status', LogisticsOperationStatus::InProgress->value)->count(),
            'completed' => $completed,
            'cancelled' => $operations->where('status', LogisticsOperationStatus::Cancelled->value)->count(),
            'progress_percent' => $activeTotal > 0 ? (int) round(($completed / $activeTotal) * 100) : 0,
            'items_total' => $itemsTotal,
            'items_checked' => $itemsChecked,
            'witness_total' => $witnessOps->count(),
            'witness_pending' => $witnessPending,
            'time_unspecified' => $timeUnspecified,
        ];
    }

    /**
     * 便に紐づく対象機材・荷物明細を同期（既存ID一致分は検品チェック状態を保持）
     *
     * @param  array<int, array<string, mixed>>  $itemsData
     */
    protected function syncOperationItems(LogisticsOperation $operation, array $itemsData): void
    {
        $existingItems = $operation->items()->get()->keyBy('id');
        $equipmentIds = collect($itemsData)
            ->pluck('equipment_id')
            ->filter(fn (mixed $id): bool => is_numeric($id) && (int) $id > 0)
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $equipmentsMap = $equipmentIds !== []
            ? Equipment::query()->whereIn('id', $equipmentIds)->get()->keyBy('id')
            : collect();

        $operation->items()->delete();

        $order = 10;
        foreach ($itemsData as $row) {
            if (! is_array($row)) {
                continue;
            }

            $equipmentId = isset($row['equipment_id']) && is_numeric($row['equipment_id']) && (int) $row['equipment_id'] > 0
                ? (int) $row['equipment_id']
                : null;
            /** @var Equipment|null $equipment */
            $equipment = $equipmentId !== null ? $equipmentsMap->get($equipmentId) : null;

            $itemName = trim((string) ($row['item_name'] ?? ''));
            if ($itemName === '' && $equipment !== null) {
                $itemName = $equipment->name;
            }
            if ($itemName === '') {
                continue;
            }

            $existingId = isset($row['id']) && is_numeric($row['id']) ? (int) $row['id'] : null;
            /** @var LogisticsOperationItem|null $prev */
            $prev = $existingId !== null ? $existingItems->get($existingId) : null;

            $isChecked = array_key_exists('is_checked', $row)
                ? (bool) $row['is_checked']
                : (bool) ($prev?->is_checked ?? false);

            $checkedAt = $isChecked
                ? ($prev?->checked_at ?? now())
                : null;

            $quantity = isset($row['quantity']) && $row['quantity'] !== '' && is_numeric($row['quantity'])
                ? max(1, (int) $row['quantity'])
                : null;

            $unit = trim((string) ($row['unit'] ?? ($equipment?->unit ?? '')));
            $note = trim((string) ($row['quantity_note'] ?? ''));

            $operation->items()->create([
                'equipment_id' => $equipment?->id,
                'item_name' => $itemName,
                'quantity' => $quantity,
                'unit' => $unit !== '' ? $unit : null,
                'quantity_note' => $note !== '' ? $note : null,
                'is_checked' => $isChecked,
                'checked_at' => $checkedAt,
                'display_order' => $order,
            ]);

            $order += 10;
        }
    }

    /**
     * フェーズごとのグループと件数サマリーを構築
     *
     * @param  Collection<int, LogisticsOperation>  $operations
     * @return array<int, array<string, mixed>>
     */
    protected function groupOperationsByPhase(Collection $operations, FestivalEdition $edition): array
    {
        $dates = $this->resolveEditionDates($edition);
        $weekdayNames = ['日', '月', '火', '水', '木', '金', '土'];

        $groups = [];
        foreach (LogisticsDayPhase::cases() as $phase) {
            $phaseOps = $operations->where('day_phase', $phase->value)->values();
            $defaultDate = match ($phase) {
                LogisticsDayPhase::Other => $dates['other'],
                LogisticsDayPhase::PreDay => $dates['pre_day'],
                LogisticsDayPhase::Day1Morning, LogisticsDayPhase::Day1Evening => $dates['day1'],
                LogisticsDayPhase::Day2Morning, LogisticsDayPhase::Day2Evening => $dates['day2'],
                LogisticsDayPhase::PostDay => $dates['post_day'],
            };

            $firstDatedOp = $phaseOps->first(fn (LogisticsOperation $op): bool => $op->target_date !== null);
            $displayDateStr = $firstDatedOp?->target_date?->format('Y-m-d') ?? $defaultDate;
            $carbon = Carbon::parse($displayDateStr);
            $dateLabel = $carbon->format('Y年m月d日').' ('.$weekdayNames[$carbon->dayOfWeek].')';

            $activePhaseOps = $phaseOps->filter(fn (LogisticsOperation $op): bool => ! $op->isCancelled());

            $groups[] = [
                'phase' => $phase,
                'key' => $phase->value,
                'label' => $phase->label(),
                'short_label' => $phase->shortLabel(),
                'date_label' => $dateLabel,
                'operations' => $phaseOps,
                'count' => $phaseOps->count(),
                'active_count' => $activePhaseOps->count(),
                'completed_count' => $activePhaseOps->filter(fn (LogisticsOperation $op): bool => $op->isCompleted())->count(),
            ];
        }

        return $groups;
    }

    /**
     * モーダルのクイック追加用資材グループID一覧を構築
     *
     * @param  Collection<int, Equipment>  $equipments
     * @return array{warehouse: array<int, int>, goza: array<int, int>, rental: array<int, int>}
     */
    protected function buildEquipmentQuickGroups(Collection $equipments): array
    {
        $gozaEquipmentIds = GozaRentalItem::active()
            ->pluck('equipment_id')
            ->filter()
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->all();

        return [
            'warehouse' => $equipments
                ->filter(fn (Equipment $eq): bool => $eq->type === 'committee' && $eq->storage_location_id !== null)
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->values()
                ->all(),
            'goza' => $equipments
                ->filter(fn (Equipment $eq): bool => in_array($eq->id, $gozaEquipmentIds, true) || str_starts_with((string) $eq->code, 'goza_'))
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->values()
                ->all(),
            'rental' => $equipments
                ->filter(fn (Equipment $eq): bool => $eq->type === 'rental')
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->values()
                ->all(),
        ];
    }
}
