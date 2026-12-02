<?php

namespace App\Actions\Goza;

use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsOperationStatus;
use App\Enums\LogisticsOperationType;
use App\Enums\LogisticsOperatorType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\Lane;
use App\Models\Location;
use App\Models\LogisticsOperation;
use App\Services\GozaEquipmentAggregationService;
use App\Services\LogisticsOperationService;
use Illuminate\Support\Facades\DB;

class SyncGozaLogisticsPlanAction
{
    public const string AUTO_NOTE_PREFIX = '[ござ市自動連携]';

    /** @var array<int, string> */
    public const array SOURCE_KEYS = [
        'goza_pre_out',
        'goza_day1_morning',
        'goza_day1_evening',
        'goza_day2_morning',
        'goza_day2_evening',
    ];

    public function __construct(
        protected GozaEquipmentAggregationService $aggregationService,
        protected LogisticsOperationService $logisticsService,
    ) {}

    /**
     * 実行委員会用意のござ市貸出資機材および消火器算定本数を、開催回次のござ市関連5便へ自動反映する。
     * 手動作成便（source_key = null）を保護するため、source_key 付きの5便のみを安全に更新・生成する。
     *
     * @return array{synced_equipment_count: int, operation_count: int}
     */
    public function execute(FestivalEdition $edition): array
    {
        $aggregated = $this->aggregationService->aggregateForEdition($edition);
        $dates = $this->logisticsService->resolveEditionDates($edition);

        $stagingLocation = Location::query()->where('name', 'like', '%税務署%')->first();
        $defaultStorageLocation = Location::query()->where('name', 'like', '%番所地下%')->first()
            ?? Location::query()->where('name', 'like', '%番所%')->first();
        $gozaLane = Lane::query()->where('name', 'like', '%ござ市%')->first();

        $targets = [];
        foreach ($aggregated['committee_items'] as $item) {
            if ((int) $item['total_physical_qty'] <= 0) {
                continue;
            }
            /** @var Equipment $equipment */
            $equipment = $item['equipment'];
            $targets[] = [
                'equipment' => $equipment,
                'quantity' => (int) $item['total_physical_qty'],
                'unit' => $item['stock_unit'] ?? $equipment->unit,
                'quantity_note' => 'ござ市確定需要 '.$item['total_physical_qty'].$item['stock_unit'],
                'is_extinguisher' => false,
            ];
        }

        $maxExtinguisher = (int) ($aggregated['summary']['max_extinguisher_count'] ?? 0);
        if ($maxExtinguisher > 0) {
            $extinguisherEquip = Equipment::query()
                ->where('code', Equipment::CODE_SAFETY_EXTINGUISHER)
                ->first()
                ?? Equipment::query()
                    ->where('type', 'committee')
                    ->where(function ($q): void {
                        $q->where('name', 'like', '%消火器%')
                            ->orWhere('code', 'like', '%EXT%');
                    })
                    ->orderBy('id')
                    ->first()
                ?? Equipment::query()
                    ->where(function ($q): void {
                        $q->where('name', 'like', '%消火器%')
                            ->orWhere('code', 'like', '%EXT%');
                    })
                    ->orderBy('id')
                    ->first();

            if ($extinguisherEquip) {
                $targets[] = [
                    'equipment' => $extinguisherEquip,
                    'quantity' => $maxExtinguisher,
                    'unit' => $extinguisherEquip->unit ?? '本',
                    'quantity_note' => "消火器4ルール算定（設営確認10:00持参配布・17:00回収）{$maxExtinguisher}本",
                    'is_extinguisher' => true,
                ];
            }
        }

        return DB::transaction(function () use ($edition, $targets, $dates, $stagingLocation, $defaultStorageLocation, $gozaLane): array {
            if ($targets === []) {
                return ['synced_equipment_count' => 0, 'operation_count' => 0];
            }

            $storageName = $defaultStorageLocation?->name ?? '番所地下倉庫';
            $storageId = $defaultStorageLocation?->id;
            $stagingName = $stagingLocation?->name ?? '一次集積場所';
            $stagingId = $stagingLocation?->id;

            $phaseDefs = [
                [
                    'source_key' => 'goza_pre_out',
                    'day_phase' => LogisticsDayPhase::PreDay->value,
                    'operation_type' => LogisticsOperationType::StorageOut->value,
                    'title' => "ござ市資材 前日倉庫出し（{$storageName} → {$stagingName}）",
                    'target_date' => $dates['pre_day'],
                    'start_time' => '13:00',
                    'end_time' => '16:00',
                    'from_location_id' => $storageId,
                    'from_location' => $storageName,
                    'to_location_id' => $stagingId,
                    'to_location' => $stagingName,
                    'notes' => self::AUTO_NOTE_PREFIX.' ござ市準備搬出（在庫確認後、一次集積場所へ移動）',
                    'display_order' => 25,
                ],
                [
                    'source_key' => 'goza_day1_morning',
                    'day_phase' => LogisticsDayPhase::Day1Morning->value,
                    'operation_type' => LogisticsOperationType::Move->value,
                    'title' => 'ござ市資材・消火器 1日目朝 本陣展開',
                    'target_date' => $dates['day1'],
                    'start_time' => '07:30',
                    'end_time' => '08:45',
                    'from_location_id' => $stagingId,
                    'from_location' => $stagingName,
                    'to_location_id' => null,
                    'to_location' => 'ござ市本陣受渡場所',
                    'notes' => self::AUTO_NOTE_PREFIX.' 9:00受付開始前の受渡展開（消火器は10:00〜11:00巡回時に配布）',
                    'display_order' => 50,
                ],
                [
                    'source_key' => 'goza_day1_evening',
                    'day_phase' => LogisticsDayPhase::Day1Evening->value,
                    'operation_type' => LogisticsOperationType::NightStorage->value,
                    'title' => 'ござ市資材・消火器 1日目終了 夜間保管回収',
                    'target_date' => $dates['day1'],
                    'start_time' => '17:00',
                    'end_time' => '18:30',
                    'from_location_id' => null,
                    'from_location' => 'ござ市本陣受渡場所',
                    'to_location_id' => $stagingId,
                    'to_location' => $stagingName,
                    'notes' => self::AUTO_NOTE_PREFIX.' 1日目終了時の全量返却回収・夜間保管',
                    'display_order' => 90,
                ],
                [
                    'source_key' => 'goza_day2_morning',
                    'day_phase' => LogisticsDayPhase::Day2Morning->value,
                    'operation_type' => LogisticsOperationType::Move->value,
                    'title' => 'ござ市資材・消火器 2日目朝 本陣再展開',
                    'target_date' => $dates['day2'],
                    'start_time' => '07:30',
                    'end_time' => '08:45',
                    'from_location_id' => $stagingId,
                    'from_location' => $stagingName,
                    'to_location_id' => null,
                    'to_location' => 'ござ市本陣受渡場所',
                    'notes' => self::AUTO_NOTE_PREFIX.' 2日目朝の本陣再貸出準備（消火器は10:00〜11:00巡回配布）',
                    'display_order' => 100,
                ],
                [
                    'source_key' => 'goza_day2_evening',
                    'day_phase' => LogisticsDayPhase::Day2Evening->value,
                    'operation_type' => LogisticsOperationType::ReturnStorage->value,
                    'title' => "ござ市資材・消火器 2日目終了 最終回収格納（→ {$storageName}）",
                    'target_date' => $dates['day2'],
                    'start_time' => '17:00',
                    'end_time' => '18:30',
                    'from_location_id' => null,
                    'from_location' => 'ござ市本陣受渡場所',
                    'to_location_id' => $storageId,
                    'to_location' => $storageName,
                    'notes' => self::AUTO_NOTE_PREFIX.' 2日目終了時の最終回収および倉庫格納',
                    'display_order' => 120,
                ],
            ];

            $syncedOps = 0;

            foreach ($phaseDefs as $def) {
                $existing = LogisticsOperation::query()
                    ->forEdition($edition)
                    ->where('source_key', $def['source_key'])
                    ->first();

                $operation = LogisticsOperation::updateOrCreate(
                    [
                        'festival_edition_id' => $edition->id,
                        'source_key' => $def['source_key'],
                    ],
                    array_merge($def, [
                        'operator_type' => LogisticsOperatorType::Committee->value,
                        'lane_id' => $existing?->lane_id ?? $gozaLane?->id,
                        'witness_required' => $existing?->witness_required ?? false,
                        'witness_staff_id' => $existing?->witness_staff_id,
                        'status' => $existing?->status ?? LogisticsOperationStatus::Planned->value,
                    ])
                );

                // 手動追加された明細がない場合または自動同期対象機材を更新
                $targetEquipIds = array_map(static fn (array $t): int => $t['equipment']->id, $targets);
                $operation->items()
                    ->whereIn('equipment_id', $targetEquipIds)
                    ->delete();

                // 既存の最大display_orderを取得して追記
                $maxOrder = (int) ($operation->items()->max('display_order') ?? 0);
                foreach ($targets as $target) {
                    $maxOrder += 10;
                    /** @var Equipment $eq */
                    $eq = $target['equipment'];
                    $operation->items()->create([
                        'equipment_id' => $eq->id,
                        'item_name' => $eq->name,
                        'quantity' => $target['quantity'],
                        'unit' => $target['unit'],
                        'quantity_note' => $target['quantity_note'],
                        'is_checked' => false,
                        'checked_at' => null,
                        'display_order' => $maxOrder,
                    ]);
                }

                $syncedOps++;
            }

            return [
                'synced_equipment_count' => count($targets),
                'operation_count' => $syncedOps,
            ];
        });
    }
}
