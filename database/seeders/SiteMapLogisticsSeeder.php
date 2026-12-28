<?php

namespace Database\Seeders;

use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsPointType;
use App\Enums\LogisticsRouteDirection;
use App\Enums\SiteMapType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use App\Models\Location;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapCallout;
use App\Models\SiteMapLogisticsPoint;
use App\Models\SiteMapLogisticsRoute;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SiteMapLogisticsSeeder extends Seeder
{
    public function run(): void
    {
        $baseMap2026 = SiteBaseMap::where('cad_version', '260813')
            ->where('svg_path', 'maps/shopping_street_base_map_260813.svg')
            ->first() ?? SiteBaseMap::where('is_active', true)->first();

        if (! $baseMap2026) {
            return;
        }

        $baseMap2027 = SiteBaseMap::where('cad_version', '261228')
            ->where('svg_path', 'maps/shopping_street_base_map_261228.svg')
            ->first()
            ?? SiteBaseMap::where('cad_version', '261227')
                ->where('svg_path', 'maps/shopping_street_base_map_261227.svg')
                ->first()
            ?? $baseMap2026;

        $editions = FestivalEdition::query()->orderBy('edition_number')->get();
        if ($editions->isEmpty()) {
            return;
        }

        $adminUserId = User::query()->orderBy('id')->value('id');

        foreach ($editions as $edition) {
            $isEdition34 = (int) $edition->year === 2026;
            $targetBaseMap = $isEdition34 ? $baseMap2026 : $baseMap2027;

            DB::transaction(function () use ($edition, $targetBaseMap, $isEdition34, $adminUserId): void {
                $siteMap = SiteMap::updateOrCreate(
                    [
                        'festival_edition_id' => $edition->id,
                        'map_type' => SiteMapType::LogisticsRoute->value,
                        'title' => '搬入・搬出経路図',
                    ],
                    [
                        'site_base_map_id' => $targetBaseMap->id,
                        'updated_by' => $isEdition34 ? $adminUserId : null,
                    ]
                );

                SiteMapCallout::where('site_map_id', $siteMap->id)->delete();
                SiteMapLogisticsRoute::where('site_map_id', $siteMap->id)->delete();
                SiteMapLogisticsPoint::where('site_map_id', $siteMap->id)->delete();

                if ($isEdition34) {
                    $storageLoc = Location::where('name', '番所地下倉庫')->first();
                    $stagingLoc = Location::where('name', '番所前スペース')->first();
                    $parkingLoc = Location::where('name', '税務署前駐車場')->first();

                    $storage = SiteMapLogisticsPoint::create([
                        'site_map_id' => $siteMap->id,
                        'location_id' => $storageLoc?->id,
                        'point_type' => LogisticsPointType::Storage->value,
                        'label' => '番所地下倉庫',
                        'pos_x' => 771.99,
                        'pos_y' => 1144.41,
                        'color_hex' => '#0F766E',
                        'notes' => '大型自前機材（カラーコーン、ござ市用テント、大型台車等）の常時保管場所。',
                        'display_order' => 10,
                    ]);

                    $staging = SiteMapLogisticsPoint::create([
                        'site_map_id' => $siteMap->id,
                        'location_id' => $stagingLoc?->id,
                        'point_type' => LogisticsPointType::Staging->value,
                        'label' => '番所前スペース',
                        'pos_x' => 771.99,
                        'pos_y' => 1112.06,
                        'color_hex' => '#B45309',
                        'notes' => "番所空きスペース。前日の倉庫出し・業者納品時の一時集約場所、および2日目終了後〜翌日の倉庫格納前・業者回収待ち集約場所。\n※1日目・2日目の通行止め（まつり開催）期間中はイベントブースとして使用されるため資材置き場として利用不可。",
                        'display_order' => 10,
                    ]);

                    $parking = SiteMapLogisticsPoint::create([
                        'site_map_id' => $siteMap->id,
                        'location_id' => $parkingLoc?->id,
                        'point_type' => LogisticsPointType::Storage->value,
                        'label' => '保管拠点',
                        'pos_x' => 650.29,
                        'pos_y' => 684.94,
                        'color_hex' => '#0f766e',
                        'notes' => null,
                        'display_order' => 10,
                    ]);

                    SiteMapLogisticsRoute::create([
                        'site_map_id' => $siteMap->id,
                        'step_number' => 1,
                        'day_phase' => LogisticsDayPhase::Day1Morning->value,
                        'start_time' => null,
                        'end_time' => null,
                        'timing_note' => null,
                        'operator_label' => null,
                        'direction' => LogisticsRouteDirection::CarryIn->value,
                        'title' => '番所地下倉庫→番所前スペース',
                        'from_point_id' => $storage->id,
                        'to_point_id' => $staging->id,
                        'color_hex' => '#2563eb',
                        'stroke_style' => 'solid',
                        'stroke_width' => 2.50,
                        'waypoints' => [
                            ['x' => 771.99, 'y' => 1144.41],
                            ['x' => 771.99, 'y' => 1112.06],
                            ['x' => 771.99, 'y' => 1112.06],
                            ['x' => 771.99, 'y' => 1112.06],
                            ['x' => 771.99, 'y' => 1112.06],
                        ],
                        'label_pos_x' => 771.99,
                        'label_pos_y' => 1111.59,
                        'notes' => null,
                    ]);

                    SiteMapLogisticsRoute::create([
                        'site_map_id' => $siteMap->id,
                        'step_number' => 2,
                        'day_phase' => LogisticsDayPhase::Day1Morning->value,
                        'start_time' => null,
                        'end_time' => null,
                        'timing_note' => null,
                        'operator_label' => null,
                        'direction' => LogisticsRouteDirection::CarryIn->value,
                        'title' => '番所前スペース→保管拠点',
                        'from_point_id' => $staging->id,
                        'to_point_id' => $parking->id,
                        'color_hex' => '#2563eb',
                        'stroke_style' => 'solid',
                        'stroke_width' => 2.50,
                        'waypoints' => [
                            ['x' => 771.99, 'y' => 1112.06],
                            ['x' => 708.41, 'y' => 1097.12],
                            ['x' => 707.79, 'y' => 696.8],
                            ['x' => 650.29, 'y' => 684.94],
                            ['x' => 650.29, 'y' => 684.94],
                        ],
                        'label_pos_x' => null,
                        'label_pos_y' => null,
                        'notes' => null,
                    ]);

                    SiteMapCallout::create([
                        'site_map_id' => $siteMap->id,
                        'show_leader' => true,
                        'anchor_x' => 649.81,
                        'anchor_y' => 685.96,
                        'box_x' => 541.35,
                        'box_y' => 659.47,
                        'box_width' => 70.04,
                        'box_height' => 30.24,
                        'title' => '作業タイムリミット',
                        'body' => '開始時刻: __:__ / 完了厳守: __:__',
                        'color_theme' => 'blue',
                        'font_size' => null,
                    ]);

                    return;
                }

                $storageLoc = Location::where('name', '番所地下倉庫')->first();
                $stagingLoc = Location::where('name', '番所前スペース')->first();
                $parkingLoc = Location::where('name', '税務署前駐車場')->first();

                $storage = SiteMapLogisticsPoint::create([
                    'site_map_id' => $siteMap->id,
                    'location_id' => $storageLoc?->id,
                    'point_type' => LogisticsPointType::Storage->value,
                    'label' => $storageLoc?->name ?? '委員会機材倉庫',
                    'pos_x' => 310.0,
                    'pos_y' => 110.0,
                    'color_hex' => LogisticsPointType::Storage->defaultColorHex(),
                    'notes' => '台車・カラーコーン・バリケード積出拠点',
                    'display_order' => 10,
                ]);

                $unloading = SiteMapLogisticsPoint::create([
                    'site_map_id' => $siteMap->id,
                    'location_id' => $stagingLoc?->id,
                    'point_type' => LogisticsPointType::Staging->value,
                    'label' => $stagingLoc?->name ?? '番所前スペース',
                    'pos_x' => 375.0,
                    'pos_y' => 240.0,
                    'color_hex' => LogisticsPointType::Staging->defaultColorHex(),
                    'notes' => '前日集積スペース・10:00通行止め前までに移動完了',
                    'display_order' => 20,
                ]);

                $destination = SiteMapLogisticsPoint::create([
                    'site_map_id' => $siteMap->id,
                    'location_id' => $parkingLoc?->id,
                    'point_type' => LogisticsPointType::Destination->value,
                    'label' => $parkingLoc?->name ?? '税務署前駐車場',
                    'pos_x' => 385.0,
                    'pos_y' => 470.0,
                    'color_hex' => LogisticsPointType::Destination->defaultColorHex(),
                    'notes' => '本陣テントおよびA列・B列展開エリア・夜間保管兼用',
                    'display_order' => 30,
                ]);

                $coneEq = Equipment::where('code', Equipment::CODE_SAFETY_CONE)->first();
                $weightEq = Equipment::where('code', Equipment::CODE_SAFETY_CONE_WEIGHT)->first();
                $barEq = Equipment::where('code', Equipment::CODE_SAFETY_CONE_BAR)->first();

                $route1 = SiteMapLogisticsRoute::create([
                    'site_map_id' => $siteMap->id,
                    'step_number' => 1,
                    'day_phase' => LogisticsDayPhase::Day1Morning->value,
                    'start_time' => '08:00',
                    'end_time' => '09:00',
                    'timing_note' => '通行止め開始前の車両搬入',
                    'operator_label' => '実行委員会',
                    'direction' => LogisticsRouteDirection::CarryIn->value,
                    'title' => '安全規制資材（コーン・バー）一次搬入',
                    'from_point_id' => $storage->id,
                    'to_point_id' => $unloading->id,
                    'color_hex' => LogisticsRouteDirection::CarryIn->defaultColorHex(),
                    'stroke_style' => 'solid',
                    'stroke_width' => 2.60,
                    'waypoints' => [
                        ['x' => 310.0, 'y' => 110.0],
                        ['x' => 345.0, 'y' => 155.0],
                        ['x' => 375.0, 'y' => 240.0],
                    ],
                    'notes' => '軽トラ1台・誘導員1名配置',
                ]);

                $route2 = SiteMapLogisticsRoute::create([
                    'site_map_id' => $siteMap->id,
                    'step_number' => 2,
                    'day_phase' => LogisticsDayPhase::Day1Morning->value,
                    'start_time' => '09:00',
                    'end_time' => '09:45',
                    'timing_note' => '歩行者優先で台車運搬',
                    'operator_label' => '担当班',
                    'direction' => LogisticsRouteDirection::Transfer->value,
                    'title' => '通り沿い展開・本陣設営資材運搬',
                    'from_point_id' => $unloading->id,
                    'to_point_id' => $destination->id,
                    'color_hex' => LogisticsRouteDirection::Transfer->defaultColorHex(),
                    'stroke_style' => 'dashed',
                    'stroke_width' => 2.40,
                    'waypoints' => [
                        ['x' => 375.0, 'y' => 240.0],
                        ['x' => 380.0, 'y' => 360.0],
                        ['x' => 385.0, 'y' => 470.0],
                    ],
                    'notes' => '店舗前搬入動線と干渉しないよう中央寄り通過',
                ]);

                $route3 = SiteMapLogisticsRoute::create([
                    'site_map_id' => $siteMap->id,
                    'step_number' => 3,
                    'day_phase' => LogisticsDayPhase::Day2Evening->value,
                    'start_time' => '17:30',
                    'end_time' => '18:30',
                    'timing_note' => '通行止め解除後に回収車両進入',
                    'operator_label' => '実行委員会',
                    'direction' => LogisticsRouteDirection::CarryOut->value,
                    'title' => '全資機材撤収・倉庫返却搬出',
                    'from_point_id' => $destination->id,
                    'to_point_id' => $storage->id,
                    'color_hex' => LogisticsRouteDirection::CarryOut->defaultColorHex(),
                    'stroke_style' => 'solid',
                    'stroke_width' => 2.60,
                    'waypoints' => [
                        ['x' => 385.0, 'y' => 470.0],
                        ['x' => 405.0, 'y' => 330.0],
                        ['x' => 310.0, 'y' => 110.0],
                    ],
                    'notes' => '員数確認後に倉庫へ格納',
                ]);

                // 年次必要数テーブルに存在する機材を従属機材として紐づけ
                $reqMap = FestivalEditionEquipment::query()
                    ->where('festival_edition_id', $edition->id)
                    ->where('required_quantity', '>', 0)
                    ->pluck('required_quantity', 'equipment_id');

                foreach ([$coneEq, $weightEq, $barEq] as $eq) {
                    if ($eq !== null && isset($reqMap[$eq->id])) {
                        $qty = min(20, (int) $reqMap[$eq->id]);
                        $route1->equipments()->create([
                            'equipment_id' => $eq->id,
                            'quantity' => $qty,
                            'notes' => '一次展開分',
                        ]);
                        $route3->equipments()->create([
                            'equipment_id' => $eq->id,
                            'quantity' => $qty,
                            'notes' => '最終撤収分',
                        ]);
                    }
                }

                SiteMapCallout::create([
                    'site_map_id' => $siteMap->id,
                    'target_route_id' => $route1->id,
                    'show_leader' => true,
                    'anchor_x' => 345.0,
                    'anchor_y' => 155.0,
                    'box_x' => 220.0,
                    'box_y' => 135.0,
                    'box_width' => 86.0,
                    'box_height' => 32.0,
                    'title' => '車両進入制限',
                    'body' => '10:00以降は車両進入禁止。9:45までに荷下ろし完了すること。',
                    'color_theme' => 'amber',
                ]);
            });
        }
    }
}
