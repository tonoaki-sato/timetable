<?php

namespace Tests\Unit;

use App\Enums\BoothCategory;
use App\Enums\BoothType;
use App\Enums\FacilityType;
use App\Enums\LayoutItemStatus;
use App\Enums\LayoutItemType;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\SiteBaseMap;
use App\Models\SiteMapIconDefinition;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Services\SiteMap\SiteMapPlacementResolver;
use Database\Seeders\SiteMapIconDefinitionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteMapPlacementResolverTest extends TestCase
{
    use RefreshDatabase;

    protected SiteMapPlacementResolver $resolver;

    protected Timetable $timetable;

    protected LayoutMap $layoutMap;

    protected SiteBaseMap $baseMap;

    protected LayoutArea $areaA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SiteMapIconDefinitionSeeder::class);

        $this->resolver = app(SiteMapPlacementResolver::class);
        $this->timetable = Timetable::factory()->create();
        $this->layoutMap = LayoutMap::create([
            'timetable_id' => $this->timetable->id,
            'name' => 'テスト配置',
        ]);
        $this->baseMap = SiteBaseMap::factory()->asDefault()->create();
        $this->areaA = LayoutArea::create([
            'name' => 'メイン通りA列（東側歩道）',
            'display_order' => 10,
            'is_active' => true,
        ]);
    }

    public function test_resolves_defaults_for_booths_and_facilities_accurately(): void
    {
        $iconDefs = SiteMapIconDefinition::all()->keyBy('icon_key');

        $cookingBooth = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'layout_area_id' => $this->areaA->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A04',
            'name' => '焼きそば屋',
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);
        $resCooking = $this->resolver->resolveDefaultsForLayoutItem($cookingBooth, $iconDefs);
        $this->assertSame('booth_with_tent', $resCooking['shape_type']);
        $this->assertSame('red', $resCooking['color_theme']);
        $this->assertSame('A04', $resCooking['display_text']);
        $this->assertTrue($resCooking['is_display_text_locked']);
        $this->assertTrue($resCooking['is_hygiene_target']);

        $goodsBooth = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'layout_area_id' => $this->areaA->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'B02',
            'name' => '雑貨屋',
            'category' => BoothCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::OpenStall->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);
        $resGoods = $this->resolver->resolveDefaultsForLayoutItem($goodsBooth, $iconDefs);
        $this->assertSame('booth_standard', $resGoods['shape_type']);
        $this->assertSame('black', $resGoods['color_theme']);
        $this->assertSame('B02', $resGoods['display_text']);
        $this->assertTrue($resGoods['is_display_text_locked']);
        $this->assertFalse($resGoods['is_hygiene_target']);

        $kitchenCar = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'KC-01',
            'name' => 'ハングリータイガー',
            'category' => BoothCategory::CorporateBooth->value,
            'booth_type' => BoothType::KitchenCar->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);
        $resKc = $this->resolver->resolveDefaultsForLayoutItem($kitchenCar, $iconDefs);
        $this->assertSame('kitchen_car', $resKc['shape_type']);
        $this->assertSame('orange', $resKc['color_theme']);
        $this->assertSame('ハングリータイガー', $resKc['display_text']);
        $this->assertFalse($resKc['is_display_text_locked']);

        $firstAid = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'item_type' => LayoutItemType::Facility,
            'code' => 'FA-01',
            'name' => '救護所',
            'category' => FacilityType::FirstAid->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);
        $resFirstAid = $this->resolver->resolveDefaultsForLayoutItem($firstAid, $iconDefs);
        $this->assertSame('tent_2x15_horiz', $resFirstAid['shape_type']);
        $this->assertSame('black', $resFirstAid['color_theme']);
        $this->assertSame('救護所', $resFirstAid['display_text']);
        $this->assertFalse($resFirstAid['show_hygiene_circle']);
        $this->assertFalse($resFirstAid['is_display_text_locked']);

        $water = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'item_type' => LayoutItemType::Facility,
            'code' => 'W-01',
            'name' => '給水設備①',
            'category' => FacilityType::WaterSupply->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);
        $resWater = $this->resolver->resolveDefaultsForLayoutItem($water, $iconDefs);
        $this->assertSame('water_supply', $resWater['shape_type']);
        $this->assertSame('blue', $resWater['color_theme']);
        $this->assertSame('W-01', $resWater['display_text']);
        $this->assertTrue($resWater['show_hygiene_circle']);
        $this->assertTrue($resWater['is_display_text_locked']);
        $this->assertSame(30, $resWater['z_index']);
    }

    public function test_auxiliary_shape_identification(): void
    {
        $customImage = SiteMapIconDefinition::create([
            'icon_key' => 'custom_test_png',
            'name' => 'カスタム',
            'category' => 'facility',
            'render_style' => 'image',
            'default_width' => 14.0,
            'default_height' => 14.0,
            'is_preset' => false,
        ]);

        $this->assertTrue($this->resolver->isAuxiliaryShape('free_area'));
        $this->assertTrue($this->resolver->isAuxiliaryShape('area_note'));
        $this->assertTrue($this->resolver->isAuxiliaryShape('custom_test_png', $customImage));
        $this->assertFalse($this->resolver->isAuxiliaryShape('booth_standard'));
        $this->assertFalse($this->resolver->isAuxiliaryShape('water_supply'));
        $this->assertFalse($this->resolver->isAuxiliaryShape('toilet_free'));
    }

    public function test_sync_placements_updates_code_color_and_preserves_custom_unlocked_label(): void
    {
        $streetBooth = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'layout_area_id' => $this->areaA->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A01',
            'category' => BoothCategory::GozaCookedFood->value,
            'booth_type' => BoothType::Tent->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);

        $streetPlacement = SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->baseMap->id,
            'layout_item_id' => $streetBooth->id,
            'shape_type' => 'booth_with_tent',
            'display_text' => 'A01',
            'color_theme' => 'green',
            'pos_x' => 353.94,
            'pos_y' => 123.59,
        ]);

        $streetBooth->update([
            'code' => 'A02',
            'category' => BoothCategory::GozaOutdoorCooking->value,
        ]);
        $this->resolver->syncPlacementsForLayoutItem($streetBooth->fresh(), 'A01', 'A01');

        $streetPlacement->refresh();
        $this->assertSame('A02', $streetPlacement->display_text);
        $this->assertSame('red', $streetPlacement->color_theme);

        // 非ロック（駐車場特設）で図面用改行テキストがある場合、名称変更でもカスタム改行は維持し色のみ同期
        $kcBooth = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'KC-01',
            'name' => '旧キッチンカー',
            'category' => BoothCategory::CorporateBooth->value,
            'booth_type' => BoothType::KitchenCar->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);
        $kcPlacement = SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $this->baseMap->id,
            'layout_item_id' => $kcBooth->id,
            'shape_type' => 'kitchen_car',
            'display_text' => "改行付き\nカスタムラベル",
            'color_theme' => 'orange',
            'pos_x' => 100,
            'pos_y' => 100,
        ]);

        $kcBooth->update([
            'name' => '新キッチンカー',
            'category' => BoothCategory::GozaOutdoorCooking->value,
        ]);
        $this->resolver->syncPlacementsForLayoutItem($kcBooth->fresh(), 'KC-01', '旧キッチンカー');

        $kcPlacement->refresh();
        $this->assertSame("改行付き\nカスタムラベル", $kcPlacement->display_text);
        $this->assertSame('red', $kcPlacement->color_theme);
    }

    public function test_suggest_next_codes_and_preset_matching(): void
    {
        LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'layout_area_id' => $this->areaA->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A05',
            'status' => LayoutItemStatus::Confirmed,
        ]);
        $water = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'item_type' => LayoutItemType::Facility,
            'code' => 'W-01',
            'name' => '給水設備①',
            'category' => FacilityType::WaterSupply->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);
        $hq1 = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'item_type' => LayoutItemType::Facility,
            'code' => 'HQ-01',
            'name' => '本陣・運営本部',
            'category' => FacilityType::Headquarters->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);
        $hq2 = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'item_type' => LayoutItemType::Facility,
            'code' => 'HQ-02',
            'name' => '本陣・運営本部②',
            'category' => FacilityType::Headquarters->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);
        $tax3 = LayoutItem::create([
            'layout_map_id' => $this->layoutMap->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'TAX-03',
            'name' => '白バイ・パトカー展示',
            'category' => BoothCategory::SpecialEvent->value,
            'status' => LayoutItemStatus::Confirmed,
        ]);

        $suggestions = $this->resolver->suggestNextCodes($this->layoutMap, collect([$this->areaA]));
        $this->assertSame('A06', $suggestions['by_area'][$this->areaA->id]);
        $this->assertSame('W-02', $suggestions['by_facility_type'][FacilityType::WaterSupply->value]);
        $this->assertSame('HQ-03', $suggestions['by_facility_type'][FacilityType::Headquarters->value]);

        $items = $this->layoutMap->items()->get();
        $used = [];
        $this->assertSame($water->id, $this->resolver->matchLayoutItemForPreset(['shape_type' => 'water_supply', 'display_text' => '水1'], $items, $used)?->id);
        $this->assertSame($hq1->id, $this->resolver->matchLayoutItemForPreset(['shape_type' => 'tent_1x15_vert', 'display_text' => '本陣'], $items, $used)?->id);
        $this->assertSame($hq2->id, $this->resolver->matchLayoutItemForPreset(['shape_type' => 'tent_1x15_vert', 'display_text' => '本陣'], $items, $used)?->id);
        $this->assertSame($tax3->id, $this->resolver->matchLayoutItemForPreset(['shape_type' => 'free_area', 'display_text' => '白バイ'], $items, $used)?->id);
    }
}
