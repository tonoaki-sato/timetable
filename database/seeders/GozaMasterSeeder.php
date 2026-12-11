<?php

namespace Database\Seeders;

use App\Enums\Goza\GozaBoothCategory;
use App\Models\Equipment;
use App\Models\GozaFeeMaster;
use App\Models\GozaPricingSetting;
use App\Models\GozaRentalItem;
use Illuminate\Database\Seeder;

class GozaMasterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Equipment::where('code', 'goza_tarp_tent')->doesntExist()) {
            $this->call(EquipmentSeeder::class);
        }

        $today = '2026-10-01';

        // 1. 現行出店料マスター（2日分込み単価）
        $feeMasters = [
            [
                'booth_category' => GozaBoothCategory::General->value,
                'display_label' => '一般（物販・展示）［旧: 一般］',
                'member_first_unit_fee' => 2000,
                'member_extra_unit_fee' => 2500,
                'general_unit_fee' => 5000,
                'revised_at' => $today,
                'revision_note' => '2026年基準単価（2日間込み）',
            ],
            [
                'booth_category' => GozaBoothCategory::FoodPrepackaged->value,
                'display_label' => '食品（仕入品・調理済品販売）［旧: 区分A］',
                'member_first_unit_fee' => 2000,
                'member_extra_unit_fee' => 4500,
                'general_unit_fee' => 9000,
                'revised_at' => $today,
                'revision_note' => '2026年基準単価（2日間込み）',
            ],
            [
                'booth_category' => GozaBoothCategory::FoodOnsiteCooking->value,
                'display_label' => '食品（現地調理・非火気調理含む）［旧: 区分B］',
                'member_first_unit_fee' => 2000,
                'member_extra_unit_fee' => 6000,
                'general_unit_fee' => 12000,
                'revised_at' => $today,
                'revision_note' => '2026年基準単価（2日間込み）',
            ],
        ];

        foreach ($feeMasters as $fee) {
            GozaFeeMaster::updateOrCreate(
                ['booth_category' => $fee['booth_category']],
                $fee
            );
        }

        // 2. 現行 ござ市貸出品単価マスター（2日分込み）
        $rentalDefinitions = [
            [
                'equipment_code' => 'goza_tarp_tent',
                'item_role' => 'tarp_tent',
                'name' => 'タープテント',
                'unit_price' => 5000,
                'unit_pack_size' => 1,
                'unit_label' => '張',
                'description' => '実行委員会所有（番所地下倉庫保管）。1張単位で指定。現地調理ブースではタープテント用三方幕が同数まで基本セット付属（0円・例外上書き可）。',
                'is_active' => true,
                'display_order' => 10,
                'revised_at' => $today,
                'revision_note' => '2026年基準単価（2日間込み・1日目終了時返却→2日目再貸出）',
            ],
            [
                'equipment_code' => 'goza_screen',
                'item_role' => 'screen',
                'name' => 'タープテント用三方幕',
                'unit_price' => 1000,
                'unit_pack_size' => 1,
                'unit_label' => '枚',
                'description' => '実行委員会所有（番所地下倉庫保管）。現地調理ブース向け防風・衛生幕。パイプテント用とは別規格。',
                'is_active' => true,
                'display_order' => 20,
                'revised_at' => $today,
                'revision_note' => '2026年基準単価（2日間込み）',
            ],
            [
                'equipment_code' => 'goza_weight',
                'item_role' => 'weight',
                'name' => 'ウエイト（単品）',
                'unit_price' => 250,
                'unit_pack_size' => 1,
                'unit_label' => '個',
                'description' => '実行委員会所有（番所地下倉庫保管）。1個単位の個別追加・端数指定用（250円/個）。',
                'is_active' => true,
                'display_order' => 30,
                'revised_at' => $today,
                'revision_note' => '2026年基準単価（1個あたり・2日間込み）',
            ],
            [
                'equipment_code' => 'goza_weight',
                'item_role' => 'weight',
                'name' => 'ウエイト（4個セット）',
                'unit_price' => 1000,
                'unit_pack_size' => 4,
                'unit_label' => 'セット',
                'description' => '実行委員会所有（番所地下倉庫保管）。4個1組セット（1,000円/セット・在庫実数4個換算）。外部Web申込フォームの標準単位。',
                'is_active' => true,
                'display_order' => 35,
                'revised_at' => $today,
                'revision_note' => '2026年基準単価（4個セット・2日間込み）',
            ],
            [
                'equipment_code' => 'goza_table',
                'item_role' => 'table',
                'name' => '机（ベニヤテーブル）',
                'unit_price' => 2000,
                'unit_pack_size' => 1,
                'unit_label' => '台',
                'description' => 'オーバーカム社へ確定後に数量発注するレンタル品（1800×600 H700）。',
                'is_active' => true,
                'display_order' => 40,
                'revised_at' => $today,
                'revision_note' => '2026年基準単価（2日間込み）',
            ],
            [
                'equipment_code' => 'goza_chair',
                'item_role' => 'chair',
                'name' => '椅子（折りたたみイス）',
                'unit_price' => 500,
                'unit_pack_size' => 1,
                'unit_label' => '脚',
                'description' => 'オーバーカム社へ確定後に数量発注するレンタル品。',
                'is_active' => true,
                'display_order' => 50,
                'revised_at' => $today,
                'revision_note' => '2026年基準単価（2日間込み）',
            ],
        ];

        foreach ($rentalDefinitions as $item) {
            $equipment = Equipment::where('code', $item['equipment_code'])->firstOrFail();

            GozaRentalItem::updateOrCreate(
                [
                    'equipment_id' => $equipment->id,
                    'name' => $item['name'],
                ],
                [
                    'item_role' => $item['item_role'],
                    'unit_price' => $item['unit_price'],
                    'unit_pack_size' => $item['unit_pack_size'],
                    'unit_label' => $item['unit_label'],
                    'description' => $item['description'],
                    'is_active' => $item['is_active'],
                    'display_order' => $item['display_order'],
                    'revised_at' => $item['revised_at'],
                    'revision_note' => $item['revision_note'],
                ]
            );
        }

        // 基本セット付属連携（タープテント → タープテント用三方幕、マスターは別レコードとして維持）
        $tarpEquipmentId = Equipment::where('code', 'goza_tarp_tent')->value('id');
        $screenEquipmentId = Equipment::where('code', 'goza_screen')->value('id');
        if ($tarpEquipmentId && $screenEquipmentId) {
            $tarpRental = GozaRentalItem::where('equipment_id', $tarpEquipmentId)->where('name', 'タープテント')->first();
            $screenRental = GozaRentalItem::where('equipment_id', $screenEquipmentId)->where('name', 'タープテント用三方幕')->first();
            if ($tarpRental && $screenRental && $tarpRental->bundled_rental_item_id !== $screenRental->id) {
                $tarpRental->update(['bundled_rental_item_id' => $screenRental->id]);
            }
        }

        // 3. その他随時改定単価設定（追加ゴミ袋単価）
        $settings = [
            [
                'setting_key' => 'garbage_bag_45l_price',
                'label' => '追加ゴミ袋（45L）販売単価',
                'amount' => 100,
                'revised_at' => $today,
                'revision_note' => '初期設定単価（支給2枚以降の追加分）',
            ],
            [
                'setting_key' => 'garbage_bag_70l_price',
                'label' => '追加ゴミ袋（70L）販売単価',
                'amount' => 150,
                'revised_at' => $today,
                'revision_note' => '初期設定単価',
            ],
        ];

        foreach ($settings as $setting) {
            GozaPricingSetting::updateOrCreate(
                ['setting_key' => $setting['setting_key']],
                $setting
            );
        }
    }
}
