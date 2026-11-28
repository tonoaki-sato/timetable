<?php

namespace Tests\Unit;

use App\Enums\BoothCategory;
use App\Enums\EquipmentCategory;
use App\Enums\Goza\GozaVendorRelationType;
use App\Enums\LayoutItemType;
use App\Models\Equipment;
use App\Models\GozaApplication;
use App\Models\GozaRentalItem;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\Timetable;
use App\Models\Vendor;
use App\Models\VendorRelation;
use App\Services\GozaPlacementValidationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GozaPlacementValidationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected GozaPlacementValidationService $service;

    protected Timetable $timetable;

    protected LayoutMap $map;

    protected LayoutArea $area;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(GozaPlacementValidationService::class);
        $this->timetable = Timetable::factory()->create(['name' => '本祭1日目']);
        $this->map = LayoutMap::create([
            'timetable_id' => $this->timetable->id,
            'name' => '商店街配置図',
        ]);
        $this->area = LayoutArea::create([
            'name' => 'A列東側',
            'display_order' => 10,
            'is_active' => true,
        ]);
    }

    public function test_detects_avoid_proximity_prefer_adjacent_three_side_screen_and_in_store_handwash(): void
    {
        $vendorA = Vendor::factory()->create(['name' => '店舗A', 'is_roadside' => true, 'roadside_landmark' => '商店街A前']);
        $vendorB = Vendor::factory()->create(['name' => '店舗B']);
        $vendorC = Vendor::factory()->create(['name' => '店舗C']);

        VendorRelation::create([
            'vendor_id' => $vendorA->id,
            'related_vendor_id' => $vendorB->id,
            'relation_type' => GozaVendorRelationType::Avoid->value,
            'reason' => '競合商材のため距離確保',
        ]);

        VendorRelation::create([
            'vendor_id' => $vendorB->id,
            'related_vendor_id' => $vendorC->id,
            'relation_type' => GozaVendorRelationType::PreferAdjacent->value,
            'reason' => '電源共用希望',
        ]);

        // 三方幕必須だが貸出・持参ともになしの申込
        $appMissingScreen = GozaApplication::factory()->create([
            'vendor_id' => $vendorA->id,
            'needs_three_side_screen' => true,
            'brings_own_screen' => false,
            'has_in_store_handwash' => true,
            'consultation_memo' => '搬入時に台車使用',
        ]);

        // 三方幕を正しくレンタル済みの申込
        $screenEquip = Equipment::factory()->committee()->create([
            'category' => EquipmentCategory::GozaScreen->value,
        ]);
        $screenRental = GozaRentalItem::factory()->create([
            'equipment_id' => $screenEquip->id,
        ]);
        $appWithScreen = GozaApplication::factory()->create([
            'vendor_id' => $vendorB->id,
            'needs_three_side_screen' => true,
            'brings_own_screen' => false,
        ]);
        $appWithScreen->equipments()->create([
            'goza_rental_item_id' => $screenRental->id,
            'requested_qty' => 1,
            'unit_price' => 1500,
            'unit_pack_size' => 1,
            'unit_label' => 'セット',
            'subtotal_fee' => 1500,
        ]);

        // A01(店舗A) と A03(店舗B) → 相性NG近接 (コード差 2 <= 3)
        // A03(店舗B) と A04(店舗C) → 隣接希望達成 (コード差 1)
        LayoutItem::create([
            'layout_map_id' => $this->map->id,
            'layout_area_id' => $this->area->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A01',
            'vendor_id' => $vendorA->id,
            'goza_application_id' => $appMissingScreen->id,
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'status' => 'confirmed',
            'has_in_store_handwash' => true,
        ]);

        LayoutItem::create([
            'layout_map_id' => $this->map->id,
            'layout_area_id' => $this->area->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A03',
            'vendor_id' => $vendorB->id,
            'goza_application_id' => $appWithScreen->id,
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'status' => 'confirmed',
        ]);

        LayoutItem::create([
            'layout_map_id' => $this->map->id,
            'layout_area_id' => $this->area->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'A04',
            'vendor_id' => $vendorC->id,
            'category' => BoothCategory::GozaGeneralGoods->value,
            'status' => 'confirmed',
        ]);

        $result = $this->service->validateForTimetable($this->timetable);

        $this->assertSame(1, $result['summary']['avoid_count']);
        $this->assertSame(1, $result['summary']['prefer_total_count']);
        $this->assertSame(0, $result['summary']['prefer_unmet_count']);
        $this->assertTrue($result['prefer_adjacent_guides'][0]['is_satisfied']);
        $this->assertSame(1, $result['summary']['screen_warning_count']);
        $this->assertSame('A01', $result['screen_warnings'][0]['item']->code);
        $this->assertSame(1, $result['summary']['in_store_handwash_count']);
        $this->assertSame(1, $result['summary']['roadside_count']);
    }

    public function test_mixed_category_application_does_not_flag_non_cooking_booths_for_three_side_screen(): void
    {
        $vendor = Vendor::factory()->create(['name' => '混在店舗']);
        $appMixed = GozaApplication::factory()->create([
            'vendor_id' => $vendor->id,
            'needs_three_side_screen' => true,
            'brings_own_screen' => false,
        ]);

        // 現地調理コマと一般物販コマが混在する場合、警告対象は現地調理コマのみ
        LayoutItem::create([
            'layout_map_id' => $this->map->id,
            'layout_area_id' => $this->area->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'B01',
            'vendor_id' => $vendor->id,
            'goza_application_id' => $appMixed->id,
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'status' => 'confirmed',
        ]);

        LayoutItem::create([
            'layout_map_id' => $this->map->id,
            'layout_area_id' => $this->area->id,
            'item_type' => LayoutItemType::Booth,
            'code' => 'B02',
            'vendor_id' => $vendor->id,
            'goza_application_id' => $appMixed->id,
            'category' => BoothCategory::GozaGeneralGoods->value,
            'status' => 'confirmed',
        ]);

        $resMissing = $this->service->validateForTimetable($this->timetable);
        $this->assertSame(1, $resMissing['summary']['screen_warning_count']);
        $this->assertSame('B01', $resMissing['screen_warnings'][0]['item']->code);

        // セット付属（subtotal_fee=0, bundled_qty=1）で三方幕明細が登録されると警告が解消すること
        $screenEquip = Equipment::factory()->committee()->create([
            'category' => EquipmentCategory::GozaScreen->value,
        ]);
        $screenRental = GozaRentalItem::factory()->create([
            'equipment_id' => $screenEquip->id,
        ]);
        $appMixed->equipments()->create([
            'goza_rental_item_id' => $screenRental->id,
            'requested_qty' => 1,
            'bundled_qty' => 1,
            'unit_price' => 1000,
            'unit_pack_size' => 1,
            'unit_label' => '枚',
            'subtotal_fee' => 0,
        ]);

        $resCovered = $this->service->validateForTimetable($this->timetable);
        $this->assertSame(0, $resCovered['summary']['screen_warning_count']);
    }
}
