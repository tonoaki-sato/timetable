<?php

namespace Database\Seeders;

use App\Models\Equipment;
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

        // 1. 機材: カラーコーン
        Equipment::updateOrCreate(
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

        foreach ($rentalItems as $item) {
            Equipment::updateOrCreate(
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
    }
}
