<?php

namespace Database\Seeders;

use App\Enums\VisitorMap\VisitorMapLayoutTemplate;
use App\Enums\VisitorMap\VisitorMapPaperSize;
use App\Enums\VisitorMap\VisitorMapStatus;
use App\Enums\VisitorMap\VisitorMapThemeStyle;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\Timetable;
use App\Models\User;
use App\Models\VisitorMap;
use App\Models\VisitorMapFacility;
use App\Services\VisitorMapService;
use Illuminate\Database\Seeder;

class VisitorMapSeeder extends Seeder
{
    public function __construct(
        protected VisitorMapService $visitorMapService,
    ) {}

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (VisitorMap::query()->exists()) {
            return;
        }

        $edition2026 = FestivalEdition::query()->where('year', 2026)->first();
        if (! $edition2026 instanceof FestivalEdition) {
            return;
        }

        $timetableDay1 = Timetable::query()
            ->where('festival_edition_id', $edition2026->id)
            ->orderBy('target_date')
            ->first();

        $admin = User::query()->where('role', 'admin')->first();

        $map = $this->visitorMapService->createMap([
            'festival_edition_id' => $edition2026->id,
            'source_timetable_id' => $timetableDay1?->id,
            'title' => '第34回 保土ケ谷宿場まつり 来場者ガイドマップ',
            'subtitle' => '2026年10月11日(日)・12日(月・祝) 11:00〜17:00（通行止め 10:00〜18:00）',
            'status' => VisitorMapStatus::Published->value,
            'layout_template' => VisitorMapLayoutTemplate::TwoSideSplit->value,
            'paper_size' => VisitorMapPaperSize::A4->value,
            'theme_style' => VisitorMapThemeStyle::ShukubaEdo->value,
            'theme_bg_color' => '#F9F2E2',
            'show_legend' => true,
            'footer_note' => '※天候等により内容は変更になる場合があります',
            'credit_text' => '主催：保土ケ谷宿場まつり実行委員会・保土ケ谷駅西口商店街',
        ], $admin);

        $this->applyLiveAdjustments($map);
    }

    /**
     * ライブDBで手動調整されたスポット座標・設備座標を反映する
     */
    private function applyLiveAdjustments(VisitorMap $map): void
    {
        $categoryIdByCode = $map->categories()->pluck('id', 'code');
        $spotsByKey = $map->spots()->get()->keyBy(
            static fn ($spot): string => ($spot->booth_code ?? '').'|'.$spot->name
        );

        foreach ($this->spotAdjustments() as $key => $changes) {
            $spot = $spotsByKey->get($key);
            if ($spot === null) {
                continue;
            }

            $payload = [];
            foreach (['map_section', 'pin_number', 'display_order', 'pin_x', 'pin_y'] as $field) {
                if (array_key_exists($field, $changes)) {
                    $payload[$field] = $changes[$field];
                }
            }
            if (isset($changes['category_code']) && $categoryIdByCode->has($changes['category_code'])) {
                $payload['visitor_map_category_id'] = (int) $categoryIdByCode->get($changes['category_code']);
            }
            if (array_key_exists('clear_placement', $changes) && $changes['clear_placement'] === true) {
                $payload['site_map_placement_id'] = null;
            }

            if ($payload !== []) {
                $spot->update($payload);
            }
        }

        // 自動生成された HQ-02 / HQ-03 / STBY-02 / GARBAGE-01 は運用対象外（本陣は HQ-01 のみ描画）
        $excludedIds = BoothFacilityMaster::query()
            ->whereIn('code', ['HQ-02', 'HQ-03', 'STBY-02', 'GARBAGE-01'])
            ->pluck('id');
        if ($excludedIds->isNotEmpty()) {
            VisitorMapFacility::query()
                ->where('visitor_map_id', $map->id)
                ->whereIn('booth_facility_master_id', $excludedIds)
                ->delete();
        }

        $facilityAdjustments = [
            'FA-01' => ['pos_x' => 606.67, 'pos_y' => 288.00],
            'TOILET-02' => ['pos_x' => 304.67, 'pos_y' => 288.00],
            'NURSE-01' => ['pos_x' => 267.88, 'pos_y' => 288.00],
        ];

        $facilities = $map->facilities()->with('boothFacilityMaster')->get();
        foreach ($facilities as $facility) {
            $code = $facility->boothFacilityMaster?->code;
            if ($code !== null && isset($facilityAdjustments[$code])) {
                $facility->update($facilityAdjustments[$code]);
            }
        }
    }

    /**
     * ライブDBで手動調整された74スポットの差分定義
     *
     * @return array<string, array<string, mixed>>
     */
    private function spotAdjustments(): array
    {
        return [
            'SS-01|ミニバス体験スペース' => ['pin_x' => 490.0],
            'SS-03|S&Sブース' => ['pin_x' => 352.44, 'pin_y' => 288.0, 'category_code' => 'special_event'],
            'KC-01|ハングリータイガー' => ['clear_placement' => true],
            'KC-03|水浅青果 (生搾りジュース)' => ['pin_x' => 726.0, 'clear_placement' => true],
            'KC-04|牽引車カフェ' => ['pin_x' => 882.0],
            'A25|松田浪子' => ['pin_number' => 39, 'display_order' => 390],
            'A24|爽爽' => ['pin_number' => 40, 'display_order' => 400],
            'A23|吉祥楼' => ['pin_number' => 41, 'display_order' => 410],
            'A22|菓匠栗山' => ['pin_number' => 42, 'display_order' => 420],
            'A21|小西　良子' => ['pin_number' => 43, 'display_order' => 430, 'pin_x' => 326.07],
            'A19-20|かたびら・スペース・しばた' => ['pin_number' => 44, 'display_order' => 440, 'pin_x' => 360.07],
            'A18|内藤ふとん店' => ['pin_number' => 45, 'display_order' => 450, 'pin_x' => 394.07],
            'A17|スタンドライカ' => ['pin_number' => 46, 'display_order' => 460, 'pin_x' => 428.07],
            'A16|白岩建設' => ['pin_number' => 47, 'display_order' => 470, 'pin_x' => 462.07],
            'A14-15|鎌倉ハム' => ['pin_number' => 48, 'display_order' => 480, 'pin_x' => 496.07],
            'A13|ピッコリーノ' => ['pin_number' => 49, 'display_order' => 490, 'pin_x' => 530.07],
            'A11-12|Café　DolceVita' => ['pin_number' => 50, 'display_order' => 500, 'pin_x' => 564.07],
            'A10|仲よし幼稚園' => ['pin_number' => 51, 'display_order' => 510, 'pin_x' => 598.07],
            'A09|ひかり歯科' => ['pin_number' => 52, 'display_order' => 520],
            'A07-08|株式会社TSコーポレーション' => ['pin_number' => 53, 'display_order' => 530],
            'A04-06|キクバル' => ['pin_number' => 54, 'display_order' => 540],
            'A03|はらぺこらいおん' => ['pin_number' => 55, 'display_order' => 550],
            'A01|メディカル・ブルー整骨院' => ['pin_number' => 56, 'display_order' => 560],
            'B16-17|女池　正久' => ['pin_number' => 57, 'display_order' => 570],
            'B14-15|Oky’ｓ　café' => ['pin_number' => 58, 'display_order' => 580],
            'B13|横浜帷子郵便局' => ['pin_number' => 59, 'display_order' => 590],
            'B12|Ａｔｅｌｉｅｒしゅわり' => ['pin_number' => 60, 'display_order' => 600],
            'B11|帷子珈琲' => ['pin_number' => 61, 'display_order' => 610],
            'B10|日暮真理' => ['pin_number' => 62, 'display_order' => 620],
            'B09|越智恵子' => ['pin_number' => 63, 'display_order' => 630],
            'B08|歌瑠多' => ['pin_number' => 64, 'display_order' => 640],
            'B07|東京画鋲製作所' => ['pin_number' => 65, 'display_order' => 650],
            'B06|荘司　和美' => ['pin_number' => 66, 'display_order' => 660],
            'B05|食と酒　川むら' => ['pin_number' => 67, 'display_order' => 670],
            'B04|もんじゃ衛門' => ['pin_number' => 68, 'display_order' => 680],
            'B03|First　Class' => ['pin_number' => 69, 'display_order' => 690],
            'B01-02|Kikcafe' => ['pin_number' => 70, 'display_order' => 700],
            'TAX-01|防犯啓発ブース' => ['pin_number' => 71, 'display_order' => 710, 'pin_x' => 424.0, 'clear_placement' => true],
            'TAX-02|税理士会 無料相談' => ['pin_number' => 72, 'display_order' => 720, 'pin_x' => 515.33, 'pin_y' => 252.0, 'clear_placement' => true],
            'TAX-03|白バイ・パトカー展示' => ['pin_number' => 73, 'display_order' => 730, 'pin_x' => 606.67, 'clear_placement' => true],
            'SS-02|横浜エデンの園' => ['map_section' => 'north', 'pin_number' => 74, 'display_order' => 750, 'pin_x' => 218.0, 'clear_placement' => true],
            'TAX-04|フェイスペイントコーナー' => ['map_section' => 'south', 'pin_number' => 75, 'display_order' => 760, 'pin_x' => 698.0, 'pin_y' => 252.0, 'clear_placement' => true],
            'TAX-05|保土ヶ谷宿 歴史展示①' => ['map_section' => 'south', 'pin_number' => 76, 'display_order' => 770, 'pin_x' => 424.0, 'pin_y' => 288.0, 'clear_placement' => true],
            'TAX-06|保土ヶ谷宿 歴史展示②' => ['map_section' => 'south', 'pin_number' => 77, 'display_order' => 780, 'pin_x' => 515.33, 'pin_y' => 288.0, 'clear_placement' => true],
        ];
    }
}
