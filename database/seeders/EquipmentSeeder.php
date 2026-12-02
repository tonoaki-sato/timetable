<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\Location;
use App\Models\Timetable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::first();
        $adminId = $admin?->id;

        $timetableDay1 = Timetable::where('target_date', '2026-10-11')->first();
        $timetableDay2 = Timetable::where('target_date', '2026-10-12')->first();
        $timetableDay4 = Timetable::where('target_date', '2027-10-10')->first()
            ?? Timetable::where('name', 'like', '%1日目%')->where('target_date', 'like', '2027-%')->first();
        $timetableDay5 = Timetable::where('target_date', '2027-10-11')->first();

        // 関連拠点 (マスター参照)
        $banshoUnderground4 = Location::where('name', '番所地下倉庫')->first();
        $banshoSpace4 = Location::where('name', '番所前スペース')->first();
        $taxOfficeParking4 = Location::where('name', '税務署前駐車場')->first();

        // 1. 機材: カラーコーン
        $coneEquipment = Equipment::updateOrCreate(
            ['name' => 'カラーコーン'],
            [
                'code' => 'safety_cone',
                'specification' => null,
                'category' => 'safety',
                'type' => 'committee',
                'checkout_rule' => 'permission_required',
                'quantity' => 100,
                'is_approximate_quantity' => true,
                'unit' => '個',
                'is_purchasable_on_shortage' => false,
                'storage_location_id' => $banshoUnderground4?->id,
                'description' => null,
                'display_order' => 10,
                'created_by' => $adminId,
            ]
        );

        // 2. レンタル資機材一覧（令和6年 保土ヶ谷宿場まつり 資機材レンタル料内訳表: 17品目。数量・単価は保持せず単位・規格のみ管理）
        $rentalItems = [
            [
                'code' => 'pipe_tent_15x2',
                'name' => 'パイプテント【天幕カラー】',
                'specification' => '1.5k×2k',
                'category' => 'pipe_tent',
                'unit' => '張',
                'description' => null,
                'display_order' => 20,
            ],
            [
                'code' => 'pipe_screen_3side',
                'name' => '横幕(三方)',
                'specification' => '5k',
                'category' => 'pipe_screen',
                'unit' => '枚',
                'description' => 'パイプテント用横幕（※ござ市出店者への貸出対象外）',
                'display_order' => 30,
            ],
            [
                'code' => 'pipe_screen_1side',
                'name' => '横幕(一方)',
                'specification' => '2k',
                'category' => 'pipe_screen',
                'unit' => '枚',
                'description' => 'パイプテント用横幕（※ござ市出店者への貸出対象外）',
                'display_order' => 40,
            ],
            [
                'code' => 'rental_weight_20kg',
                'name' => 'ウエイト',
                'specification' => '20kg',
                'category' => 'other',
                'unit' => '個',
                'description' => null,
                'display_order' => 50,
            ],
            [
                'code' => 'rental_stake_rope',
                'name' => '杭・養生ロープ',
                'specification' => null,
                'category' => 'pipe_tent',
                'unit' => '組',
                'description' => null,
                'display_order' => 60,
            ],
            [
                'code' => 'rental_hammer',
                'name' => '大ハンマー',
                'specification' => null,
                'category' => 'other',
                'unit' => '本',
                'description' => null,
                'display_order' => 70,
            ],
            [
                'code' => 'goza_table',
                'name' => 'ベニヤテーブル',
                'specification' => '1800×600 H700',
                'category' => 'goza_table',
                'unit' => '台',
                'description' => null,
                'display_order' => 80,
            ],
            [
                'code' => 'goza_chair',
                'name' => '折りたたみイス',
                'specification' => null,
                'category' => 'goza_chair',
                'unit' => '脚',
                'description' => null,
                'display_order' => 90,
            ],
            [
                'code' => 'rental_cord_reel',
                'name' => 'コードリール',
                'specification' => '30m',
                'category' => 'other',
                'unit' => '個',
                'description' => null,
                'display_order' => 100,
            ],
            [
                'code' => 'rental_dustbox',
                'name' => 'ダストボックス',
                'specification' => 'ホワイト',
                'category' => 'hygiene',
                'unit' => '個',
                'description' => null,
                'display_order' => 110,
            ],
            [
                'code' => 'hygiene_handwash',
                'name' => '足踏み式給水設備',
                'specification' => null,
                'category' => 'hygiene',
                'unit' => '台',
                'description' => '給水用と排水用でポリタンク（20リットル）が４個付属',
                'display_order' => 120,
            ],
            [
                'code' => 'rental_water_tank',
                'name' => '給水タンク',
                'specification' => null,
                'category' => 'hygiene',
                'unit' => '個',
                'description' => null,
                'display_order' => 130,
            ],
            [
                'code' => 'rental_low_table',
                'name' => '座卓テーブル',
                'specification' => '1800×450 H300',
                'category' => 'other',
                'unit' => '台',
                'description' => null,
                'display_order' => 140,
            ],
            [
                'code' => 'rental_generator',
                'name' => '発電機',
                'specification' => '3kVA',
                'category' => 'safety',
                'unit' => '台',
                'description' => null,
                'display_order' => 150,
            ],
            [
                'code' => 'safety_extinguisher',
                'name' => '消火器',
                'specification' => '10型',
                'category' => 'safety',
                'unit' => '本',
                'description' => null,
                'display_order' => 160,
            ],
            [
                'code' => 'rental_plastik',
                'name' => 'プラシキ',
                'specification' => null,
                'category' => 'other',
                'unit' => '枚',
                'description' => null,
                'display_order' => 170,
            ],
            [
                'code' => 'rental_shaved_ice',
                'name' => '電動かき氷機',
                'specification' => null,
                'category' => 'other',
                'unit' => '台',
                'description' => null,
                'display_order' => 180,
            ],
        ];

        $equipment = null;
        foreach ($rentalItems as $item) {
            $seeded = Equipment::updateOrCreate(
                ['name' => $item['name']],
                [
                    'code' => $item['code'],
                    'specification' => $item['specification'],
                    'category' => $item['category'],
                    'type' => 'rental',
                    'checkout_rule' => 'leader_only',
                    'quantity' => null,
                    'is_approximate_quantity' => false,
                    'unit' => $item['unit'],
                    'is_purchasable_on_shortage' => false,
                    'storage_location_id' => null,
                    'description' => $item['description'],
                    'display_order' => $item['display_order'],
                    'created_by' => $adminId,
                ]
            );

            if ($item['name'] === '足踏み式給水設備') {
                $equipment = $seeded;
            }
        }

        // 2-b. 実行委員会所有のござ市用資機材（3品目・番所地下倉庫保管・不足時新規購入判定対象）
        $committeeGozaItems = [
            [
                'code' => 'goza_tarp_tent',
                'name' => 'タープテント',
                'specification' => '2.5m×2.5m',
                'category' => 'goza_tarp_tent',
                'quantity' => 20,
                'unit' => '張',
                'description' => 'ござ市出店者貸出用の実行委員会保有タープテント。番所地下倉庫保管。',
                'display_order' => 190,
            ],
            [
                'code' => 'goza_screen',
                'name' => 'タープテント用三方幕',
                'specification' => 'タープテント用（3面）',
                'category' => 'goza_screen',
                'quantity' => 15,
                'unit' => '枚',
                'description' => 'ござ市出店者（食品現地調理等）貸出用の三方幕。パイプテント用横幕とは別規格。',
                'display_order' => 200,
            ],
            [
                'code' => 'goza_weight',
                'name' => 'ウエイト（ござ市用）',
                'specification' => 'タープテント・防風用',
                'category' => 'goza_weight',
                'quantity' => 60,
                'unit' => '個',
                'description' => 'ござ市貸出用の防風ウエイト。1個単位で在庫・不足判定を行う。',
                'display_order' => 210,
            ],
        ];

        foreach ($committeeGozaItems as $gozaItem) {
            Equipment::updateOrCreate(
                ['code' => $gozaItem['code']],
                [
                    'name' => $gozaItem['name'],
                    'specification' => $gozaItem['specification'],
                    'category' => $gozaItem['category'],
                    'type' => 'committee',
                    'checkout_rule' => 'leader_only',
                    'quantity' => $gozaItem['quantity'],
                    'is_approximate_quantity' => false,
                    'unit' => $gozaItem['unit'],
                    'is_purchasable_on_shortage' => true,
                    'storage_location_id' => $banshoUnderground4?->id,
                    'description' => $gozaItem['description'],
                    'display_order' => $gozaItem['display_order'],
                    'created_by' => $adminId,
                ]
            );
        }
        // 2. 搬出入計画ステップテンプレート（第34回・第35回 1日目/2日目共通）
        $waterPlanTemplates = [
            [
                'offset_days' => -1,
                'day_phase' => 'pre_day',
                'action_type' => 'vendor_receive',
                'title' => '業者納品立会',
                'quantity' => 5,
                'quantity_note' => null,
                'start_time' => '11:00',
                'end_time' => '13:00',
                'from_location' => null,
                'to_location' => '番所前スペース',
                'from_location_id' => null,
                'to_location_id' => $banshoSpace4?->id,
                'operator_type' => 'committee',
                'witness_required' => true,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => 'ペダル動作・付属品員数等を確認',
            ],
            [
                'offset_days' => -1,
                'day_phase' => 'pre_day',
                'action_type' => 'staging_move',
                'title' => '中継待機移動',
                'quantity' => 5,
                'quantity_note' => null,
                'start_time' => '18:00',
                'end_time' => '19:00',
                'from_location' => '番所前スペース',
                'to_location' => '税務署前駐車場',
                'from_location_id' => $banshoSpace4?->id,
                'to_location_id' => $taxOfficeParking4?->id,
                'operator_type' => 'committee',
                'witness_required' => false,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => '番所前スペースが翌日ブース化するため、12:00以降駐車場へ移動',
            ],
            [
                'offset_days' => 0,
                'day_phase' => 'day1_morning',
                'action_type' => 'setup',
                'title' => '設置',
                'quantity' => 5,
                'quantity_note' => null,
                'start_time' => '10:00',
                'end_time' => '11:00',
                'from_location' => '税務署前駐車場',
                'to_location' => '各設置ポイント',
                'from_location_id' => $taxOfficeParking4?->id,
                'to_location_id' => null,
                'operator_type' => 'committee',
                'witness_required' => false,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => '会場各ポイントへ配備し、水漏れ・ペダル動作確認を実施',
            ],
            [
                'offset_days' => 0,
                'day_phase' => 'day1_evening',
                'action_type' => 'night_storage',
                'title' => '撤去・夜間保管移動',
                'quantity' => 5,
                'quantity_note' => null,
                'start_time' => '17:00',
                'end_time' => '18:00',
                'from_location' => '各設置ポイント',
                'to_location' => '最寄り拠点',
                'from_location_id' => null,
                'to_location_id' => null,
                'operator_type' => 'committee',
                'witness_required' => false,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => '2日目の再設置に近い近隣駐車場へ夜間保管',
            ],
            [
                'offset_days' => 1,
                'day_phase' => 'day2_morning',
                'action_type' => 'setup',
                'title' => '設置',
                'quantity' => 5,
                'quantity_note' => null,
                'start_time' => '10:00',
                'end_time' => '11:00',
                'from_location' => '最寄り拠点',
                'to_location' => '各設置ポイント',
                'from_location_id' => null,
                'to_location_id' => null,
                'operator_type' => 'committee',
                'witness_required' => false,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => '各ポイントへ再配備し、注水・稼働準備',
            ],
            [
                'offset_days' => 1,
                'day_phase' => 'day2_evening',
                'action_type' => 'collection_staging',
                'title' => '段階的撤去',
                'quantity' => 5,
                'quantity_note' => null,
                'start_time' => '17:00',
                'end_time' => '18:00',
                'from_location' => '各設置ポイント',
                'to_location' => '番所前スペース',
                'from_location_id' => null,
                'to_location_id' => $banshoSpace4?->id,
                'operator_type' => 'committee',
                'witness_required' => false,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => 'イベントブース終了後の番所前スペースへ集約',
            ],
            [
                'offset_days' => 2,
                'day_phase' => 'post_day',
                'action_type' => 'vendor_pickup',
                'title' => '業者回収立会',
                'quantity' => 5,
                'quantity_note' => null,
                'start_time' => '11:00',
                'end_time' => '12:00',
                'from_location' => '番所前スペース',
                'to_location' => null,
                'from_location_id' => $banshoSpace4?->id,
                'to_location_id' => null,
                'operator_type' => 'committee',
                'witness_required' => true,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => '業者トラック積み込みに立ち会い、員数確認の上で返却サイン（立会必須）',
            ],
        ];

        // 3. 搬出入計画ステップテンプレート（カラーコーン: 各運行日9ステップ）
        $conePlanTemplates = [
            [
                'offset_days' => -1,
                'day_phase' => 'pre_day',
                'action_type' => 'storage_out',
                'title' => '前日倉庫出し',
                'quantity' => 100,
                'quantity_note' => null,
                'start_time' => '13:00',
                'end_time' => '15:00',
                'from_location' => '番所地下倉庫',
                'to_location' => '番所前スペース',
                'from_location_id' => $banshoUnderground4?->id,
                'to_location_id' => $banshoSpace4?->id,
                'operator_type' => 'committee',
                'witness_required' => false,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => '地下倉庫から地上の番所前スペースへ台車等で一旦すべて運び出す',
            ],
            [
                'offset_days' => -1,
                'day_phase' => 'pre_day',
                'action_type' => 'staging_move',
                'title' => '中継待機移動',
                'quantity' => 100,
                'quantity_note' => null,
                'start_time' => '18:00',
                'end_time' => '19:00',
                'from_location' => '番所前スペース',
                'to_location' => '税務署前駐車場',
                'from_location_id' => $banshoSpace4?->id,
                'to_location_id' => $taxOfficeParking4?->id,
                'operator_type' => 'committee',
                'witness_required' => false,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => '駐車場が12:00以降貸切利用可能になり次第、台車で番所前スペースから移動',
            ],
            [
                'offset_days' => 0,
                'day_phase' => 'day1_morning',
                'action_type' => 'staging_move',
                'title' => '通行止め用仮設置',
                'quantity' => 100,
                'quantity_note' => null,
                'start_time' => '07:30',
                'end_time' => '10:00',
                'from_location' => '税務署前駐車場',
                'to_location' => '設置ポイント周辺',
                'from_location_id' => $taxOfficeParking4?->id,
                'to_location_id' => null,
                'operator_type' => 'committee',
                'witness_required' => false,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => '支道出入口等のクリティカルポイント用コーンを交通の妨げにならない場所へ仮置き',
            ],
            [
                'offset_days' => 0,
                'day_phase' => 'day1_morning',
                'action_type' => 'setup',
                'title' => '設置',
                'quantity' => 100,
                'quantity_note' => null,
                'start_time' => '10:00',
                'end_time' => '11:00',
                'from_location' => '設置ポイント周辺',
                'to_location' => '設置ポイント',
                'from_location_id' => null,
                'to_location_id' => null,
                'operator_type' => 'committee',
                'witness_required' => false,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => '通行止め開始直後にクリティカルポイントを本配置し、私有地進入禁止用等も順次本設置',
            ],
            [
                'offset_days' => 0,
                'day_phase' => 'day1_evening',
                'action_type' => 'night_storage',
                'title' => '撤去・夜間保管移動',
                'quantity' => 100,
                'quantity_note' => null,
                'start_time' => '17:00',
                'end_time' => '18:00',
                'from_location' => '設置ポイント',
                'to_location' => '最寄り拠点',
                'from_location_id' => null,
                'to_location_id' => $taxOfficeParking4?->id,
                'operator_type' => 'committee',
                'witness_required' => false,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => '支道の出入り口は通行止め解除前に人員を配置し、解除直後に速やかに撤去',
            ],
            [
                'offset_days' => 1,
                'day_phase' => 'day2_morning',
                'action_type' => 'staging_move',
                'title' => '通行止め用仮設置',
                'quantity' => 100,
                'quantity_note' => null,
                'start_time' => '08:30',
                'end_time' => '10:00',
                'from_location' => '最寄り拠点',
                'to_location' => '設置ポイント周辺',
                'from_location_id' => $taxOfficeParking4?->id,
                'to_location_id' => null,
                'operator_type' => 'committee',
                'witness_required' => false,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => '支道出入口等のクリティカルポイント用コーンを交通の妨げにならない場所へ仮置き',
            ],
            [
                'offset_days' => 1,
                'day_phase' => 'day2_morning',
                'action_type' => 'setup',
                'title' => '設置',
                'quantity' => 100,
                'quantity_note' => null,
                'start_time' => '10:00',
                'end_time' => '11:00',
                'from_location' => '設置ポイント周辺',
                'to_location' => '設置ポイント',
                'from_location_id' => null,
                'to_location_id' => null,
                'operator_type' => 'committee',
                'witness_required' => false,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => '通行止め開始直後に支道出入り口から順に設置',
            ],
            [
                'offset_days' => 1,
                'day_phase' => 'day2_evening',
                'action_type' => 'staging_move',
                'title' => '段階的撤去',
                'quantity' => 100,
                'quantity_note' => null,
                'start_time' => '17:00',
                'end_time' => '18:00',
                'from_location' => '設置ポイント',
                'to_location' => '番所前スペース',
                'from_location_id' => null,
                'to_location_id' => $banshoSpace4?->id,
                'operator_type' => 'committee',
                'witness_required' => false,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => '支道の出入り口は通行止め解除前に人員を配置し、解除直後に速やかに撤去',
            ],
            [
                'offset_days' => 1,
                'day_phase' => 'day2_evening',
                'action_type' => 'return_storage',
                'title' => '撤去・格納完了',
                'quantity' => 100,
                'quantity_note' => null,
                'start_time' => '18:00',
                'end_time' => '19:00',
                'from_location' => '番所前スペース',
                'to_location' => '番所地下倉庫',
                'from_location_id' => $banshoSpace4?->id,
                'to_location_id' => $banshoUnderground4?->id,
                'operator_type' => 'committee',
                'witness_required' => false,
                'witness_staff_id' => null,
                'status' => 'planned',
                'notes' => '清掃・数量確認の上、番所前スペースから番所地下倉庫の定位置へ格納して完了',
            ],
        ];

        $targetTimetables = array_filter([$timetableDay1, $timetableDay2, $timetableDay4, $timetableDay5]);

        // 既存の計画ステップを再作成
        $equipment->plans()->delete();
        foreach ($targetTimetables as $targetTimetable) {
            foreach ($this->expandPlanTemplates($targetTimetable, $waterPlanTemplates) as $planData) {
                $equipment->plans()->create($planData);
            }
        }

        $coneEquipment->plans()->delete();
        foreach ($targetTimetables as $targetTimetable) {
            foreach ($this->expandPlanTemplates($targetTimetable, $conePlanTemplates) as $planData) {
                $coneEquipment->plans()->create($planData);
            }
        }
    }

    /**
     * 運行日の開催日を基準に搬出入計画テンプレートの日付を展開する
     *
     * @param  array<int, array<string, mixed>>  $templates
     * @return array<int, array<string, mixed>>
     */
    private function expandPlanTemplates(Timetable $timetable, array $templates): array
    {
        $baseDate = Carbon::parse($timetable->target_date);
        $plans = [];

        foreach ($templates as $template) {
            $offsetDays = (int) $template['offset_days'];
            unset($template['offset_days']);
            $template['timetable_id'] = $timetable->id;
            $template['target_date'] = $baseDate->copy()->addDays($offsetDays)->format('Y-m-d');
            $plans[] = $template;
        }

        return $plans;
    }
}
