<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\EquipmentRentalPrice;
use App\Models\Location;
use App\Models\Staff;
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

        // 関連拠点・スタッフ (マスター参照)
        $banshoUnderground4 = Location::where('name', '番所地下倉庫')->first() ?? Location::first();
        $communityRoom = Location::where('name', 'コミュニティルーム')->first() ?? $banshoUnderground4;
        $ssParking = Location::where('name', 'S&S駐車場')->first();
        $ownerStaff = Staff::find(1) ?? Staff::first();

        // 1. 機材: カラーコーン・バリケード類（交通規制・配置図算定用の確定コード品目）
        $safetyConeItems = [
            [
                'code' => Equipment::CODE_SAFETY_CONE,
                'name' => 'カラーコーン',
                'specification' => null,
                'unit' => '個',
                'description' => '交通規制・立入禁止区画用カラーコーン。配置図面と連動して必要数を算定。',
            ],
            [
                'code' => Equipment::CODE_SAFETY_CONE_WEIGHT,
                'name' => 'コーンウェイト',
                'specification' => null,
                'unit' => '個',
                'description' => 'カラーコーン固定用重り（配置図上のカラーコーンと同数算定）。',
            ],
            [
                'code' => Equipment::CODE_SAFETY_CONE_BAR,
                'name' => 'コーンバー',
                'specification' => '200cm',
                'unit' => '本',
                'description' => 'カラーコーン連結用バー（200cm）。配置図面と連動して必要数を算定。',
            ],
            [
                'code' => Equipment::CODE_SAFETY_BARRICADE_A,
                'name' => 'A型バリケード',
                'specification' => null,
                'unit' => '台',
                'description' => '車両進入禁止ポイント用A型バリケード。配置図面と連動して必要数を算定。',
            ],
            [
                'code' => Equipment::CODE_SAFETY_BARRICADE_RESIN,
                'name' => '樹脂製単管バリケード',
                'specification' => null,
                'unit' => '台',
                'description' => '歩行者誘導・規制境界用樹脂製単管バリケード。配置図面と連動して必要数を算定。',
            ],
        ];

        foreach ($safetyConeItems as $coneItem) {
            Equipment::updateOrCreate(
                ['name' => $coneItem['name']],
                [
                    'code' => $coneItem['code'],
                    'specification' => $coneItem['specification'],
                    'type' => 'committee',
                    'unit' => $coneItem['unit'],
                    'storage_location_id' => $banshoUnderground4?->id,
                    'owner_staff_id' => null,
                    'description' => $coneItem['description'],
                    'created_by' => $adminId,
                ]
            );
        }

        // 2. レンタル機材一覧（令和6年 保土ヶ谷宿場まつり 資機材レンタル料内訳表: 17品目）
        $rentalItems = [
            [
                'code' => 'pipe_tent_15x2',
                'name' => 'パイプテント【天幕カラー】',
                'specification' => '1.5k×2k',
                'unit' => '張',
                'description' => null,
            ],
            [
                'code' => 'pipe_screen_3side',
                'name' => '横幕(三方)',
                'specification' => '5k',
                'unit' => '枚',
                'description' => 'パイプテント用横幕',
            ],
            [
                'code' => 'pipe_screen_1side',
                'name' => '横幕(一方)',
                'specification' => '2k',
                'unit' => '枚',
                'description' => 'パイプテント用横幕',
            ],
            [
                'code' => 'rental_weight_20kg',
                'name' => '鉄製ウエイト',
                'specification' => '20kg',
                'unit' => '個',
                'description' => null,
            ],
            [
                'code' => 'rental_stake_rope',
                'name' => '杭・養生ロープ',
                'specification' => null,
                'unit' => '組',
                'description' => null,
            ],
            [
                'code' => 'rental_hammer',
                'name' => '大ハンマー',
                'specification' => null,
                'unit' => '本',
                'description' => null,
            ],
            [
                'code' => 'goza_table',
                'name' => 'ベニヤテーブル',
                'specification' => '1800×600 H700',
                'unit' => '台',
                'description' => null,
            ],
            [
                'code' => 'goza_chair',
                'name' => '折りたたみイス',
                'specification' => null,
                'unit' => '脚',
                'description' => null,
            ],
            [
                'code' => 'rental_cord_reel',
                'name' => 'コードリール',
                'specification' => '30m',
                'unit' => '個',
                'description' => null,
            ],
            [
                'code' => 'rental_dustbox',
                'name' => 'ダストボックス',
                'specification' => 'ホワイト',
                'unit' => '個',
                'description' => null,
            ],
            [
                'code' => 'hygiene_handwash',
                'name' => '足踏み式給水設備',
                'specification' => null,
                'unit' => '台',
                'description' => '給水用と排水用でポリタンク（20リットル）が４個付属',
            ],
            [
                'code' => 'rental_water_tank',
                'name' => '給水タンク',
                'specification' => null,
                'unit' => '個',
                'description' => null,
            ],
            [
                'code' => 'rental_low_table',
                'name' => '座卓テーブル',
                'specification' => '1800×450 H300',
                'unit' => '台',
                'description' => null,
            ],
            [
                'code' => 'rental_generator',
                'name' => '発電機',
                'specification' => '3kVA',
                'unit' => '台',
                'description' => null,
            ],
            [
                'code' => 'safety_extinguisher',
                'name' => '消火器',
                'specification' => '10型',
                'unit' => '本',
                'description' => null,
            ],
            [
                'code' => 'rental_plastik',
                'name' => 'プラシキ',
                'specification' => null,
                'unit' => '枚',
                'description' => null,
            ],
            [
                'code' => 'rental_shaved_ice',
                'name' => '電動かき氷機',
                'specification' => null,
                'unit' => '台',
                'description' => null,
            ],
        ];

        foreach ($rentalItems as $item) {
            Equipment::updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'specification' => $item['specification'],
                    'type' => 'rental',
                    'unit' => $item['unit'],
                    'storage_location_id' => null,
                    'owner_staff_id' => null,
                    'description' => $item['description'],
                    'created_by' => $adminId,
                ]
            );
        }

        // 2-b. 実行委員会備品のござ市用資機材（5品目・番所地下倉庫／コミュニティルーム保管）
        $committeeGozaItems = [
            [
                'code' => 'goza_tarp_tent',
                'name' => 'タープテント',
                'specification' => '2.5m×2.5m',
                'unit' => '張',
                'storage_location_id' => $banshoUnderground4?->id,
                'description' => 'ござ市出店者貸出用の実行委員会保有タープテント。番所地下倉庫保管。',
            ],
            [
                'code' => 'goza_screen',
                'name' => 'タープテント用三方幕',
                'specification' => 'タープテント用（3面）',
                'unit' => '枚',
                'storage_location_id' => $banshoUnderground4?->id,
                'description' => 'ござ市出店者（食品現地調理等）貸出用の三方幕。パイプテント用横幕とは別規格。',
            ],
            [
                'code' => 'goza_weight',
                'name' => 'ウエイト（ござ市用）',
                'specification' => 'タープテント・防風用',
                'unit' => '個',
                'storage_location_id' => $banshoUnderground4?->id,
                'description' => 'ござ市貸出用の防風ウエイト。',
            ],
            [
                'code' => 'goza_garbage_bag_45l',
                'name' => '指定ゴミ袋（45L）',
                'specification' => '45L（商店街指定・ござ市用）',
                'unit' => '枚',
                'storage_location_id' => $communityRoom?->id,
                'description' => 'ござ市出店者への基本支給（2枚）および当日追加販売用の指定ゴミ袋（45L）。',
            ],
            [
                'code' => 'goza_garbage_bag_70l',
                'name' => '指定ゴミ袋（70L）',
                'specification' => '70L（商店街指定・ござ市用）',
                'unit' => '枚',
                'storage_location_id' => $communityRoom?->id,
                'description' => 'ござ市出店者への当日追加販売用の指定ゴミ袋（70L）。',
            ],
        ];

        foreach ($committeeGozaItems as $gozaItem) {
            Equipment::updateOrCreate(
                ['code' => $gozaItem['code']],
                [
                    'name' => $gozaItem['name'],
                    'specification' => $gozaItem['specification'],
                    'type' => 'committee',
                    'unit' => $gozaItem['unit'],
                    'storage_location_id' => $gozaItem['storage_location_id'],
                    'owner_staff_id' => null,
                    'description' => $gozaItem['description'],
                    'created_by' => $adminId,
                ]
            );
        }

        // 2-c. 個人持込機材（1品目・S&S駐車場保管）
        Equipment::updateOrCreate(
            ['code' => 'deck_brush'],
            [
                'name' => 'デッキブラシ',
                'specification' => null,
                'type' => 'personal',
                'unit' => '本',
                'storage_location_id' => $ssParking?->id,
                'owner_staff_id' => $ownerStaff?->id,
                'description' => '個人持込備品',
                'created_by' => $adminId,
            ]
        );

        // 2-d. 追加レンタル・委員会備品（2品目）
        Equipment::updateOrCreate(
            ['code' => 'pipe_tent_1x15'],
            [
                'name' => 'パイプテント【スリム】',
                'specification' => '1kx1.5k',
                'type' => 'rental',
                'unit' => '張',
                'storage_location_id' => null,
                'owner_staff_id' => null,
                'description' => null,
                'created_by' => $adminId,
            ]
        );

        Equipment::updateOrCreate(
            ['code' => 'blue_sheet'],
            [
                'name' => 'ブルーシート',
                'specification' => null,
                'type' => 'committee',
                'unit' => '枚',
                'storage_location_id' => $banshoUnderground4?->id,
                'owner_staff_id' => null,
                'description' => null,
                'created_by' => $adminId,
            ]
        );

        // 3. レンタル資機材単価履歴（equipment_rental_prices）
        $rentalPrices = [
            ['code' => 'pipe_tent_15x2', 'unit_price' => 8000, 'revised_at' => '2026-12-02'],
            ['code' => 'rental_cord_reel', 'unit_price' => 1500, 'revised_at' => '2026-12-12'],
            ['code' => 'rental_dustbox', 'unit_price' => 3000, 'revised_at' => '2026-12-12'],
            ['code' => 'rental_plastik', 'unit_price' => 4500, 'revised_at' => '2026-12-12'],
            ['code' => 'goza_table', 'unit_price' => 1200, 'revised_at' => '2026-12-12'],
            ['code' => 'rental_hammer', 'unit_price' => 2000, 'revised_at' => '2026-12-12'],
            ['code' => 'rental_low_table', 'unit_price' => 2000, 'revised_at' => '2026-12-12'],
            ['code' => 'goza_chair', 'unit_price' => 300, 'revised_at' => '2026-12-12'],
            ['code' => 'rental_stake_rope', 'unit_price' => 500, 'revised_at' => '2026-12-12'],
            ['code' => 'pipe_screen_1side', 'unit_price' => 2000, 'revised_at' => '2026-12-12'],
            ['code' => 'pipe_screen_3side', 'unit_price' => 5000, 'revised_at' => '2026-12-12'],
            ['code' => 'safety_extinguisher', 'unit_price' => 3000, 'revised_at' => '2026-12-12'],
            ['code' => 'rental_generator', 'unit_price' => 30000, 'revised_at' => '2026-12-12'],
            ['code' => 'rental_water_tank', 'unit_price' => 800, 'revised_at' => '2026-12-12'],
            ['code' => 'hygiene_handwash', 'unit_price' => 10000, 'revised_at' => '2026-12-12'],
            ['code' => 'rental_weight_20kg', 'unit_price' => 500, 'revised_at' => '2026-12-12'],
            ['code' => 'rental_shaved_ice', 'unit_price' => 20000, 'revised_at' => '2026-12-12'],
        ];

        $equipmentsByCode = Equipment::query()
            ->whereIn('code', array_column($rentalPrices, 'code'))
            ->get()
            ->keyBy('code');

        foreach ($rentalPrices as $priceDef) {
            $targetEquipment = $equipmentsByCode->get($priceDef['code']);
            if ($targetEquipment === null) {
                continue;
            }

            $existingPrice = EquipmentRentalPrice::query()
                ->where('equipment_id', $targetEquipment->id)
                ->whereDate('revised_at', $priceDef['revised_at'])
                ->first();

            if ($existingPrice !== null) {
                $existingPrice->update([
                    'unit_price' => $priceDef['unit_price'],
                    'notes' => null,
                    'created_by' => $adminId,
                ]);
            } else {
                EquipmentRentalPrice::create([
                    'equipment_id' => $targetEquipment->id,
                    'unit_price' => $priceDef['unit_price'],
                    'revised_at' => $priceDef['revised_at'],
                    'notes' => null,
                    'created_by' => $adminId,
                ]);
            }
        }
    }
}
