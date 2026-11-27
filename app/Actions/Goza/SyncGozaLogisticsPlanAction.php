<?php

namespace App\Actions\Goza;

use App\Enums\EquipmentActionType;
use App\Enums\EquipmentDayPhase;
use App\Enums\EquipmentOperatorType;
use App\Enums\EquipmentPlanStatus;
use App\Models\Equipment;
use App\Models\EquipmentLogisticsPlan;
use App\Models\FestivalEdition;
use App\Models\Location;
use App\Models\Timetable;
use App\Services\GozaEquipmentAggregationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SyncGozaLogisticsPlanAction
{
    public const string AUTO_NOTE_PREFIX = '[ござ市自動連携]';

    public function __construct(
        protected GozaEquipmentAggregationService $aggregationService,
    ) {}

    /**
     * 実行委員会用意のござ市貸出資機材および消火器算定本数を、指定運行日の搬出入計画へ自動反映する。
     * 手動作成ステップを保護するため、AUTO_NOTE_PREFIX 付きの行のみを再生成置換する。
     *
     * @return array{synced_equipment_count: int, plan_count: int}
     */
    public function execute(FestivalEdition $edition, Timetable $timetable): array
    {
        $aggregated = $this->aggregationService->aggregateForEdition($edition);
        $edition->loadMissing('timetables');

        $dates = $this->resolveDates($edition, $timetable);
        $stagingLocation = Location::query()->where('name', 'like', '%税務署%')->first();
        $defaultStorageLocation = Location::query()->where('name', 'like', '%番所%')->first();

        $targets = [];
        foreach ($aggregated['committee_items'] as $item) {
            if ((int) $item['total_physical_qty'] <= 0) {
                continue;
            }
            $targets[] = [
                'equipment' => $item['equipment'],
                'quantity' => (int) $item['total_physical_qty'],
                'quantity_note' => 'ござ市確定需要 '.$item['total_physical_qty'].$item['stock_unit'],
                'is_extinguisher' => false,
            ];
        }

        $maxExtinguisher = (int) ($aggregated['summary']['max_extinguisher_count'] ?? 0);
        if ($maxExtinguisher > 0) {
            $extinguisherEquip = Equipment::query()
                ->where('type', 'committee')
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
                    'quantity_note' => "消火器4ルール算定（設営確認10:00持参配布・17:00回収）{$maxExtinguisher}本",
                    'is_extinguisher' => true,
                ];
            }
        }

        return DB::transaction(function () use ($timetable, $targets, $dates, $stagingLocation, $defaultStorageLocation): array {
            if ($targets === []) {
                return ['synced_equipment_count' => 0, 'plan_count' => 0];
            }

            $equipmentIds = array_map(static fn (array $t): int => $t['equipment']->id, $targets);

            EquipmentLogisticsPlan::query()
                ->where('timetable_id', $timetable->id)
                ->whereIn('equipment_id', $equipmentIds)
                ->where('notes', 'like', self::AUTO_NOTE_PREFIX.'%')
                ->delete();

            $createdPlans = 0;

            foreach ($targets as $target) {
                /** @var Equipment $equipment */
                $equipment = $target['equipment'];
                $storageName = $equipment->storageLocation?->name ?? ($defaultStorageLocation?->name ?? '番所地下倉庫');
                $storageId = $equipment->storage_location_id ?? $defaultStorageLocation?->id;
                $stagingName = $stagingLocation?->name ?? '一次集積場所';
                $stagingId = $stagingLocation?->id;
                $qty = $target['quantity'];
                $qtyNote = $target['quantity_note'];
                $isExt = $target['is_extinguisher'];

                $steps = [
                    [
                        'day_phase' => EquipmentDayPhase::PreDay->value,
                        'target_date' => $dates['pre_day'],
                        'action_type' => EquipmentActionType::StorageOut->value,
                        'title' => "【前日準備】{$storageName} → {$stagingName}",
                        'start_time' => '13:00:00',
                        'end_time' => '16:00:00',
                        'from_location' => $storageName,
                        'to_location' => $stagingName,
                        'from_location_id' => $storageId,
                        'to_location_id' => $stagingId,
                        'notes' => self::AUTO_NOTE_PREFIX.' ござ市準備搬出（在庫確認後、一次集積場所へ移動）',
                    ],
                    [
                        'day_phase' => EquipmentDayPhase::Day1Morning->value,
                        'target_date' => $dates['day1'],
                        'action_type' => EquipmentActionType::Setup->value,
                        'title' => $isExt ? '【1日目設営】一次集積 → 巡回持参配布場所' : '【1日目朝】一次集積 → 本陣受渡場所（9:00前搬入）',
                        'start_time' => $isExt ? '09:30:00' : '07:30:00',
                        'end_time' => $isExt ? '11:00:00' : '08:45:00',
                        'from_location' => $stagingName,
                        'to_location' => 'ござ市本陣受渡場所',
                        'from_location_id' => $stagingId,
                        'to_location_id' => null,
                        'notes' => self::AUTO_NOTE_PREFIX.($isExt ? ' 10:00〜11:00設営確認時に各ブースへ直接持参配布' : ' 9:00受付開始前の受渡場所展開'),
                    ],
                    [
                        'day_phase' => EquipmentDayPhase::Day1Evening->value,
                        'target_date' => $dates['day1'],
                        'action_type' => EquipmentActionType::NightStorage->value,
                        'title' => '【1日目終了】受渡場所 → 夜間保管拠点（全量一旦返却）',
                        'start_time' => '17:00:00',
                        'end_time' => '18:30:00',
                        'from_location' => 'ござ市本陣受渡場所',
                        'to_location' => $stagingName,
                        'from_location_id' => null,
                        'to_location_id' => $stagingId,
                        'notes' => self::AUTO_NOTE_PREFIX.' 1日目終了時の全量返却回収・夜間保管',
                    ],
                    [
                        'day_phase' => EquipmentDayPhase::Day2Morning->value,
                        'target_date' => $dates['day2'],
                        'action_type' => EquipmentActionType::Setup->value,
                        'title' => $isExt ? '【2日目設営】夜間保管 → 巡回持参配布場所' : '【2日目朝】夜間保管 → 本陣受渡場所（再貸出準備）',
                        'start_time' => $isExt ? '09:30:00' : '07:30:00',
                        'end_time' => $isExt ? '11:00:00' : '08:45:00',
                        'from_location' => $stagingName,
                        'to_location' => 'ござ市本陣受渡場所',
                        'from_location_id' => $stagingId,
                        'to_location_id' => null,
                        'notes' => self::AUTO_NOTE_PREFIX.($isExt ? ' 2日目10:00〜11:00設営確認時に持参配布' : ' 2日目朝の本陣再貸出準備'),
                    ],
                    [
                        'day_phase' => EquipmentDayPhase::Day2Evening->value,
                        'target_date' => $dates['day2'],
                        'action_type' => EquipmentActionType::ReturnStorage->value,
                        'title' => "【2日目終了】受渡場所 → {$storageName}（最終回収格納）",
                        'start_time' => '17:00:00',
                        'end_time' => '18:30:00',
                        'from_location' => 'ござ市本陣受渡場所',
                        'to_location' => $storageName,
                        'from_location_id' => null,
                        'to_location_id' => $storageId,
                        'notes' => self::AUTO_NOTE_PREFIX.' 2日目終了時の最終回収および倉庫格納',
                    ],
                ];

                foreach ($steps as $step) {
                    EquipmentLogisticsPlan::create([
                        'timetable_id' => $timetable->id,
                        'equipment_id' => $equipment->id,
                        'target_date' => $step['target_date'],
                        'day_phase' => $step['day_phase'],
                        'action_type' => $step['action_type'],
                        'title' => $step['title'],
                        'quantity' => $qty,
                        'quantity_note' => $qtyNote,
                        'start_time' => $step['start_time'],
                        'end_time' => $step['end_time'],
                        'from_location' => $step['from_location'],
                        'to_location' => $step['to_location'],
                        'from_location_id' => $step['from_location_id'],
                        'to_location_id' => $step['to_location_id'],
                        'operator_type' => EquipmentOperatorType::Committee->value,
                        'witness_required' => false,
                        'witness_staff_id' => null,
                        'status' => EquipmentPlanStatus::Planned->value,
                        'notes' => $step['notes'],
                    ]);
                    $createdPlans++;
                }
            }

            return [
                'synced_equipment_count' => count($targets),
                'plan_count' => $createdPlans,
            ];
        });
    }

    /**
     * @return array{pre_day: string, day1: string, day2: string}
     */
    protected function resolveDates(FestivalEdition $edition, Timetable $fallbackTimetable): array
    {
        $timetables = $edition->timetables->sortBy('target_date')->values();
        $day1Date = $timetables->get(0)?->target_date ?? $fallbackTimetable->target_date ?? Carbon::today();
        $day2Date = $timetables->get(1)?->target_date ?? Carbon::parse($day1Date)->addDay();

        return [
            'pre_day' => Carbon::parse($day1Date)->subDay()->format('Y-m-d'),
            'day1' => Carbon::parse($day1Date)->format('Y-m-d'),
            'day2' => Carbon::parse($day2Date)->format('Y-m-d'),
        ];
    }
}
