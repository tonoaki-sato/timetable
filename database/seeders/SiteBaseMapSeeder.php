<?php

namespace Database\Seeders;

use App\Models\SiteBaseMap;
use Illuminate\Database\Seeder;

class SiteBaseMapSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SiteBaseMap::updateOrCreate(
            [
                'cad_version' => '260813',
                'svg_path' => 'maps/shopping_street_base_map_260813.svg',
            ],
            [
                'name' => '商店街平面図 260813版 A3 1/400',
                'paper_size' => 'A3',
                'scale_ratio' => 7.0866,
                'width_meters' => 118.80,
                'height_meters' => 168.00,
                'pdf_path' => 'maps/shopping_street_base_map_260813.pdf',
                'viewbox' => '0 0 842 1191',
                'is_default' => false,
                'is_active' => true,
                'notes' => 'A3 1/400 CAD図面ベースマップ。商店街メイン通り東側・西側歩道、駐車場特設エリアを含む。',
            ]
        );

        SiteBaseMap::updateOrCreate(
            [
                'cad_version' => '261216',
                'svg_path' => 'maps/kids_village_base_map_261216.svg',
            ],
            [
                'name' => 'キッズ村（イコット広場）平面図 261216版 A3 1/400',
                'paper_size' => 'A3',
                'scale_ratio' => 7.0866,
                'width_meters' => 118.80,
                'height_meters' => 168.00,
                'pdf_path' => 'maps/kids_village_base_map_261216.pdf',
                'viewbox' => '0 0 842 1191',
                'is_default' => false,
                'is_active' => true,
                'notes' => 'A3 1/400 CAD図面ベースマップ。キッズ村会場（イコット広場・旧保土ケ谷小学校跡地、横浜市保土ケ谷区月見台37-1）、イコットハウス、第三自転車駐車場および周辺道路・施設を含む。',
            ]
        );

        SiteBaseMap::updateOrCreate(
            [
                'cad_version' => '261227',
                'svg_path' => 'maps/shopping_street_base_map_261227.svg',
            ],
            [
                'name' => '商店街平面図 261227版 A3 1/400',
                'paper_size' => 'A3',
                'scale_ratio' => 7.0866,
                'width_meters' => 118.80,
                'height_meters' => 168.00,
                'pdf_path' => 'maps/shopping_street_base_map_261227.pdf',
                'viewbox' => '0 0 842 1191',
                'is_default' => false,
                'is_active' => true,
                'notes' => 'A3 1/400 CAD図面ベースマップ（260813版ベース改訂：建物名称「Nステージ保土ヶ谷」→「TheParkMaison」反映）。商店街メイン通り東側・西側歩道、駐車場特設エリアを含む。',
            ]
        );

        SiteBaseMap::updateOrCreate(
            [
                'cad_version' => '261228',
                'svg_path' => 'maps/shopping_street_base_map_261228.svg',
            ],
            [
                'name' => '商店街平面図 261228版 A3 1/400',
                'paper_size' => 'A3',
                'scale_ratio' => 7.0866,
                'width_meters' => 118.80,
                'height_meters' => 168.00,
                'pdf_path' => 'maps/shopping_street_base_map_261228.pdf',
                'viewbox' => '0 0 842 1191',
                'is_default' => true,
                'is_active' => true,
                'notes' => 'A3 1/400 CAD図面ベースマップ（261227版ベース改訂：西村アパート内3店舗「まるお酒場」「WANDA」「ECLAT」、ライオンズマンション1階4店舗「花みつ」「いとのいろ」「POLA」「ｸﾘｰﾆﾝｸﾞ杉田屋」、ナイスアーバン1階「ロックサービス」「駐車場出入口」「エントランス」・右列続き境界、保土ヶ谷パークホームズ1階「駐車スペース」「駐車場出入り口」「駐輪場扉」「変電設備」・右列続き、北川製粉所敷地内の支道・奥建物・駐車スペース描画、右列の更地（旧民家跡）・帷子ハウス上×印削除、「Aki食品館（閉店？）」ラベル追加・都市計画下私有地接続道路の開口、HSTⅡ2106の「駐車スペース」・出入り口通路・「ゴミ置き場」区画および「至民家」通路描画、ヴィラソレイユ1階「みのり」「川むら」「もんじゃ衛門」境界・階段（「（2階）コミュニティ」）・北端×枠削除、ならびにストークマンション1階「地下駐車場入り口」「三和インテリア」「クリーニングネオ２１」「エントランス」「キクバル」「はらぺこらいおん」区画描画を反映）。商店街メイン通り東側・西側歩道、駐車場特設エリアを含む。',
            ]
        );
    }
}
