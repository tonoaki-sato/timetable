<?php

namespace Database\Seeders;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\ParticipationDay;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\BoothFacilityMasterEquipment;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class BoothFacilityMasterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(AreaSeeder::class);

        $edition2026 = FestivalEdition::where('year', 2026)->first();
        if ($edition2026 === null) {
            return;
        }

        $this->seedMastersForEdition($edition2026);
        $this->applyEdition34Adjustments();
    }

    /**
     * 第34回（2026年）の特設団体・ブース配置・使用機材を冪等に適用する
     */
    private function applyEdition34Adjustments(): void
    {
        $edition = FestivalEdition::where('year', 2026)->first();
        if ($edition === null) {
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

        // 削除対象7件（2026年では未設置のトイレ・授乳室・スタッフ控室・S&Sブース・保ドック）
        $deleteTargets = [
            ['name' => '仮設トイレ（無料）', 'location_description' => '北川駐車場内 手前'],
            ['name' => '仮設トイレ（無料）', 'location_description' => 'S&S前駐車場内 奥'],
            ['name' => '公衆トイレ（有料）', 'location_description' => '税務署前駐車場内 奥'],
            ['name' => '授乳室テント', 'location_description' => 'S&S前駐車場内 店舗横'],
            ['name' => 'スタッフ控室', 'location_description' => null],
            ['name' => 'S&Sブース', 'location_description' => null],
            ['name' => '保ドック', 'location_description' => null],
        ];
        foreach ($deleteTargets as $target) {
            $query = BoothFacilityMaster::where('festival_edition_id', $edition->id)
                ->where('name', $target['name']);
            if ($target['location_description'] !== null) {
                $query->where('location_description', $target['location_description']);
            }
            $ids = $query->pluck('id');
            if ($ids->isNotEmpty()) {
                BoothFacilityMasterEquipment::whereIn('booth_facility_master_id', $ids)->delete();
                BoothFacilityMaster::whereIn('id', $ids)->delete();
            }
        }

        $areasByName = Area::all()->keyBy('name');

        // 変更 + 追加（旧名・新名いずれでも冪等に照合可能）
        $masterUpdates = [
            'W-01' => [
                'match_names' => ['給水設備①（手洗い）', '給水設備①'],
                'area_name' => '北川駐車場内',
                'name' => '給水設備①',
                'category' => 'water_supply',
                'booth_type' => 'open_stall',
                'vendor_name' => null,
                'location_description' => null,
                'notes' => null,
            ],
            'W-02' => [
                'match_names' => ['給水設備②（手洗い）', '給水設備②'],
                'area_name' => 'メイン通りA列（東側歩道）',
                'name' => '給水設備②',
                'category' => 'water_supply',
                'booth_type' => 'open_stall',
                'vendor_name' => null,
                'location_description' => null,
                'notes' => null,
            ],
            'W-03' => [
                'match_names' => ['給水設備③（手洗い）', '給水設備③'],
                'area_name' => 'メイン通りB列（西側歩道）',
                'name' => '給水設備③',
                'category' => 'water_supply',
                'booth_type' => 'open_stall',
                'vendor_name' => null,
                'location_description' => null,
                'notes' => null,
            ],
            'W-04' => [
                'match_names' => ['給水設備④（手洗い）', '給水設備④'],
                'area_name' => 'メイン通りB列（西側歩道）',
                'name' => '給水設備④',
                'category' => 'water_supply',
                'booth_type' => 'open_stall',
                'vendor_name' => null,
                'location_description' => null,
                'notes' => null,
            ],
            'W-05' => [
                'match_names' => ['給水設備⑤（手洗い）', '給水設備⑤'],
                'area_name' => 'メイン通りB列（西側歩道）',
                'name' => '給水設備⑤',
                'category' => 'water_supply',
                'booth_type' => 'open_stall',
                'vendor_name' => null,
                'location_description' => null,
                'notes' => null,
            ],
            'HQ-01' => [
                'match_names' => ['本陣・運営本部', '本陣①'],
                'area_name' => 'メイン通りB列（西側歩道）',
                'name' => '本陣①',
                'category' => 'headquarters',
                'booth_type' => 'pipe_tent',
                'vendor_name' => null,
                'location_description' => 'S&S駐車場前',
                'notes' => null,
            ],
            'HQ-02' => [
                'match_names' => ['本陣・運営本部②', '本陣②'],
                'area_name' => 'メイン通りB列（西側歩道）',
                'name' => '本陣②',
                'category' => 'headquarters',
                'booth_type' => 'pipe_tent',
                'vendor_name' => null,
                'location_description' => 'S&S駐車場前',
                'notes' => null,
            ],
            'STBY-02' => [
                'match_names' => ['交通局控室'],
                'area_name' => 'S&S前駐車場内',
                'name' => '交通局控室',
                'category' => 'special_event',
                'booth_type' => 'pipe_tent',
                'vendor_name' => '横浜市交通局',
                'location_description' => 'S&S前駐車場内（ミニバス体験スペース横）',
                'notes' => null,
            ],
            'GARBAGE-01' => [
                'match_names' => ['ごみ集積場'],
                'area_name' => 'メイン通りB列（西側歩道）',
                'name' => 'ごみ集積場',
                'category' => 'garbage_station',
                'booth_type' => 'free_area',
                'vendor_name' => null,
                'location_description' => '北川製粉所倉庫横',
                'notes' => null,
            ],
            'KC-02' => [
                'match_names' => ['横浜屋'],
                'area_name' => '北川駐車場内',
                'name' => '横浜屋',
                'category' => 'corporate_booth',
                'booth_type' => 'pipe_tent',
                'vendor_name' => null,
                'location_description' => '北川駐車場内',
                'notes' => 'ドリンク販売',
            ],
            'KC-03' => [
                'match_names' => ['水浅青果 (生搾りジュース)', '水浅青果'],
                'area_name' => '北川駐車場内',
                'name' => '水浅青果',
                'category' => 'corporate_booth',
                'booth_type' => 'kitchen_car',
                'vendor_name' => null,
                'location_description' => '北川駐車場内',
                'notes' => 'フレッシュフルーツジュース・生搾りドリンク',
            ],
            'SS-01' => [
                'match_names' => ['ミニバス体験スペース', 'ミニバス体験'],
                'area_name' => 'S&S前駐車場内',
                'name' => 'ミニバス体験',
                'category' => 'special_event',
                'booth_type' => 'free_area',
                'vendor_name' => '横浜市交通局',
                'location_description' => 'S&S前駐車場内',
                'notes' => 'ミニバス乗車アトラクション',
            ],
            'SS-02' => [
                'match_names' => ['横浜エデンの園', '健康相談窓口'],
                'match_vendor_names' => [null, '横浜エデンの園'],
                'area_name' => '税務署前駐車場内',
                'name' => '健康相談窓口',
                'category' => 'corporate_booth',
                'booth_type' => 'tent',
                'vendor_name' => '横浜エデンの園',
                'location_description' => 'S&S前駐車場内',
                'notes' => '福祉施設PR・オリジナルグッズ配布',
            ],
            'TAX-01' => [
                'match_names' => ['防犯啓発ブース', '防犯コーナー'],
                'area_name' => '税務署前駐車場内',
                'name' => '防犯コーナー',
                'category' => 'special_event',
                'booth_type' => 'tent',
                'vendor_name' => '保土ケ谷警察署',
                'location_description' => '税務署前駐車場内',
                'notes' => null,
            ],
            'TAX-02' => [
                'match_names' => ['税理士会 無料相談'],
                'area_name' => '税務署前駐車場内',
                'name' => '税理士会 無料相談',
                'category' => 'corporate_booth',
                'booth_type' => 'tent',
                'vendor_name' => null,
                'location_description' => '税務署前駐車場内',
                'notes' => null,
            ],
            'TAX-04' => [
                'match_names' => ['フェイスペイントコーナー', 'フェイスペイント'],
                'area_name' => 'S&S前駐車場内',
                'name' => 'フェイスペイント',
                'category' => 'special_event',
                'booth_type' => 'tent',
                'vendor_name' => 'リリーズ・西',
                'location_description' => '税務署前駐車場内',
                'notes' => null,
            ],
            'TAX-05' => [
                'match_names' => ['保土ヶ谷宿 歴史展示①'],
                'area_name' => 'S&S建屋内',
                'name' => '保土ヶ谷宿 歴史展示①',
                'category' => 'special_event',
                'booth_type' => 'free_area',
                'vendor_name' => null,
                'location_description' => '税務署前駐車場内',
                'notes' => null,
            ],
            'TAX-06' => [
                'match_names' => ['保土ヶ谷宿 歴史展示②'],
                'area_name' => 'S&S前駐車場内',
                'name' => '保土ヶ谷宿 歴史展示②',
                'category' => 'special_event',
                'booth_type' => 'tent',
                'vendor_name' => null,
                'location_description' => '税務署前駐車場内',
                'notes' => null,
            ],
            'SP-01' => [
                'match_names' => ['聖隷病院', '健康相談窓口'],
                'match_vendor_names' => [null, '聖隷横浜病院'],
                'area_name' => '税務署前駐車場内',
                'name' => '健康相談窓口',
                'category' => 'corporate_booth',
                'booth_type' => 'pipe_tent',
                'vendor_name' => '聖隷横浜病院',
                'location_description' => '税務署前駐車場内',
                'notes' => null,
            ],
            'SP-02' => [
                'match_names' => ['実行委員長ブース'],
                'area_name' => '北川駐車場内',
                'name' => '実行委員長ブース',
                'category' => 'corporate_booth',
                'booth_type' => 'pipe_tent',
                'vendor_name' => null,
                'location_description' => '北川駐車場入口付近',
                'notes' => 'たこ焼き',
            ],
            'SP-03' => [
                'match_names' => ['PAブース'],
                'area_name' => '税務署ステージ',
                'name' => 'PAブース',
                'category' => 'special_direct',
                'booth_type' => 'pipe_tent',
                'vendor_name' => null,
                'location_description' => '税務署前広場付近',
                'notes' => null,
            ],
            'SP-04' => [
                'match_names' => ['猿回し'],
                'area_name' => 'メイン通りB列（西側歩道）',
                'name' => '猿回し',
                'category' => 'special_event',
                'booth_type' => 'free_area',
                'vendor_name' => null,
                'location_description' => '北川製粉所倉庫横',
                'notes' => null,
            ],
            'KC-04' => [
                'match_names' => ['牽引車カフェ', 'フードコート'],
                'area_name' => '北川駐車場内',
                'name' => 'フードコート',
                'category' => 'special_direct',
                'booth_type' => 'open_stall',
                'vendor_name' => '実行委員会',
                'location_description' => null,
                'notes' => null,
            ],
            'KC-05' => [
                'match_names' => ['帷子茶屋'],
                'area_name' => 'メイン通りA列（東側歩道）',
                'name' => '帷子茶屋',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => '帷子町二丁目自治会',
                'location_description' => null,
                'notes' => null,
            ],
            'SP-05' => [
                'match_names' => ['ぎんがむら'],
                'area_name' => 'キッズ村',
                'name' => 'ぎんがむら',
                'category' => 'special_event',
                'booth_type' => 'tent',
                'vendor_name' => 'ぎんがむら',
                'location_description' => null,
                'notes' => 'おたのしみさかなつり',
            ],
            'KC-06' => [
                'match_names' => ['わんぱくパーク'],
                'area_name' => 'キッズ村',
                'name' => 'わんぱくパーク',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => 'わんぱくパーク',
                'location_description' => null,
                'notes' => 'ベーゴマ・中国ゴマなど',
            ],
            'SP-06' => [
                'match_names' => ['ポケットポケット'],
                'area_name' => 'キッズ村',
                'name' => 'ポケットポケット',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => 'ポケットポケット',
                'location_description' => null,
                'notes' => '手芸コーナー',
            ],
            'SP-07' => [
                'match_names' => ['たしろ保育室'],
                'area_name' => 'キッズ村',
                'name' => 'たしろ保育室',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => 'たしろ保育室',
                'location_description' => null,
                'notes' => 'ビー玉転がし',
            ],
            'SP-08' => [
                'match_names' => ['スポーツ愛好会'],
                'area_name' => 'キッズ村',
                'name' => 'スポーツ愛好会',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => 'スポーツ愛好会',
                'location_description' => null,
                'notes' => 'けん玉・風船',
            ],
            'SP-09' => [
                'match_names' => ['がやっこハムクラブ'],
                'area_name' => 'キッズ村',
                'name' => 'がやっこハムクラブ',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => 'がやっこハムクラブ',
                'location_description' => null,
                'notes' => 'アマチュア無線体験会',
            ],
            'SP-10' => [
                'match_names' => ['にしく名・達の会'],
                'area_name' => 'キッズ村',
                'name' => 'にしく名・達の会',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => 'にしく名・達の会',
                'location_description' => null,
                'notes' => 'バルーンアート',
            ],
            'SP-11' => [
                'match_names' => ['保土ケ谷区歯科医師会'],
                'area_name' => 'キッズ村',
                'name' => '保土ケ谷区歯科医師会',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => '保土ケ谷区歯科医師会',
                'location_description' => null,
                'notes' => 'ＰＲブース',
            ],
            'SP-12' => [
                'match_names' => ['ニャトワン上星川'],
                'area_name' => 'キッズ村',
                'name' => 'ニャトワン上星川',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => 'ニャトワン上星川',
                'location_description' => null,
                'notes' => '手作り体験',
            ],
            'SP-13' => [
                'match_names' => ['保土ケ谷区子ども会'],
                'area_name' => 'キッズ村',
                'name' => '保土ケ谷区子ども会',
                'category' => 'special_event',
                'booth_type' => 'open_stall',
                'vendor_name' => '保土ケ谷区こども会',
                'location_description' => null,
                'notes' => 'わたがし',
            ],
            'SP-14' => [
                'match_names' => ['保土ケ谷小学校'],
                'match_notes' => [null, '盛り上げ隊'],
                'area_name' => 'キッズ村',
                'name' => '保土ケ谷小学校',
                'category' => 'special_event',
                'booth_type' => 'tent',
                'vendor_name' => '保土ヶ谷小学校',
                'location_description' => null,
                'notes' => '盛り上げ隊',
            ],
            'SP-15' => [
                'match_names' => ['保土ケ谷小学校'],
                'match_notes' => [null, 'けん玉チーム'],
                'area_name' => 'キッズ村',
                'name' => '保土ケ谷小学校',
                'category' => 'special_event',
                'booth_type' => 'tent',
                'vendor_name' => '保土ヶ谷小学校',
                'location_description' => null,
                'notes' => 'けん玉チーム',
            ],
            'SP-16' => [
                'match_names' => ['保土ケ谷消防署'],
                'area_name' => 'キッズ村',
                'name' => '保土ケ谷消防署',
                'category' => 'special_event',
                'booth_type' => 'tent',
                'vendor_name' => '保土ヶ谷消防署',
                'location_description' => null,
                'notes' => '消防車両展示他',
            ],
            'SP-17' => [
                'match_names' => ['村役場'],
                'area_name' => 'キッズ村',
                'name' => '村役場',
                'category' => 'special_direct',
                'booth_type' => 'tent',
                'vendor_name' => '実行委員会',
                'location_description' => null,
                'notes' => null,
            ],
            'SP-18' => [
                'match_names' => ['多目的テント'],
                'area_name' => 'キッズ村',
                'name' => '多目的テント',
                'category' => 'special_direct',
                'booth_type' => 'tent',
                'vendor_name' => '実行委員会',
                'location_description' => null,
                'notes' => null,
            ],
            'NURSE-KIDS' => [
                'match_names' => ['授乳室'],
                'match_location' => 'イコットハウス内',
                'area_name' => 'キッズ村',
                'name' => '授乳室',
                'category' => 'nursing_room',
                'booth_type' => 'partner_building',
                'vendor_name' => null,
                'location_description' => 'イコットハウス内',
                'notes' => null,
            ],
            'NURSE-ICHINOYA' => [
                'match_names' => ['授乳室'],
                'match_location' => '市野屋商店内',
                'area_name' => 'メイン通りA列（東側歩道）',
                'name' => '授乳室',
                'category' => 'nursing_room',
                'booth_type' => 'partner_building',
                'vendor_name' => null,
                'location_description' => '市野屋商店内',
                'notes' => null,
            ],
            'NURSE-SS' => [
                'match_names' => ['授乳室'],
                'match_location' => 'S&S建屋内',
                'area_name' => 'S&S建屋内',
                'name' => '授乳室',
                'category' => 'nursing_room',
                'booth_type' => 'partner_building',
                'vendor_name' => null,
                'location_description' => 'S&S建屋内',
                'notes' => null,
            ],
            'NURSE-BUS' => [
                'match_names' => ['授乳室'],
                'match_location' => '西口バスターミナル つながりステーション内',
                'area_name' => null,
                'name' => '授乳室',
                'category' => 'nursing_room',
                'booth_type' => 'partner_building',
                'vendor_name' => null,
                'location_description' => '西口バスターミナル つながりステーション内',
                'notes' => null,
            ],
            'TOILET-SS' => [
                'match_names' => ['トイレ（無料）'],
                'match_location' => 'S&S建屋内',
                'area_name' => 'S&S建屋内',
                'name' => 'トイレ（無料）',
                'category' => 'toilet_free',
                'booth_type' => 'partner_building',
                'vendor_name' => null,
                'location_description' => 'S&S建屋内',
                'notes' => null,
            ],
            'TOILET-KIDS' => [
                'match_names' => ['トイレ（無料）'],
                'match_location' => 'イコットハウス内',
                'area_name' => 'キッズ村',
                'name' => 'トイレ（無料）',
                'category' => 'toilet_free',
                'booth_type' => 'partner_building',
                'vendor_name' => null,
                'location_description' => 'イコットハウス内',
                'notes' => null,
            ],
            'TOILET-BANSHO' => [
                'match_names' => ['トイレ（100円）'],
                'match_location' => '帷子番所内',
                'area_name' => 'メイン通りA列（東側歩道）',
                'name' => 'トイレ（100円）',
                'category' => 'toilet_paid',
                'booth_type' => 'partner_building',
                'vendor_name' => null,
                'location_description' => '帷子番所内',
                'notes' => null,
            ],
            'TOILET-KAWAMURA' => [
                'match_names' => ['トイレ（100円）'],
                'match_location' => '川むら店内',
                'area_name' => 'メイン通りB列（西側歩道）',
                'name' => 'トイレ（100円）',
                'category' => 'toilet_paid',
                'booth_type' => 'partner_building',
                'vendor_name' => null,
                'location_description' => '川むら店内',
                'notes' => null,
            ],
            'TOILET-HARAPEKO' => [
                'match_names' => ['トイレ（100円）'],
                'match_location' => 'はらぺこライオン店内',
                'area_name' => 'メイン通りA列（東側歩道）',
                'name' => 'トイレ（100円）',
                'category' => 'toilet_paid',
                'booth_type' => 'partner_building',
                'vendor_name' => null,
                'location_description' => 'はらぺこライオン店内',
                'notes' => null,
            ],
            'TOILET-SHIBATA' => [
                'match_names' => ['トイレ（100円）'],
                'match_location' => 'かたびら・スペース・しばた店内',
                'area_name' => 'メイン通りA列（東側歩道）',
                'name' => 'トイレ（100円）',
                'category' => 'toilet_paid',
                'booth_type' => 'partner_building',
                'vendor_name' => null,
                'location_description' => 'かたびら・スペース・しばた店内',
                'notes' => null,
            ],
            'SP-STAGE' => [
                'match_names' => ['キッズ村ステージ'],
                'area_name' => 'キッズ村',
                'name' => 'キッズ村ステージ',
                'category' => 'special_direct',
                'booth_type' => 'free_area',
                'vendor_name' => '実行委員会',
                'location_description' => null,
                'notes' => null,
            ],
            'SP-STAGE-MAIN' => [
                'match_names' => ['ステージ'],
                'area_name' => '税務署ステージ',
                'name' => 'ステージ',
                'category' => 'special_direct',
                'booth_type' => 'free_area',
                'vendor_name' => '実行委員会',
                'location_description' => null,
                'notes' => null,
            ],
        ];

        $updatedMastersByCode = [];
        foreach ($masterUpdates as $legacyCode => $attrs) {
            $areaId = $attrs['area_name'] !== null ? $areasByName->get($attrs['area_name'])?->id : null;
            $vendorId = $attrs['vendor_name'] !== null ? ($vendorsByName[$attrs['vendor_name']] ?? null)?->id : null;

            $existingQuery = BoothFacilityMaster::where('festival_edition_id', $edition->id)
                ->whereIn('name', $attrs['match_names']);

            if (isset($attrs['match_location'])) {
                $existingQuery->where('location_description', $attrs['match_location']);
            }

            if (isset($attrs['match_vendor_names'])) {
                $allowedVendorIds = array_values(array_filter(array_map(
                    static fn (?string $vn): ?int => $vn !== null ? ($vendorsByName[$vn] ?? null)?->id : null,
                    $attrs['match_vendor_names']
                )));
                $existingQuery->where(static function ($q) use ($allowedVendorIds): void {
                    $q->whereNull('vendor_id');
                    if ($allowedVendorIds !== []) {
                        $q->orWhereIn('vendor_id', $allowedVendorIds);
                    }
                });
            }

            if (isset($attrs['match_notes'])) {
                $nonNullNotes = array_values(array_filter($attrs['match_notes'], static fn (?string $n): bool => $n !== null));
                $existingQuery->where(static function ($q) use ($nonNullNotes): void {
                    $q->whereNull('notes');
                    if ($nonNullNotes !== []) {
                        $q->orWhereIn('notes', $nonNullNotes);
                    }
                });
            }

            $existing = $existingQuery->orderBy('id')->first();
            $payload = [
                'festival_edition_id' => $edition->id,
                'area_id' => $areaId,
                'name' => $attrs['name'],
                'category' => $attrs['category'],
                'participation_days' => ParticipationDay::Both->value,
                'booth_type' => $attrs['booth_type'],
                'vendor_id' => $vendorId,
                'location_description' => $attrs['location_description'],
                'notes' => $attrs['notes'],
            ];

            if ($existing !== null) {
                $existing->update($payload);
                $updatedMastersByCode[$legacyCode] = $existing;
            } else {
                $updatedMastersByCode[$legacyCode] = BoothFacilityMaster::create($payload);
            }
        }

        // 使用機材の宣言的同期
        $equipmentPresets = [
            'W-01' => ['hygiene_handwash' => 1, 'rental_water_tank' => 4],
            'W-02' => ['hygiene_handwash' => 1, 'rental_water_tank' => 4],
            'W-03' => ['hygiene_handwash' => 1, 'rental_water_tank' => 4],
            'W-04' => ['hygiene_handwash' => 1, 'rental_water_tank' => 2],
            'W-05' => ['hygiene_handwash' => 1, 'rental_water_tank' => 4],
            'FA-01' => ['pipe_tent_15x2' => 1, 'pipe_screen_3side' => 1, 'rental_weight_20kg' => 3, 'goza_table' => 2, 'goza_chair' => 4],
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
        $resolvedAllByCode = self::resolveNamedMastersByCode($edition);

        foreach ($equipmentPresets as $masterCode => $preset) {
            $master = $updatedMastersByCode[$masterCode] ?? $resolvedAllByCode->get($masterCode);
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
     * 施設・特設・企業マスターを従来の識別コードキーで解決する（図面配置・来場者マップシーダー連携用）
     *
     * @return Collection<string, BoothFacilityMaster>
     */
    public static function resolveNamedMastersByCode(FestivalEdition $edition): Collection
    {
        if ((int) $edition->year !== 2026) {
            return new Collection;
        }

        $masters = BoothFacilityMaster::query()
            ->with('vendor')
            ->where('festival_edition_id', $edition->id)
            ->whereNotIn('category', BoothFacilityCategory::gozaValues())
            ->orderBy('id')
            ->get();

        $bySignature = [];
        foreach ($masters as $m) {
            $sig1 = ($m->name ?? '').'|'.($m->vendor?->name ?? '').'|'.($m->notes ?? '');
            $sig2 = ($m->name ?? '').'|'.($m->location_description ?? '');
            $sig3 = (string) ($m->name ?? '');
            $bySignature['s1'][$sig1] ??= $m;
            $bySignature['s2'][$sig2] ??= $m;
            $bySignature['s3'][$sig3] ??= $m;
        }

        $definitions = [
            'W-01' => ['s3', '給水設備①'],
            'W-02' => ['s3', '給水設備②'],
            'W-03' => ['s3', '給水設備③'],
            'W-04' => ['s3', '給水設備④'],
            'W-05' => ['s3', '給水設備⑤'],
            'FA-01' => ['s3', '救護所'],
            'HQ-01' => ['s3', '本陣①'],
            'HQ-02' => ['s3', '本陣②'],
            'HQ-03' => ['s3', '本陣詰所'],
            'STBY-02' => ['s3', '交通局控室'],
            'GARBAGE-01' => ['s3', 'ごみ集積場'],
            'KC-01' => ['s3', 'ハングリータイガー'],
            'KC-02' => ['s3', '横浜屋'],
            'KC-03' => ['s3', '水浅青果'],
            'KC-04' => ['s3', 'フードコート'],
            'KC-05' => ['s3', '帷子茶屋'],
            'KC-06' => ['s3', 'わんぱくパーク'],
            'SS-01' => ['s3', 'ミニバス体験'],
            'SS-02' => ['s1', '健康相談窓口|横浜エデンの園|福祉施設PR・オリジナルグッズ配布'],
            'TAX-01' => ['s3', '防犯コーナー'],
            'TAX-02' => ['s3', '税理士会 無料相談'],
            'TAX-03' => ['s3', '白バイ・パトカー展示'],
            'TAX-04' => ['s3', 'フェイスペイント'],
            'TAX-05' => ['s3', '保土ヶ谷宿 歴史展示①'],
            'TAX-06' => ['s3', '保土ヶ谷宿 歴史展示②'],
            'SP-01' => ['s1', '健康相談窓口|聖隷横浜病院|'],
            'SP-02' => ['s3', '実行委員長ブース'],
            'SP-03' => ['s3', 'PAブース'],
            'SP-04' => ['s3', '猿回し'],
            'SP-05' => ['s3', 'ぎんがむら'],
            'SP-06' => ['s3', 'ポケットポケット'],
            'SP-07' => ['s3', 'たしろ保育室'],
            'SP-08' => ['s3', 'スポーツ愛好会'],
            'SP-09' => ['s3', 'がやっこハムクラブ'],
            'SP-10' => ['s3', 'にしく名・達の会'],
            'SP-11' => ['s3', '保土ケ谷区歯科医師会'],
            'SP-12' => ['s3', 'ニャトワン上星川'],
            'SP-13' => ['s3', '保土ケ谷区子ども会'],
            'SP-14' => ['s1', '保土ケ谷小学校|保土ヶ谷小学校|盛り上げ隊'],
            'SP-15' => ['s1', '保土ケ谷小学校|保土ヶ谷小学校|けん玉チーム'],
            'SP-16' => ['s3', '保土ケ谷消防署'],
            'SP-17' => ['s3', '村役場'],
            'SP-18' => ['s3', '多目的テント'],
            'NURSE-KIDS' => ['s2', '授乳室|イコットハウス内'],
            'NURSE-ICHINOYA' => ['s2', '授乳室|市野屋商店内'],
            'NURSE-SS' => ['s2', '授乳室|S&S建屋内'],
            'NURSE-BUS' => ['s2', '授乳室|西口バスターミナル つながりステーション内'],
            'TOILET-SS' => ['s2', 'トイレ（無料）|S&S建屋内'],
            'TOILET-KIDS' => ['s2', 'トイレ（無料）|イコットハウス内'],
            'TOILET-BANSHO' => ['s2', 'トイレ（100円）|帷子番所内'],
            'TOILET-KAWAMURA' => ['s2', 'トイレ（100円）|川むら店内'],
            'TOILET-HARAPEKO' => ['s2', 'トイレ（100円）|はらぺこライオン店内'],
            'TOILET-SHIBATA' => ['s2', 'トイレ（100円）|かたびら・スペース・しばた店内'],
            'SP-STAGE' => ['s3', 'キッズ村ステージ'],
            'SP-STAGE-MAIN' => ['s3', 'ステージ'],
        ];

        $result = new Collection;
        foreach ($definitions as $code => [$bucket, $key]) {
            $found = $bySignature[$bucket][$key] ?? null;
            if ($found !== null) {
                $result->put($code, $found);
            }
        }

        return $result;
    }

    /**
     * 特定の開催回次に対するブース・設備マスターデータを投入
     */
    private function seedMastersForEdition(FestivalEdition $edition): void
    {
        if (BoothFacilityMaster::where('festival_edition_id', $edition->id)->exists()) {
            return;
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
                'festival_edition_id' => $edition->id,
                'area_id' => $f['area_id'],
                'name' => $f['name'],
                'category' => $f['category']->value,
                'participation_days' => ParticipationDay::Both->value,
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
                'festival_edition_id' => $edition->id,
                'area_id' => $areaKitagawa->id,
                'vendor_id' => null,
                'name' => $kc['name'],
                'category' => BoothFacilityCategory::CorporateBooth->value,
                'participation_days' => ParticipationDay::Both->value,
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
                'festival_edition_id' => $edition->id,
                'area_id' => $areaSS->id,
                'vendor_id' => null,
                'name' => $sb['name'],
                'category' => $sb['category']->value,
                'participation_days' => ParticipationDay::Both->value,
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
                'festival_edition_id' => $edition->id,
                'area_id' => $areaTax->id,
                'vendor_id' => null,
                'name' => $tb['name'],
                'category' => $tb['category']->value,
                'participation_days' => ParticipationDay::Both->value,
                'booth_type' => $tb['booth_type'],
                'location_description' => '税務署前駐車場内',
            ]);
        }

        // その他会場内特設・医療・イベントブース（SP-01〜SP-04）
        $specialBooths = [
            ['code' => 'SP-01', 'name' => '聖隷病院', 'category' => BoothFacilityCategory::SpecialEvent, 'booth_type' => BoothType::PipeTent->value, 'area_id' => $areaTax->id, 'loc_desc' => '税務署前駐車場内'],
            ['code' => 'SP-02', 'name' => '実行委員長ブース', 'category' => BoothFacilityCategory::SpecialEvent, 'booth_type' => BoothType::PipeTent->value, 'area_id' => $areaKitagawa->id, 'loc_desc' => '北川駐車場入口付近'],
            ['code' => 'SP-03', 'name' => 'PAブース', 'category' => BoothFacilityCategory::SpecialDirect, 'booth_type' => BoothType::PipeTent->value, 'area_id' => $areaTax->id, 'loc_desc' => '税務署前広場付近'],
            ['code' => 'SP-04', 'name' => '猿回し', 'category' => BoothFacilityCategory::SpecialEvent, 'booth_type' => BoothType::FreeArea->value, 'area_id' => $areaSS->id, 'loc_desc' => 'S&S前駐車場内'],
        ];
        foreach ($specialBooths as $sp) {
            BoothFacilityMaster::create([
                'festival_edition_id' => $edition->id,
                'area_id' => $sp['area_id'],
                'vendor_id' => null,
                'name' => $sp['name'],
                'category' => $sp['category']->value,
                'participation_days' => ParticipationDay::Both->value,
                'booth_type' => $sp['booth_type'],
                'location_description' => $sp['loc_desc'],
            ]);
        }
    }
}
