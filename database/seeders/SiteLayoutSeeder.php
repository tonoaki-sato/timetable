<?php

namespace Database\Seeders;

use App\Enums\BoothCategory;
use App\Enums\FacilityType;
use App\Enums\LayoutItemType;
use App\Models\Equipment;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutItemEquipment;
use App\Models\LayoutMap;
use App\Models\Timetable;
use Illuminate\Database\Seeder;

class SiteLayoutSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(LayoutAreaSeeder::class);

        $timetables = Timetable::all();
        if ($timetables->isEmpty()) {
            return;
        }

        foreach ($timetables as $timetable) {
            $this->seedLayoutForTimetable($timetable);
        }

        $this->applyEdition35Day1Adjustments();
    }

    /**
     * 第35回1日目（2027-10-10）図面の個別調整を冪等に適用する（2日目複製後に実行）
     */
    private function applyEdition35Day1Adjustments(): void
    {
        $timetable = Timetable::whereDate('target_date', '2027-10-10')->first();
        if ($timetable === null) {
            return;
        }

        $map = LayoutMap::where('timetable_id', $timetable->id)->first();
        if ($map === null) {
            return;
        }

        LayoutItem::where('layout_map_id', $map->id)
            ->where('code', 'W-01')
            ->update(['booth_type' => 'open_stall']);

        LayoutItem::where('layout_map_id', $map->id)
            ->where('code', 'TOILET-01')
            ->delete();
    }

    /**
     * 特定のタイムテーブルに対する現場配置計画データを投入
     */
    private function seedLayoutForTimetable(Timetable $timetable): void
    {
        // 既存の図面があればスキップ
        if (LayoutMap::where('timetable_id', $timetable->id)->exists()) {
            return;
        }

        // 第35回2日目（2027-10-11）は1日目（2027-10-10）の配置図面・出展者ID・使用機材を共有して複製する
        if ($timetable->target_date?->format('Y-m-d') === '2027-10-11') {
            $sourceTimetable = Timetable::where('target_date', '2027-10-10')->first();
            $sourceMap = $sourceTimetable ? LayoutMap::where('timetable_id', $sourceTimetable->id)->with('items.equipments')->first() : null;
            if ($sourceMap) {
                $clonedMap = LayoutMap::create([
                    'timetable_id' => $timetable->id,
                    'name' => $sourceMap->name,
                    'version_tag' => $sourceMap->version_tag,
                    'notes' => $sourceMap->notes,
                    'created_by' => $timetable->created_by,
                ]);
                foreach ($sourceMap->items as $srcItem) {
                    $clonedItem = LayoutItem::create([
                        'layout_map_id' => $clonedMap->id,
                        'layout_area_id' => $srcItem->layout_area_id,
                        'item_type' => $srcItem->item_type,
                        'vendor_id' => $srcItem->vendor_id,
                        'code' => $srcItem->code,
                        'name' => $srcItem->name,
                        'category' => $srcItem->category,
                        'booth_type' => $srcItem->booth_type,
                        'status' => $srcItem->status,
                        'notes' => $srcItem->notes,
                        'location_description' => $srcItem->location_description,
                        'display_order' => $srcItem->display_order,
                    ]);

                    foreach ($srcItem->equipments as $srcEquip) {
                        LayoutItemEquipment::create([
                            'layout_item_id' => $clonedItem->id,
                            'equipment_id' => $srcEquip->equipment_id,
                            'quantity' => $srcEquip->quantity,
                            'notes' => $srcEquip->notes,
                        ]);
                    }
                }

                return;
            }
        }

        // 1. 図面マスター作成
        $map = LayoutMap::create([
            'timetable_id' => $timetable->id,
            'name' => 'メイン通り商店街配置図',
            'version_tag' => '20260927版',
            'notes' => '保土ヶ谷宿場まつり 食品衛生対応 平面図（1/400 A3）に基づく現場配置計画。手洗い設備5ヵ所設置。',
            'created_by' => $timetable->created_by,
        ]);

        // 2. 会場エリアマスター参照（全運行日で共有）
        $areas = LayoutArea::all()->keyBy('name');
        $areaKitagawa = $areas->get('北川駐車場内') ?? LayoutArea::firstOrCreate(['name' => '北川駐車場内'], ['display_order' => 10, 'is_active' => true]);
        $areaSS = $areas->get('S&S前駐車場内') ?? LayoutArea::firstOrCreate(['name' => 'S&S前駐車場内'], ['display_order' => 20, 'is_active' => true]);
        $areaTax = $areas->get('税務署前駐車場内') ?? LayoutArea::firstOrCreate(['name' => '税務署前駐車場内'], ['display_order' => 30, 'is_active' => true]);
        $areaA = $areas->get('メイン通りA列（東側歩道）') ?? LayoutArea::firstOrCreate(['name' => 'メイン通りA列（東側歩道）'], ['display_order' => 40, 'is_active' => true]);
        $areaB = $areas->get('メイン通りB列（西側歩道）') ?? LayoutArea::firstOrCreate(['name' => 'メイン通りB列（西側歩道）'], ['display_order' => 50, 'is_active' => true]);

        // 3. 現場設備・インフラ（給水5ヵ所、トイレ、授乳室、救護所、本陣、待機所）
        $facilitiesData = [
            [
                'code' => 'W-01',
                'name' => '給水設備①（手洗い）',
                'type' => FacilityType::WaterSupply,
                'area_id' => $areaKitagawa->id,
                'loc_desc' => '北川駐車場内 奥',
                'status' => 'confirmed',
                'order' => 10,
            ],
            [
                'code' => 'W-02',
                'name' => '給水設備②（手洗い）',
                'type' => FacilityType::WaterSupply,
                'area_id' => $areaA->id,
                'loc_desc' => 'メイン通り南側（ヴィラソレイユ付近）',
                'status' => 'confirmed',
                'order' => 20,
            ],
            [
                'code' => 'W-03',
                'name' => '給水設備③（手洗い）',
                'type' => FacilityType::WaterSupply,
                'area_id' => $areaB->id,
                'loc_desc' => 'メイン通り中央（フローレンスパレス向かい・服部邸前）',
                'status' => 'confirmed',
                'order' => 30,
            ],
            [
                'code' => 'W-04',
                'name' => '給水設備④（手洗い）',
                'type' => FacilityType::WaterSupply,
                'area_id' => $areaB->id,
                'loc_desc' => 'メイン通り中央北（甲陽保土ヶ谷ビル/ガスト前）',
                'status' => 'confirmed',
                'order' => 40,
            ],
            [
                'code' => 'W-05',
                'name' => '給水設備⑤（手洗い）',
                'type' => FacilityType::WaterSupply,
                'area_id' => $areaB->id,
                'loc_desc' => 'メイン通り北側（丸山浴槽設備・藤巻ビル間）',
                'status' => 'confirmed',
                'order' => 50,
            ],
            [
                'code' => 'FA-01',
                'name' => '救護所',
                'type' => FacilityType::FirstAid,
                'area_id' => $areaB->id,
                'loc_desc' => 'リサイクル歌留多・作田邸間（B06-B08裏）',
                'status' => 'confirmed',
                'order' => 60,
            ],
            [
                'code' => 'HQ-01',
                'name' => '本陣・運営本部',
                'type' => FacilityType::Headquarters,
                'area_id' => $areaB->id,
                'loc_desc' => 'おもちゃのうえの向かい・本陣スペース',
                'status' => 'confirmed',
                'order' => 70,
            ],
            [
                'code' => 'HQ-02',
                'name' => '本陣・運営本部②',
                'type' => FacilityType::Headquarters,
                'area_id' => $areaB->id,
                'loc_desc' => 'おもちゃのうえの向かい・本陣スペース②',
                'status' => 'confirmed',
                'order' => 75,
            ],
            [
                'code' => 'STBY-01',
                'name' => 'スタッフ控室',
                'type' => FacilityType::StaffRoom,
                'area_id' => $areaB->id,
                'loc_desc' => '本陣裏・西村アパート付近',
                'status' => 'confirmed',
                'order' => 80,
            ],
            [
                'code' => 'TOILET-01',
                'name' => '仮設トイレ（無料）',
                'type' => FacilityType::ToiletFree,
                'area_id' => $areaKitagawa->id,
                'loc_desc' => '北川駐車場内 手前',
                'status' => 'confirmed',
                'order' => 90,
            ],
            [
                'code' => 'TOILET-02',
                'name' => '仮設トイレ（無料）',
                'type' => FacilityType::ToiletFree,
                'area_id' => $areaSS->id,
                'loc_desc' => 'S&S前駐車場内 奥',
                'status' => 'confirmed',
                'order' => 100,
            ],
            [
                'code' => 'TOILET-03',
                'name' => '公衆トイレ（有料）',
                'type' => FacilityType::ToiletPaid,
                'area_id' => $areaTax->id,
                'loc_desc' => '税務署前駐車場内 奥',
                'status' => 'confirmed',
                'order' => 110,
            ],
            [
                'code' => 'NURSE-01',
                'name' => '授乳室テント',
                'type' => FacilityType::NursingRoom,
                'area_id' => $areaSS->id,
                'loc_desc' => 'S&S前駐車場内 店舗横',
                'status' => 'confirmed',
                'order' => 120,
            ],
        ];

        $equipmentsByCode = Equipment::query()
            ->whereIn('code', [
                'hygiene_handwash',
                'rental_water_tank',
                'pipe_tent_15x2',
                'pipe_screen_3side',
                'goza_table',
                'goza_chair',
            ])
            ->get()
            ->keyBy('code');

        foreach ($facilitiesData as $f) {
            $facilityItem = LayoutItem::create([
                'layout_map_id' => $map->id,
                'layout_area_id' => $f['area_id'],
                'item_type' => LayoutItemType::Facility,
                'code' => $f['code'],
                'name' => $f['name'],
                'category' => $f['type']->value,
                'booth_type' => in_array($f['type'], [FacilityType::StaffRoom, FacilityType::FirstAid], true) ? 'partner_building' : 'tent',
                'location_description' => $f['loc_desc'],
                'status' => $f['status'],
                'display_order' => $f['order'],
            ]);

            $presetEquipments = match ($f['type']) {
                FacilityType::WaterSupply => [
                    'hygiene_handwash' => 1,
                    'rental_water_tank' => 1,
                ],
                FacilityType::Headquarters => [
                    'pipe_tent_15x2' => 1,
                    'goza_table' => 2,
                    'goza_chair' => 6,
                ],
                FacilityType::NursingRoom => [
                    'pipe_tent_15x2' => 1,
                    'pipe_screen_3side' => 1,
                    'goza_chair' => 2,
                ],
                default => [],
            };

            foreach ($presetEquipments as $eqCode => $qty) {
                $eq = $equipmentsByCode->get($eqCode);
                if ($eq === null) {
                    continue;
                }

                LayoutItemEquipment::create([
                    'layout_item_id' => $facilityItem->id,
                    'equipment_id' => $eq->id,
                    'quantity' => $qty,
                    'notes' => null,
                ]);
            }
        }

        // 4. 特設・企業ブース（出店者マスター未紐付の枠として作成）
        // 北川駐車場（キッチンカー）
        $kitchenCars = [
            ['code' => 'KC-01', 'name' => 'ハングリータイガー', 'items' => 'ハンバーグ・特製弁当'],
            ['code' => 'KC-02', 'name' => '横浜屋', 'items' => '横浜ラーメン・餃子'],
            ['code' => 'KC-03', 'name' => '水浅青果 (生搾りジュース)', 'items' => 'フレッシュフルーツジュース・生搾りドリンク'],
            ['code' => 'KC-04', 'name' => '牽引車カフェ', 'items' => 'カフェラテ・焼き菓子'],
        ];
        foreach ($kitchenCars as $idx => $kc) {
            LayoutItem::create([
                'layout_map_id' => $map->id,
                'layout_area_id' => $areaKitagawa->id,
                'item_type' => LayoutItemType::Booth,
                'vendor_id' => null,
                'code' => $kc['code'],
                'name' => $kc['name'],
                'category' => BoothCategory::CorporateBooth->value,
                'booth_type' => 'kitchen_car',
                'status' => 'confirmed',
                'notes' => $kc['items'],
                'location_description' => '北川駐車場内',
                'display_order' => 100 + $idx,
            ]);
        }

        // S&S前駐車場（体験・企業ブース）
        $ssBooths = [
            ['code' => 'SS-01', 'name' => 'ミニバス体験スペース', 'category' => BoothCategory::SpecialEvent, 'items' => 'フリースロー体験コーナー'],
            ['code' => 'SS-02', 'name' => '横浜エデンの園', 'category' => BoothCategory::CorporateBooth, 'items' => '福祉施設PR・オリジナルグッズ配布'],
            ['code' => 'SS-03', 'name' => 'S&Sブース', 'category' => BoothCategory::CorporateBooth, 'items' => '地域協賛企業PR・抽選会'],
        ];
        foreach ($ssBooths as $idx => $sb) {
            LayoutItem::create([
                'layout_map_id' => $map->id,
                'layout_area_id' => $areaSS->id,
                'item_type' => LayoutItemType::Booth,
                'vendor_id' => null,
                'code' => $sb['code'],
                'name' => $sb['name'],
                'category' => $sb['category']->value,
                'booth_type' => 'tent',
                'status' => 'confirmed',
                'notes' => $sb['items'],
                'location_description' => 'S&S前駐車場内',
                'display_order' => 200 + $idx,
            ]);
        }

        // 税務署前駐車場（特設ブース）
        $taxBooths = [
            ['code' => 'TAX-01', 'name' => '防犯啓発ブース', 'category' => BoothCategory::SpecialEvent],
            ['code' => 'TAX-02', 'name' => '税理士会 無料相談', 'category' => BoothCategory::SpecialEvent],
            ['code' => 'TAX-03', 'name' => '白バイ・パトカー展示', 'category' => BoothCategory::SpecialEvent],
            ['code' => 'TAX-04', 'name' => 'フェイスペイントコーナー', 'category' => BoothCategory::SpecialEvent],
            ['code' => 'TAX-05', 'name' => '保土ヶ谷宿 歴史展示①', 'category' => BoothCategory::SpecialEvent],
            ['code' => 'TAX-06', 'name' => '保土ヶ谷宿 歴史展示②', 'category' => BoothCategory::SpecialEvent],
        ];
        foreach ($taxBooths as $idx => $tb) {
            LayoutItem::create([
                'layout_map_id' => $map->id,
                'layout_area_id' => $areaTax->id,
                'item_type' => LayoutItemType::Booth,
                'vendor_id' => null,
                'code' => $tb['code'],
                'name' => $tb['name'],
                'category' => $tb['category']->value,
                'booth_type' => 'tent',
                'status' => 'confirmed',
                'location_description' => '税務署前駐車場内',
                'display_order' => 300 + $idx,
            ]);
        }

        // 5. ござ市 メイン通りコマ割り（A01〜A51, B01〜B30）
        // 図面の赤枠（調理）指定コマ
        $cookingA = [4, 5, 6, 9, 11, 12, 13, 14, 15, 16, 17, 19, 26, 27, 30, 31, 32, 34, 35, 36, 37, 38, 41, 43, 44, 45, 46, 48, 50, 51];
        $cookingB = [5, 6, 7, 9, 10, 14, 15, 22, 27];

        // ランドマーク・店舗マップ（目安）
        $landmarkA = [
            1 => '家本ビル/マイバスケット前',
            2 => 'ストークマンション前',
            3 => 'ヴィラソレイユ前',
            4 => '川むら前',
            5 => 'もんじゃ衛門前',
            8 => '保土ヶ谷税務署前',
            10 => '一戸建前',
            12 => 'Paraca駐車場前',
            15 => '佐野靴店前',
            18 => 'ないとうふとん店前',
            20 => 'かたびらスペースしばた前',
            21 => '斎藤邸前',
            23 => 'アパート前',
            25 => 'メガネのサイグサ前',
            30 => '堀江マンション前',
            35 => 'フローレンスパレス前',
            39 => '国際会館前',
            41 => 'ふとん池田屋前',
            42 => 'おもちゃのうえの前',
            46 => '甲陽ビル(ガスト)前',
            50 => '丸山浴槽設備前',
            51 => '北川ビル前',
        ];

        $landmarkB = [
            1 => 'ナイスアーバン前',
            2 => 'セブンイレブン前',
            3 => 'モンテグリシーヌ前',
            6 => '作田邸前',
            8 => 'リサイクル歌留多前',
            9 => 'パーセク三宅前',
            11 => '帷子珈琲前',
            12 => 'アパート前',
            14 => '金子クリーニング前',
            16 => 'タカオ前',
            17 => 'NUCパーキング前',
            18 => '北川製粉所前',
            20 => 'ライオンズマンション前',
            23 => 'ウチコシナカムラ前',
            26 => 'はっこうショップ前',
            27 => 'ホワイト急便前',
            30 => 'わいず前',
        ];

        // A列 (A01〜A51) — 空きコマ枠として生成
        for ($i = 1; $i <= 51; $i++) {
            $code = 'A'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $isCooking = in_array($i, $cookingA, true);
            $category = $isCooking ? BoothCategory::GozaOutdoorCooking : BoothCategory::GozaCookedFood;
            $landmark = $landmarkA[$i] ?? null;

            LayoutItem::create([
                'layout_map_id' => $map->id,
                'layout_area_id' => $areaA->id,
                'item_type' => LayoutItemType::Booth,
                'vendor_id' => null,
                'code' => $code,
                'name' => null,
                'category' => $category->value,
                'booth_type' => 'tent',
                'status' => 'confirmed',
                'notes' => null,
                'location_description' => $landmark,
                'display_order' => 1000 + $i,
            ]);
        }

        // B列 (B01〜B30) — 空きコマ枠として生成
        for ($i = 1; $i <= 30; $i++) {
            $code = 'B'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $isCooking = in_array($i, $cookingB, true);
            $category = $isCooking ? BoothCategory::GozaOutdoorCooking : BoothCategory::GozaCookedFood;
            $landmark = $landmarkB[$i] ?? null;

            LayoutItem::create([
                'layout_map_id' => $map->id,
                'layout_area_id' => $areaB->id,
                'item_type' => LayoutItemType::Booth,
                'vendor_id' => null,
                'code' => $code,
                'name' => null,
                'category' => $category->value,
                'booth_type' => 'tent',
                'status' => 'confirmed',
                'notes' => null,
                'location_description' => $landmark,
                'display_order' => 2000 + $i,
            ]);
        }
    }
}
