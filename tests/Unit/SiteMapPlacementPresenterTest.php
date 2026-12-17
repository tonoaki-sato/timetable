<?php

namespace Tests\Unit;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\SiteMapShape;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaBoothAssignment;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteMapPlacementPresenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_street_booth_locks_display_text_and_delegates_handwash_to_goza_application(): void
    {
        $edition = FestivalEdition::factory()->create();
        $timetable = Timetable::factory()->create(['festival_edition_id' => $edition->id]);
        $baseMap = SiteBaseMap::factory()->create();
        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $baseMap->id,
        ]);
        $area = Area::factory()->create(['name' => 'メイン通りA列']);
        $vendor = Vendor::factory()->create(['name' => '焼鳥ほどがや']);

        $app = GozaApplication::factory()->create([
            'festival_edition_id' => $edition->id,
            'vendor_id' => $vendor->id,
            'status' => GozaApplicationStatus::Approved->value,
            'has_in_store_handwash' => true,
            'fire_usage_type' => GozaFireUsageType::Fire->value,
        ]);

        $master = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => '焼鳥ほどがや',
            'category' => BoothFacilityCategory::GozaOutdoorCooking,
            'booth_type' => BoothType::Tent->value,
            'vendor_id' => $vendor->id,
        ]);

        GozaBoothAssignment::create([
            'booth_facility_master_id' => $master->id,
            'goza_application_id' => $app->id,
            'booth_units' => 1.0,
        ]);

        $placement = SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $master->id,
            'code' => 'A05',
            'shape' => SiteMapShape::BoothWithTent,
            'label_override' => '勝手に上書き',
            'pos_x' => 353.94,
            'pos_y' => 200.0,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $placement->load('boothFacilityMaster.gozaBoothAssignment.gozaApplication', 'boothFacilityMaster.vendor');

        $presenter = $placement->presenter();
        $this->assertTrue($presenter->isDisplayTextLocked());
        $this->assertSame('A05', $presenter->displayText());
        $this->assertSame('A05', $presenter->toApiArray()['code']);
        $this->assertArrayNotHasKey('code', $presenter->toApiArray()['booth_facility_master']);
        $this->assertSame('red', $presenter->colorTheme());
        $this->assertTrue($presenter->isHygieneTarget());
        $this->assertTrue($presenter->hasInStoreHandwash());
    }

    public function test_non_street_booth_allows_label_override_and_pictogram_forces_shape(): void
    {
        $edition = FestivalEdition::factory()->create();
        $baseMap = SiteBaseMap::factory()->create();
        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $baseMap->id,
        ]);

        $taxBooth = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => '防犯協会特設テント',
            'category' => BoothFacilityCategory::SpecialEvent,
            'booth_type' => BoothType::PipeTent->value,
        ]);

        $taxPlacement = SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $taxBooth->id,
            'code' => 'TAX-01',
            'shape' => SiteMapShape::Tent2x15Horiz,
            'label_override' => '防犯',
            'pos_x' => 500.0,
            'pos_y' => 600.0,
            'width' => 25.02,
            'height' => 19.14,
        ]);

        $this->assertFalse($taxPlacement->presenter()->isDisplayTextLocked());
        $this->assertSame('防犯', $taxPlacement->presenter()->displayText());
        $this->assertSame('black', $taxPlacement->presenter()->colorTheme());

        $water = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => '水道1',
            'category' => BoothFacilityCategory::WaterSupply,
        ]);

        $waterPlacement = SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $water->id,
            'code' => 'W-01',
            'shape' => SiteMapShape::FreeArea, // 不正形状が保存されていてもピクトグラムへ強制導出
            'label_override' => '水道テスト',
            'pos_x' => 300.0,
            'pos_y' => 300.0,
            'width' => 6.24,
            'height' => 6.24,
        ]);

        $this->assertSame(SiteMapShape::WaterSupply, $waterPlacement->presenter()->effectiveShape());
        $this->assertSame('W-01', $waterPlacement->presenter()->displayText());
        $this->assertTrue($waterPlacement->presenter()->hasHygieneCircle());
        $this->assertSame(30, $waterPlacement->presenter()->zIndex());
    }
}
