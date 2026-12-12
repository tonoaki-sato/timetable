<?php

namespace Database\Seeders;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\BoothFacilityMasterEquipment;
use App\Models\Equipment;
use App\Models\Timetable;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

class BoothFacilityMasterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(AreaSeeder::class);

        $timetables = Timetable::all();
        if ($timetables->isEmpty()) {
            return;
        }

        foreach ($timetables as $timetable) {
            $this->seedMastersForTimetable($timetable);
        }

        $this->applyEdition34Day1Adjustments();
        $this->applyEdition35Day1Adjustments();
    }

    /**
     * 第34回1日目（2026-10-11）の特設団体・ブース配置・使用機材を冪等に適用する
     */
    private function applyEdition34Day1Adjustments(): void
    {
        $timetable = Timetable::whereDate('target_date', '2026-10-11')->first();
        if ($timetable === null) {
            return;
        }

        $specialVendors = [
            ['name' => '保土ケ谷警察署', 'name_kana' => 'ホドガヤケイサツショ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => 'リリーズ・西', 'name_kana' => 'リリーズニシ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => '横浜市交通局', 'name_kana' => 'ヨコハマシコウツウキョク', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => '聖隷横浜病院', 'name_kana' => 'セイレイヨコハマビョウイン', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => '横浜エデンの園', 'name_kana' => 'ヨコハマエデンノソノ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => '帷子町二丁目自治会', 'name_kana' => 'カタビラチョウニチョウメジチカイ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => 'ぎんがむら', 'name_kana' => 'ギンガムラ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => 'わんぱくパーク', 'name_kana' => 'ワンパクパーク', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => 'ポケットポケット', 'name_kana' => 'ポケットポケット', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => 'たしろ保育室', 'name_kana' => 'タシロホイクシツ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => 'スポーツ愛好会', 'name_kana' => 'スポーツアイコウカイ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => 'がやっこハムクラブ', 'name_kana' => 'ガヤッコハムクラブ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => 'にしく名・達の会', 'name_kana' => 'ニシクメイタツノカイ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => '保土ケ谷区歯科医師会', 'name_kana' => 'ホドガヤクシカイシカイ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => 'ニャトワン上星川', 'name_kana' => 'ニャトワンカミホシカワ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => '保土ケ谷区こども会', 'name_kana' => 'ホドガヤクコドモカイ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => '保土ヶ谷小学校', 'name_kana' => 'ホドガヤショウガッコウ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => '保土ヶ谷消防署', 'name_kana' => 'ホドガヤショウボウショ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
            ['name' => '実行委員会', 'name_kana' => 'ジッコウイインカイ', 'member_type' => 'general', 'is_roadside' => false, 'contact_method' => 'email', 'is_watchlisted' => false],
        ];

        $vendorsByName = [];
        foreach ($specialVendors as $vendorData) {
            $vendorsByName[$vendorData['name']] = Vendor::updateOrCreate(
                ['name' => $vendorData['name']],
                [
                    'name_kana' => $vendorData['name_kana'],
                    'member_type' => $vendorData['member_type'],
                    'is_roadside' => $vendorData['is_roadside'],
                    'roadside_landmark' => null,
                    'contact_person' => null,
                    'contact' => null,
                    'email' => null,
                    'contact_method' => $vendorData['contact_method'],
                    'address' => null,
                    'is_watchlisted' => $vendorData['is_watchlisted'],
                    'notes' => null,
                ]
            );
        }

        // 削除対象7件（トイレ・授乳室・A02/A29/A30）
        $deleteCodes = ['TOILET-01', 'TOILET-02', 'TOILET-03', 'NURSE-01', 'A02', 'A29', 'A30'];
        $deleteMasterIds = BoothFacilityMaster::where('timetable_id', $timetable->id)
            ->whereIn('code', $deleteCodes)
            ->pluck('id');
        if ($deleteMasterIds->isNotEmpty()) {
            BoothFacilityMasterEquipment::whereIn('booth_facility_master_id', $deleteMasterIds)->delete();
            BoothFacilityMaster::whereIn('id', $deleteMasterIds)->delete();
        }

        $areasByName = Area::all()->keyBy('name');

        // 変更19件 + 追加17件
        $masterUpdates = [
            'HQ-01' => [
                'area_name' => 'メイン通りB列（西側歩道）',
                'name' => '本陣',
                'category' => 'headquarters',
                'booth_type' => 'pipe_tent',
                'vendor_name' => null,
                'location_description' => 'S&S駐車場前',
                'notes' => null,
            ],
            'HQ-02' => [
                'area_name' => 'メイン通りB列（西側歩道）',
                'name' => '本陣',
                'category' => 'headquarters',
                'booth_type' => 'pipe_tent',
                'vendor_name' => null,
                'location_description' => 'S&S駐車場前',
                'notes' => null,
            ],
            'STBY-02' => [
                'area_name' => 'S&S前駐車場内',
                'name' => '交通局控室',
                'category' => 'special_event',
                'booth_type' => 'pipe_tent',
                'vendor_name' => '横浜市交通局',
                'location_description' => 'S&S前駐車場内（ミニバス体験スペース横）',
                'notes' => null,
            ],
            'GARBAGE-01' => [
                'area_name' => null,
                'name' => 'ごみ集積場',
                'category' => 'garbage_station',
                'booth_type' => 'free_area',
                'vendor_name' => null,
                'location_description' => '北川製粉所倉庫横',
                'notes' => null,
            ],
            'KC-02' => [
                'area_name' => '北川駐車場内',
                'name' => '横浜屋',
                'category' => 'corporate_booth',
                'booth_type' => 'pipe_tent',
                'vendor_name' => null,
                'location_description' => '北川駐車場内',
                'notes' => 'ドリンク販売',
            ],
            'KC-03' => [
                'area_name' => '北川駐車場内',
                'name' => '水浅青果',
                'category' => 'corporate_booth',
                'booth_type' => 'kitchen_car',
                'vendor_name' => null,
                'location_description' => '北川駐車場内',
                'notes' => 'フレッシュフルーツジュース・生搾りドリンク',
            ],
            'SS-01' => [
                'area_name' => 'S&S前駐車場内',
                'name' => 'ミニバス体験',
                'category' => 'special_event',
                'booth_type' => 'free_area',
                'vendor_name' => '横浜市交通局',
                'location_description' => 'S&S前駐車場内',
                'notes' => 'フリースロー体験コーナー',
            ],
            'SS-02' => [
                'area_name' => '税務署前駐車場内',
                'name' => '健康相談窓口',
                'category' => 'corporate_booth',
                'booth_type' => 'tent',
                'vendor_name' => '横浜エデンの園',
                'location_description' => 'S&S前駐車場内',
                'notes' => '福祉施設PR・オリジナルグッズ配布',
            ],
            'SS-03' => [
                'area_name' => 'S&S建屋内',
                'name' => 'S&Sブース',
                'category' => 'corporate_booth',
                'booth_type' => 'tent',
                'vendor_name' => null,
                'location_description' => 'S&S前駐車場内',
                'notes' => '地域協賛企業PR・抽選会',
            ],
            'TAX-01' => [
                'area_name' => '税務署前駐車場内',
                'name' => '防犯コーナー',
                'category' => 'special_event',
                'booth_type' => 'tent',
                'vendor_name' => '保土ケ谷警察署',
                'location_description' => '税務署前駐車場内',
                'notes' => null,
            ],
            'TAX-02' => [
                'area_name' => '税務署前駐車場内',
                'name' => '税理士会 無料相談',
                'category' => 'corporate_booth',
                'booth_type' => 'tent',
                'vendor_name' => null,
                'location_description' => '税務署前駐車場内',
                'notes' => null,
            ],
            'TAX-04' => [
                'area_name' => 'S&S前駐車場内',
                'name' => 'フェイスペイント',
                'category' => 'special_event',
                'booth_type' => 'tent',
                'vendor_name' => 'リリーズ・西',
                'location_description' => '税務署前駐車場内',
                'notes' => null,
            ],
            'TAX-05' => [
                'area_name' => 'S&S建屋内',
                'name' => '保土ヶ谷宿 歴史展示①',
                'category' => 'special_event',
                'booth_type' => 'free_area',
                'vendor_name' => null,
                'location_description' => '税務署前駐車場内',
                'notes' => null,
            ],
            'TAX-06' => [
                'area_name' => 'S&S前駐車場内',
                'name' => '保土ヶ谷宿 歴史展示②',
                'category' => 'special_event',
                'booth_type' => 'tent',
                'vendor_name' => null,
                'location_description' => '税務署前駐車場内',
                'notes' => null,
            ],
            'SP-01' => [
                'area_name' => '税務署前駐車場内',
                'name' => '健康相談窓口',
                'category' => 'corporate_booth',
                'booth_type' => 'pipe_tent',
                'vendor_name' => '聖隷横浜病院',
                'location_description' => '税務署前駐車場内',
                'notes' => null,
            ],
            'SP-02' => [
                'area_name' => '北川駐車場内',
                'name' => '寺井ブース',
                'category' => 'corporate_booth',
                'booth_type' => 'pipe_tent',
                'vendor_name' => null,
                'location_description' => '北川駐車場入口付近',
                'notes' => 'たこ焼き',
            ],
            'SP-03' => [
                'area_name' => '税務署ステージ',
                'name' => 'PAブース',
                'category' => 'special_direct',
                'booth_type' => 'pipe_tent',
                'vendor_name' => null,
                'location_description' => '税務署前広場付近',
                'notes' => null,
            ],
            'SP-04' => [
                'area_name' => 'メイン通りB列（西側歩道）',
                'name' => '猿回し',
                'category' => 'special_event',
                'booth_type' => 'free_area',
                'vendor_name' => null,
                'location_description' => '北川製粉所倉庫横',
                'notes' => null,
            ],
            'KC-04' => [
                'area_name' => '北川駐車場内',
                'name' => 'フードコート',
                'category' => 'special_direct',
                'booth_type' => 'open_stall',
                'vendor_name' => '実行委員会',
                'location_description' => null,
                'notes' => null,
            ],
            'KC-05' => [
                'area_name' => null,
                'name' => '帷子茶屋',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => '帷子町二丁目自治会',
                'location_description' => null,
                'notes' => null,
            ],
            'A52' => [
                'area_name' => 'メイン通りA列（東側歩道）',
                'name' => '保ドック',
                'category' => 'special_direct',
                'booth_type' => 'partner_building',
                'vendor_name' => '実行委員会',
                'location_description' => null,
                'notes' => null,
            ],
            'SP-05' => [
                'area_name' => 'キッズ村',
                'name' => 'ぎんがむら',
                'category' => 'special_event',
                'booth_type' => 'tent',
                'vendor_name' => 'ぎんがむら',
                'location_description' => null,
                'notes' => 'おたのしみさかなつり',
            ],
            'KC-06' => [
                'area_name' => null,
                'name' => 'わんぱくパーク',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => 'わんぱくパーク',
                'location_description' => null,
                'notes' => 'ベーゴマ・中国ゴマなど',
            ],
            'SP-06' => [
                'area_name' => 'キッズ村',
                'name' => 'ポケットポケット',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => 'ポケットポケット',
                'location_description' => null,
                'notes' => '手芸コーナー',
            ],
            'SP-07' => [
                'area_name' => 'キッズ村',
                'name' => 'たしろ保育室',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => 'たしろ保育室',
                'location_description' => null,
                'notes' => 'ビー玉転がし',
            ],
            'SP-08' => [
                'area_name' => 'キッズ村',
                'name' => 'スポーツ愛好会',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => 'スポーツ愛好会',
                'location_description' => null,
                'notes' => 'けん玉・風船',
            ],
            'SP-09' => [
                'area_name' => 'キッズ村',
                'name' => 'がやっこハムクラブ',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => 'がやっこハムクラブ',
                'location_description' => null,
                'notes' => 'アマチュア無線体験会',
            ],
            'SP-10' => [
                'area_name' => 'キッズ村',
                'name' => 'にしく名・達の会',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => 'にしく名・達の会',
                'location_description' => null,
                'notes' => 'バルーンアート',
            ],
            'SP-11' => [
                'area_name' => 'キッズ村',
                'name' => '保土ケ谷区歯科医師会',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => '保土ケ谷区歯科医師会',
                'location_description' => null,
                'notes' => 'ＰＲブース',
            ],
            'SP-12' => [
                'area_name' => 'キッズ村',
                'name' => 'ニャトワン上星川',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => 'ニャトワン上星川',
                'location_description' => null,
                'notes' => '手作り体験',
            ],
            'SP-13' => [
                'area_name' => 'キッズ村',
                'name' => '保土ケ谷区子ども会',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => '保土ケ谷区こども会',
                'location_description' => null,
                'notes' => 'わたがし',
            ],
            'SP-14' => [
                'area_name' => 'キッズ村',
                'name' => '保土ケ谷小学校',
                'category' => 'special_event',
                'booth_type' => 'tent',
                'vendor_name' => '保土ヶ谷小学校',
                'location_description' => null,
                'notes' => '盛り上げ隊',
            ],
            'SP-15' => [
                'area_name' => 'キッズ村',
                'name' => '保土ケ谷小学校',
                'category' => 'special_event',
                'booth_type' => 'tent',
                'vendor_name' => '保土ヶ谷小学校',
                'location_description' => null,
                'notes' => 'けん玉チーム',
            ],
            'SP-16' => [
                'area_name' => 'キッズ村',
                'name' => '保土ケ谷消防署',
                'category' => 'special_event',
                'booth_type' => 'tent',
                'vendor_name' => '保土ヶ谷消防署',
                'location_description' => null,
                'notes' => '消防車両展示他',
            ],
            'SP-17' => [
                'area_name' => 'キッズ村',
                'name' => '村役場',
                'category' => 'special_direct',
                'booth_type' => 'tent',
                'vendor_name' => '実行委員会',
                'location_description' => null,
                'notes' => null,
            ],
            'SP-18' => [
                'area_name' => 'キッズ村',
                'name' => '多目的テント',
                'category' => 'special_direct',
                'booth_type' => 'tent',
                'vendor_name' => '実行委員会',
                'location_description' => null,
                'notes' => null,
            ],
        ];

        foreach ($masterUpdates as $code => $attrs) {
            $areaId = $attrs['area_name'] !== null ? $areasByName->get($attrs['area_name'])?->id : null;
            $vendorId = $attrs['vendor_name'] !== null ? ($vendorsByName[$attrs['vendor_name']] ?? null)?->id : null;

            BoothFacilityMaster::updateOrCreate(
                [
                    'timetable_id' => $timetable->id,
                    'code' => $code,
                ],
                [
                    'area_id' => $areaId,
                    'name' => $attrs['name'],
                    'category' => $attrs['category'],
                    'booth_type' => $attrs['booth_type'],
                    'vendor_id' => $vendorId,
                    'location_description' => $attrs['location_description'],
                    'notes' => $attrs['notes'],
                ]
            );
        }

        // 使用機材の宣言的同期（26マスター分、W-01〜W-05 はプリセット維持）
        $equipmentPresets = [
            'HQ-03' => ['pipe_tent_15x2' => 1, 'goza_table' => 2, 'goza_chair' => 6, 'pipe_screen_3side' => 1, 'rental_weight_20kg' => 4],
            'SP-03' => ['pipe_tent_15x2' => 1, 'pipe_screen_3side' => 1, 'pipe_screen_1side' => 1, 'rental_weight_20kg' => 4, 'goza_table' => 4, 'goza_chair' => 12],
            'TAX-01' => ['pipe_tent_15x2' => 1, 'rental_weight_20kg' => 4, 'goza_table' => 3, 'goza_chair' => 6],
            'TAX-04' => ['pipe_tent_15x2' => 1, 'rental_weight_20kg' => 4, 'goza_table' => 2, 'goza_chair' => 6],
            'STBY-02' => ['pipe_tent_15x2' => 1, 'pipe_screen_3side' => 1, 'rental_weight_20kg' => 4, 'goza_table' => 2, 'goza_chair' => 6],
            'SS-02' => ['pipe_tent_15x2' => 1, 'pipe_screen_3side' => 1, 'pipe_screen_1side' => 1, 'rental_weight_20kg' => 4, 'goza_table' => 2, 'goza_chair' => 4],
            'KC-01' => ['pipe_tent_15x2' => 1, 'pipe_screen_3side' => 1, 'rental_weight_20kg' => 4, 'goza_table' => 2, 'goza_chair' => 4],
            'KC-02' => ['pipe_tent_15x2' => 1, 'pipe_screen_3side' => 1, 'rental_weight_20kg' => 4, 'goza_table' => 2, 'goza_chair' => 4],
            'SP-02' => ['pipe_tent_15x2' => 1, 'pipe_screen_3side' => 1, 'rental_weight_20kg' => 4, 'goza_table' => 2, 'goza_chair' => 4],
            'KC-04' => ['goza_table' => 8, 'goza_chair' => 48],
            'KC-03' => ['goza_table' => 2, 'goza_chair' => 4, 'rental_generator' => 1],
            'SP-01' => ['pipe_tent_15x2' => 1, 'pipe_screen_3side' => 1, 'pipe_screen_1side' => 1, 'rental_weight_20kg' => 4, 'goza_table' => 2, 'goza_chair' => 4, 'rental_generator' => 1],
            'KC-05' => ['goza_table' => 4, 'goza_chair' => 10],
            'A52' => ['goza_table' => 4, 'goza_chair' => 4, 'rental_shaved_ice' => 1],
            'SP-05' => ['pipe_tent_15x2' => 3, 'rental_weight_20kg' => 12, 'goza_table' => 15, 'goza_chair' => 10],
            'SP-06' => ['pipe_tent_15x2' => 1, 'rental_weight_20kg' => 4, 'goza_table' => 4, 'goza_chair' => 5],
            'SP-07' => ['goza_table' => 3, 'goza_chair' => 2, 'rental_low_table' => 1],
            'SP-11' => ['rental_stake_rope' => 4],
            'SP-14' => ['pipe_tent_15x2' => 2, 'rental_stake_rope' => 8, 'goza_table' => 4, 'goza_chair' => 8],
            'SP-15' => ['pipe_tent_15x2' => 1, 'rental_stake_rope' => 4, 'goza_table' => 3, 'goza_chair' => 8],
            'SP-16' => ['pipe_tent_15x2' => 2, 'rental_weight_20kg' => 8, 'goza_table' => 2, 'goza_chair' => 4],
            'SP-17' => ['pipe_tent_15x2' => 1, 'rental_stake_rope' => 4, 'rental_hammer' => 1, 'goza_table' => 2, 'goza_chair' => 4, 'rental_cord_reel' => 5, 'rental_dustbox' => 6, 'rental_plastik' => 3],
            'SP-18' => ['pipe_tent_15x2' => 1, 'pipe_screen_3side' => 1, 'pipe_screen_1side' => 1, 'goza_table' => 1, 'goza_chair' => 4],
            'HQ-01' => ['pipe_tent_1x15' => 1, 'goza_table' => 1, 'goza_chair' => 2, 'pipe_screen_3side' => 1, 'rental_weight_20kg' => 4],
            'HQ-02' => ['pipe_tent_1x15' => 1, 'goza_table' => 1, 'goza_chair' => 2, 'pipe_screen_3side' => 1, 'rental_weight_20kg' => 4],
            'GARBAGE-01' => ['rental_dustbox' => 30, 'blue_sheet' => 2],
        ];

        $equipmentsByCode = Equipment::all()->keyBy('code');
        $mastersByCode = BoothFacilityMaster::where('timetable_id', $timetable->id)
            ->whereIn('code', array_keys($equipmentPresets))
            ->get()
            ->keyBy('code');

        foreach ($equipmentPresets as $masterCode => $preset) {
            $master = $mastersByCode->get($masterCode);
            if ($master === null) {
                continue;
            }

            $desiredEquipmentIds = [];
            foreach ($preset as $eqCode => $qty) {
                $eq = $equipmentsByCode->get($eqCode);
                if ($eq === null) {
                    continue;
                }

                $desiredEquipmentIds[] = $eq->id;
                BoothFacilityMasterEquipment::updateOrCreate(
                    [
                        'booth_facility_master_id' => $master->id,
                        'equipment_id' => $eq->id,
                    ],
                    [
                        'quantity' => $qty,
                        'notes' => null,
                    ]
                );
            }

            BoothFacilityMasterEquipment::where('booth_facility_master_id', $master->id)
                ->when($desiredEquipmentIds !== [], fn ($q) => $q->whereNotIn('equipment_id', $desiredEquipmentIds))
                ->delete();
        }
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

        BoothFacilityMaster::where('timetable_id', $timetable->id)
            ->where('code', 'W-01')
            ->update(['booth_type' => BoothType::OpenStall->value]);

        BoothFacilityMaster::where('timetable_id', $timetable->id)
            ->where('code', 'TOILET-01')
            ->delete();
    }

    /**
     * 特定のタイムテーブルに対するブース・設備マスターデータを投入
     */
    private function seedMastersForTimetable(Timetable $timetable): void
    {
        if (BoothFacilityMaster::where('timetable_id', $timetable->id)->exists()) {
            return;
        }

        // 第35回2日目（2027-10-11）は1日目（2027-10-10）のマスター・使用機材を複製する
        if ($timetable->target_date?->format('Y-m-d') === '2027-10-11') {
            $sourceTimetable = Timetable::where('target_date', '2027-10-10')->first();
            $sourceMasters = $sourceTimetable
                ? BoothFacilityMaster::where('timetable_id', $sourceTimetable->id)->with('equipments')->get()
                : collect();

            if ($sourceMasters->isNotEmpty()) {
                foreach ($sourceMasters as $src) {
                    $cloned = BoothFacilityMaster::create([
                        'timetable_id' => $timetable->id,
                        'area_id' => $src->area_id,
                        'code' => $src->code,
                        'name' => $src->name,
                        'category' => $src->category,
                        'booth_type' => $src->booth_type,
                        'vendor_id' => $src->vendor_id,
                        'location_description' => $src->location_description,
                        'notes' => $src->notes,
                    ]);

                    foreach ($src->equipments as $srcEquip) {
                        BoothFacilityMasterEquipment::create([
                            'booth_facility_master_id' => $cloned->id,
                            'equipment_id' => $srcEquip->equipment_id,
                            'quantity' => $srcEquip->quantity,
                            'notes' => $srcEquip->notes,
                        ]);
                    }
                }

                return;
            }
        }

        $areas = Area::all()->keyBy('name');
        $areaKitagawa = $areas->get('北川駐車場内') ?? Area::firstOrCreate(['name' => '北川駐車場内'], ['display_order' => 10, 'is_active' => true]);
        $areaSS = $areas->get('S&S前駐車場内') ?? Area::firstOrCreate(['name' => 'S&S前駐車場内'], ['display_order' => 20, 'is_active' => true]);
        $areaTax = $areas->get('税務署前駐車場内') ?? Area::firstOrCreate(['name' => '税務署前駐車場内'], ['display_order' => 30, 'is_active' => true]);
        $areaA = $areas->get('メイン通りA列（東側歩道）') ?? Area::firstOrCreate(['name' => 'メイン通りA列（東側歩道）'], ['display_order' => 40, 'is_active' => true]);
        $areaB = $areas->get('メイン通りB列（西側歩道）') ?? Area::firstOrCreate(['name' => 'メイン通りB列（西側歩道）'], ['display_order' => 50, 'is_active' => true]);

        // 1. 現場設備・インフラ（給水5ヵ所、トイレ3、授乳室1、救護所1、本陣3、待機所2、ごみ集積場1 = 16件）
        $facilitiesData = [
            [
                'code' => 'W-01',
                'name' => '給水設備①（手洗い）',
                'category' => BoothFacilityCategory::WaterSupply,
                'area_id' => $areaKitagawa->id,
                'loc_desc' => '北川駐車場内 奥',
                'booth_type' => BoothType::Tent->value,
            ],
            [
                'code' => 'W-02',
                'name' => '給水設備②（手洗い）',
                'category' => BoothFacilityCategory::WaterSupply,
                'area_id' => $areaA->id,
                'loc_desc' => 'メイン通り南側（ヴィラソレイユ付近）',
                'booth_type' => BoothType::Tent->value,
            ],
            [
                'code' => 'W-03',
                'name' => '給水設備③（手洗い）',
                'category' => BoothFacilityCategory::WaterSupply,
                'area_id' => $areaB->id,
                'loc_desc' => 'メイン通り中央（フローレンスパレス向かい・服部邸前）',
                'booth_type' => BoothType::Tent->value,
            ],
            [
                'code' => 'W-04',
                'name' => '給水設備④（手洗い）',
                'category' => BoothFacilityCategory::WaterSupply,
                'area_id' => $areaB->id,
                'loc_desc' => 'メイン通り中央北（甲陽保土ヶ谷ビル/ガスト前）',
                'booth_type' => BoothType::Tent->value,
            ],
            [
                'code' => 'W-05',
                'name' => '給水設備⑤（手洗い）',
                'category' => BoothFacilityCategory::WaterSupply,
                'area_id' => $areaB->id,
                'loc_desc' => 'メイン通り北側（丸山浴槽設備・藤巻ビル間）',
                'booth_type' => BoothType::Tent->value,
            ],
            [
                'code' => 'FA-01',
                'name' => '救護所',
                'category' => BoothFacilityCategory::FirstAid,
                'area_id' => $areaTax->id,
                'loc_desc' => '税務署前駐車場内',
                'booth_type' => BoothType::PartnerBuilding->value,
            ],
            [
                'code' => 'HQ-01',
                'name' => '本陣・運営本部',
                'category' => BoothFacilityCategory::Headquarters,
                'area_id' => $areaB->id,
                'loc_desc' => 'おもちゃのうえの向かい・本陣スペース',
                'booth_type' => BoothType::Tent->value,
            ],
            [
                'code' => 'HQ-02',
                'name' => '本陣・運営本部②',
                'category' => BoothFacilityCategory::Headquarters,
                'area_id' => $areaB->id,
                'loc_desc' => 'おもちゃのうえの向かい・本陣スペース②',
                'booth_type' => BoothType::Tent->value,
            ],
            [
                'code' => 'HQ-03',
                'name' => '本陣詰所',
                'category' => BoothFacilityCategory::Headquarters,
                'area_id' => $areaSS->id,
                'loc_desc' => 'S&S前駐車場内',
                'booth_type' => BoothType::PipeTent->value,
            ],
            [
                'code' => 'STBY-01',
                'name' => 'スタッフ控室',
                'category' => BoothFacilityCategory::StaffRoom,
                'area_id' => $areaB->id,
                'loc_desc' => '本陣裏・西村アパート付近',
                'booth_type' => BoothType::PartnerBuilding->value,
            ],
            [
                'code' => 'STBY-02',
                'name' => '交通局控室',
                'category' => BoothFacilityCategory::StaffRoom,
                'area_id' => $areaSS->id,
                'loc_desc' => 'S&S前駐車場内（ミニバス体験スペース横）',
                'booth_type' => BoothType::PipeTent->value,
            ],
            [
                'code' => 'TOILET-01',
                'name' => '仮設トイレ（無料）',
                'category' => BoothFacilityCategory::ToiletFree,
                'area_id' => $areaKitagawa->id,
                'loc_desc' => '北川駐車場内 手前',
                'booth_type' => BoothType::Tent->value,
            ],
            [
                'code' => 'TOILET-02',
                'name' => '仮設トイレ（無料）',
                'category' => BoothFacilityCategory::ToiletFree,
                'area_id' => $areaSS->id,
                'loc_desc' => 'S&S前駐車場内 奥',
                'booth_type' => BoothType::Tent->value,
            ],
            [
                'code' => 'TOILET-03',
                'name' => '公衆トイレ（有料）',
                'category' => BoothFacilityCategory::ToiletPaid,
                'area_id' => $areaTax->id,
                'loc_desc' => '税務署前駐車場内 奥',
                'booth_type' => BoothType::Tent->value,
            ],
            [
                'code' => 'NURSE-01',
                'name' => '授乳室テント',
                'category' => BoothFacilityCategory::NursingRoom,
                'area_id' => $areaSS->id,
                'loc_desc' => 'S&S前駐車場内 店舗横',
                'booth_type' => BoothType::Tent->value,
            ],
            [
                'code' => 'GARBAGE-01',
                'name' => 'ごみ集積場',
                'category' => BoothFacilityCategory::GarbageStation,
                'area_id' => $areaSS->id,
                'loc_desc' => 'S&S前駐車場内 手前',
                'booth_type' => BoothType::FreeArea->value,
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
            $facility = BoothFacilityMaster::create([
                'timetable_id' => $timetable->id,
                'area_id' => $f['area_id'],
                'code' => $f['code'],
                'name' => $f['name'],
                'category' => $f['category']->value,
                'booth_type' => $f['booth_type'],
                'location_description' => $f['loc_desc'],
            ]);

            $presetEquipments = match ($f['category']) {
                BoothFacilityCategory::WaterSupply => [
                    'hygiene_handwash' => 1,
                    'rental_water_tank' => 1,
                ],
                BoothFacilityCategory::Headquarters => [
                    'pipe_tent_15x2' => 1,
                    'goza_table' => 2,
                    'goza_chair' => 6,
                ],
                BoothFacilityCategory::NursingRoom => [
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

                BoothFacilityMasterEquipment::create([
                    'booth_facility_master_id' => $facility->id,
                    'equipment_id' => $eq->id,
                    'quantity' => $qty,
                    'notes' => null,
                ]);
            }
        }

        // 2. 特設・企業ブース
        // 北川駐車場（キッチンカー）
        $kitchenCars = [
            ['code' => 'KC-01', 'name' => 'ハングリータイガー', 'items' => 'ハンバーグ・特製弁当'],
            ['code' => 'KC-02', 'name' => '横浜屋', 'items' => '横浜ラーメン・餃子'],
            ['code' => 'KC-03', 'name' => '水浅青果 (生搾りジュース)', 'items' => 'フレッシュフルーツジュース・生搾りドリンク'],
            ['code' => 'KC-04', 'name' => '牽引車カフェ', 'items' => 'カフェラテ・焼き菓子'],
        ];
        foreach ($kitchenCars as $kc) {
            BoothFacilityMaster::create([
                'timetable_id' => $timetable->id,
                'area_id' => $areaKitagawa->id,
                'vendor_id' => null,
                'code' => $kc['code'],
                'name' => $kc['name'],
                'category' => BoothFacilityCategory::CorporateBooth->value,
                'booth_type' => BoothType::KitchenCar->value,
                'notes' => $kc['items'],
                'location_description' => '北川駐車場内',
            ]);
        }

        // S&S前駐車場（体験・企業・特設ブース）
        $ssBooths = [
            ['code' => 'SS-01', 'name' => 'ミニバス体験スペース', 'category' => BoothFacilityCategory::SpecialEvent, 'booth_type' => BoothType::FreeArea->value, 'items' => 'フリースロー体験コーナー'],
            ['code' => 'SS-02', 'name' => '横浜エデンの園', 'category' => BoothFacilityCategory::CorporateBooth, 'booth_type' => BoothType::Tent->value, 'items' => '福祉施設PR・オリジナルグッズ配布'],
            ['code' => 'SS-03', 'name' => 'S&Sブース', 'category' => BoothFacilityCategory::CorporateBooth, 'booth_type' => BoothType::Tent->value, 'items' => '地域協賛企業PR・抽選会'],
        ];
        foreach ($ssBooths as $sb) {
            BoothFacilityMaster::create([
                'timetable_id' => $timetable->id,
                'area_id' => $areaSS->id,
                'vendor_id' => null,
                'code' => $sb['code'],
                'name' => $sb['name'],
                'category' => $sb['category']->value,
                'booth_type' => $sb['booth_type'],
                'notes' => $sb['items'],
                'location_description' => 'S&S前駐車場内',
            ]);
        }

        // 税務署前駐車場（特設ブース）
        $taxBooths = [
            ['code' => 'TAX-01', 'name' => '防犯啓発ブース', 'category' => BoothFacilityCategory::SpecialEvent, 'booth_type' => BoothType::Tent->value],
            ['code' => 'TAX-02', 'name' => '税理士会 無料相談', 'category' => BoothFacilityCategory::SpecialEvent, 'booth_type' => BoothType::Tent->value],
            ['code' => 'TAX-03', 'name' => '白バイ・パトカー展示', 'category' => BoothFacilityCategory::SpecialEvent, 'booth_type' => BoothType::FreeArea->value],
            ['code' => 'TAX-04', 'name' => 'フェイスペイントコーナー', 'category' => BoothFacilityCategory::SpecialEvent, 'booth_type' => BoothType::Tent->value],
            ['code' => 'TAX-05', 'name' => '保土ヶ谷宿 歴史展示①', 'category' => BoothFacilityCategory::SpecialEvent, 'booth_type' => BoothType::FreeArea->value],
            ['code' => 'TAX-06', 'name' => '保土ヶ谷宿 歴史展示②', 'category' => BoothFacilityCategory::SpecialEvent, 'booth_type' => BoothType::Tent->value],
        ];
        foreach ($taxBooths as $tb) {
            BoothFacilityMaster::create([
                'timetable_id' => $timetable->id,
                'area_id' => $areaTax->id,
                'vendor_id' => null,
                'code' => $tb['code'],
                'name' => $tb['name'],
                'category' => $tb['category']->value,
                'booth_type' => $tb['booth_type'],
                'location_description' => '税務署前駐車場内',
            ]);
        }

        // その他会場内特設・医療・イベントブース（SP-01〜SP-04）
        $specialBooths = [
            ['code' => 'SP-01', 'name' => '聖隷病院', 'category' => BoothFacilityCategory::SpecialEvent, 'booth_type' => BoothType::PipeTent->value, 'area_id' => $areaTax->id, 'loc_desc' => '税務署前駐車場内'],
            ['code' => 'SP-02', 'name' => '寺井ブース', 'category' => BoothFacilityCategory::SpecialEvent, 'booth_type' => BoothType::PipeTent->value, 'area_id' => $areaKitagawa->id, 'loc_desc' => '北川駐車場入口付近'],
            ['code' => 'SP-03', 'name' => 'PAブース', 'category' => BoothFacilityCategory::SpecialDirect, 'booth_type' => BoothType::PipeTent->value, 'area_id' => $areaTax->id, 'loc_desc' => '税務署前広場付近'],
            ['code' => 'SP-04', 'name' => '猿回し', 'category' => BoothFacilityCategory::SpecialEvent, 'booth_type' => BoothType::FreeArea->value, 'area_id' => $areaSS->id, 'loc_desc' => 'S&S前駐車場内'],
        ];
        foreach ($specialBooths as $sp) {
            BoothFacilityMaster::create([
                'timetable_id' => $timetable->id,
                'area_id' => $sp['area_id'],
                'vendor_id' => null,
                'code' => $sp['code'],
                'name' => $sp['name'],
                'category' => $sp['category']->value,
                'booth_type' => $sp['booth_type'],
                'location_description' => $sp['loc_desc'],
            ]);
        }

        // 3. ござ市 メイン通りコマ割り（A01〜A51, B01〜B30）
        $cookingA = [4, 5, 6, 9, 11, 12, 13, 14, 15, 16, 17, 19, 26, 27, 30, 31, 32, 34, 35, 36, 37, 38, 41, 43, 44, 45, 46, 48, 50, 51];
        $cookingB = [5, 6, 7, 9, 10, 14, 15, 22, 27];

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

        // A列 (A01〜A51)
        for ($i = 1; $i <= 51; $i++) {
            $code = 'A'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $isCooking = in_array($i, $cookingA, true);

            BoothFacilityMaster::create([
                'timetable_id' => $timetable->id,
                'area_id' => $areaA->id,
                'vendor_id' => null,
                'code' => $code,
                'name' => null,
                'category' => ($isCooking ? BoothFacilityCategory::GozaOutdoorCooking : BoothFacilityCategory::GozaCookedFood)->value,
                'booth_type' => BoothType::Tent->value,
                'location_description' => $landmarkA[$i] ?? null,
            ]);
        }

        // B列 (B01〜B30)
        for ($i = 1; $i <= 30; $i++) {
            $code = 'B'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $isCooking = in_array($i, $cookingB, true);

            BoothFacilityMaster::create([
                'timetable_id' => $timetable->id,
                'area_id' => $areaB->id,
                'vendor_id' => null,
                'code' => $code,
                'name' => null,
                'category' => ($isCooking ? BoothFacilityCategory::GozaOutdoorCooking : BoothFacilityCategory::GozaCookedFood)->value,
                'booth_type' => BoothType::Tent->value,
                'location_description' => $landmarkB[$i] ?? null,
            ]);
        }
    }
}
