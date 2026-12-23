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
        $baseMap = SiteBaseMap::where('cad_version', '260813')
            ->where('svg_path', 'maps/shopping_street_base_map_260813.svg')
            ->first() ?? SiteBaseMap::where('is_active', true)->first();

        if (! $baseMap) {
            return;
        }

        $editions = FestivalEdition::query()->orderBy('edition_number')->get();
        if ($editions->isEmpty()) {
            return;
        }

        $adminUserId = User::query()->orderBy('id')->value('id');

        foreach ($editions as $edition) {
            $isEdition34 = (int) $edition->year === 2026;

            DB::transaction(function () use ($edition, $baseMap, $isEdition34, $adminUserId): void {
                $siteMap = SiteMap::updateOrCreate(
                    [
                        'festival_edition_id' => $edition->id,
                        'map_type' => SiteMapType::LogisticsRoute->value,
                        'title' => '搬入・搬出経路図',
                    ],
                    [
                        'site_base_map_id' => $baseMap->id,
                        'updated_by' => $isEdition34 ? $adminUserId : null,
                    ]
                );

                SiteMapCallout::where('site_map_id', $siteMap->id)->delete();
                SiteMapLogisticsRoute::where('site_map_id', $siteMap->id)->delete();
                SiteMapLogisticsPoint::where('site_map_id', $siteMap->id)->delete();

                if ($isEdition34) {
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
