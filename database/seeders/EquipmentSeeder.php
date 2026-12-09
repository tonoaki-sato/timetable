<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\EquipmentRentalPrice;
use App\Models\Location;
use App\Models\User;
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

        // 関連拠点 (マスター参照)
        $banshoUnderground4 = Location::where('name', '番所地下倉庫')->first();
        $ssParking = Location::where('name', 'S&S駐車場')->first();

        // 1. 機材: カラーコーン・バリケード類（交通規制・配置図算定用の確定コード品目）
        $safetyConeItems = [
            [
                'code' => Equipment::CODE_SAFETY_CONE,
                'name' => 'カラーコーン',
                'specification' => null,
                'unit' => '個',
                'description' => '交通規制・立入禁止区画用カラーコーン。配置図面と連動して必要数を算定。',
                'display_order' => 10,
            ],
            [
                'code' => Equipment::CODE_SAFETY_CONE_WEIGHT,
                'name' => 'コーンウェイト',
                'specification' => null,
                'unit' => '個',
                'description' => 'カラーコーン固定用重り（配置図上のカラーコーンと同数算定）。',
                'display_order' => 12,
            ],
            [
                'code' => Equipment::CODE_SAFETY_CONE_BAR,
                'name' => 'コーンバー',
                'specification' => '200cm',
                'unit' => '本',
                'description' => 'カラーコーン連結用バー（200cm）。配置図面と連動して必要数を算定。',
                'display_order' => 14,
            ],
            [
                'code' => Equipment::CODE_SAFETY_BARRICADE_A,
                'name' => 'A型バリケード',
                'specification' => null,
                'unit' => '台',
                'description' => '車両進入禁止ポイント用A型バリケード。配置図面と連動して必要数を算定。',
                'display_order' => 16,
            ],
            [
                'code' => Equipment::CODE_SAFETY_BARRICADE_RESIN,
                'name' => '樹脂製単管バリケード',
                'specification' => null,
                'unit' => '台',
                'description' => '歩行者誘導・規制境界用樹脂製単管バリケード。配置図面と連動して必要数を算定。',
                'display_order' => 18,
            ],
        ];

        foreach ($safetyConeItems as $coneItem) {
            Equipment::updateOrCreate(
                ['name' => $coneItem['name']],
                [
                    'code' => $coneItem['code'],
                    'specification' => $coneItem['specification'],
                    'category' => 'safety',
                    'type' => 'committee',
                    'checkout_rule' => 'permission_required',
                    'unit' => $coneItem['unit'],
                    'storage_location_id' => $banshoUnderground4?->id,
                    'description' => $coneItem['description'],
                    'display_order' => $coneItem['display_order'],
                    'created_by' => $adminId,
                ]
            );
        }

        // 2. レンタル資機材一覧（令和6年 保土ヶ谷宿場まつり 資機材レンタル料内訳表: 17品目。単位・規格のみ管理）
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
                'name' => '鉄製ウエイト',
                'specification' => '20kg',
                'category' => 'pipe_tent',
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
                'code' => Equipment::CODE_SAFETY_EXTINGUISHER,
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

        foreach ($rentalItems as $item) {
            Equipment::updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'specification' => $item['specification'],
                    'category' => $item['category'],
                    'type' => 'rental',
                    'checkout_rule' => 'leader_only',
                    'unit' => $item['unit'],
                    'storage_location_id' => null,
                    'description' => $item['description'],
                    'display_order' => $item['display_order'],
                    'created_by' => $adminId,
                ]
            );
        }

        // 2-b. 実行委員会所有のござ市用資機材（3品目・番所地下倉庫保管）
        $committeeGozaItems = [
            [
                'code' => 'goza_tarp_tent',
                'name' => 'タープテント',
                'specification' => '2.5m×2.5m',
                'category' => 'goza_tarp_tent',
                'unit' => '張',
                'description' => 'ござ市出店者貸出用の実行委員会保有タープテント。番所地下倉庫保管。',
                'display_order' => 190,
            ],
            [
                'code' => 'goza_screen',
                'name' => 'タープテント用三方幕',
                'specification' => 'タープテント用（3面）',
                'category' => 'goza_screen',
                'unit' => '枚',
                'description' => 'ござ市出店者（食品現地調理等）貸出用の三方幕。パイプテント用横幕とは別規格。',
                'display_order' => 200,
            ],
            [
                'code' => 'goza_weight',
                'name' => 'ウエイト（ござ市用）',
                'specification' => 'タープテント・防風用',
                'category' => 'goza_weight',
                'unit' => '個',
                'description' => 'ござ市貸出用の防風ウエイト。',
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
                    'unit' => $gozaItem['unit'],
                    'storage_location_id' => $banshoUnderground4?->id,
                    'description' => $gozaItem['description'],
                    'display_order' => $gozaItem['display_order'],
                    'created_by' => $adminId,
                ]
            );
        }

        // 2-c. 個人所有・持込機材（1品目・S&S駐車場保管）
        Equipment::updateOrCreate(
            ['code' => 'deck_brush'],
            [
                'name' => 'デッキブラシ',
                'specification' => null,
                'category' => 'other',
                'type' => 'personal',
                'checkout_rule' => 'leader_only',
                'unit' => '本',
                'storage_location_id' => $ssParking?->id,
                'description' => '佐藤私物',
                'display_order' => 220,
                'created_by' => $adminId,
            ]
        );

        // 3. レンタル資機材単価履歴（equipment_rental_prices）
        $pipeTent = Equipment::where('code', 'pipe_tent_15x2')->first();
        if ($pipeTent !== null) {
            $existingPrice = EquipmentRentalPrice::query()
                ->where('equipment_id', $pipeTent->id)
                ->whereDate('revised_at', '2026-12-02')
                ->first();

            if ($existingPrice !== null) {
                $existingPrice->update([
                    'unit_price' => 8000,
                    'note' => null,
                    'created_by' => $adminId,
                ]);
            } else {
                EquipmentRentalPrice::create([
                    'equipment_id' => $pipeTent->id,
                    'unit_price' => 8000,
                    'revised_at' => '2026-12-02',
                    'note' => null,
                    'created_by' => $adminId,
                ]);
            }
        }
    }
}
