<?php

namespace Tests\Unit;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\SiteMapShape;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteMapPlacementPresenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_street_booth_locks_display_text_and_identifies_hygiene_target(): void
    {
        $edition = FestivalEdition::factory()->create();
        $baseMap = SiteBaseMap::factory()->create();
        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $baseMap->id,
        ]);
        $area = Area::factory()->create(['name' => 'メイン通りA列']);
        $vendor = Vendor::factory()->create(['name' => '焼鳥ほどがや']);

        $master = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => '焼鳥ほどがや',
            'category' => BoothFacilityCategory::GozaOutdoorCooking,
            'booth_type' => BoothType::Tent->value,
            'vendor_id' => $vendor->id,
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

        $placement->load('boothFacilityMaster.vendor');

        $presenter = $placement->presenter();
        $this->assertTrue($presenter->isDisplayTextLocked());
        $this->assertSame('A05', $presenter->displayText());
        $this->assertSame('A05', $presenter->toApiArray()['code']);
        $this->assertArrayNotHasKey('code', $presenter->toApiArray()['booth_facility_master']);
        $this->assertSame('red', $presenter->colorTheme());
        $this->assertTrue($presenter->isHygieneTarget());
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

    public function test_color_override_overrides_default_theme_except_for_pictograms(): void
    {
        $edition = FestivalEdition::factory()->create();
        $baseMap = SiteBaseMap::factory()->create();
        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $baseMap->id,
        ]);

        $boothMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => 'カラー上書きテスト',
            'category' => BoothFacilityCategory::GozaGeneralGoods,
            'booth_type' => BoothType::Tent->value,
        ]);

        $placement = SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $boothMaster->id,
            'shape' => SiteMapShape::BoothWithTent,
            'color_override' => 'orange',
            'pos_x' => 100.0,
            'pos_y' => 100.0,
        ]);
        $placement->load('boothFacilityMaster');

        $this->assertSame('black', $placement->presenter()->defaultColorTheme());
        $this->assertSame('orange', $placement->presenter()->colorTheme());
        $this->assertSame('orange', $placement->presenter()->toApiArray()['color_override']);
        $this->assertSame('black', $placement->presenter()->toApiArray()['default_color_theme']);

        $placement->color_override = '#7C3AED';
        $this->assertSame('#7c3aed', $placement->presenter()->colorTheme());

        $placement->color_override = null;
        $this->assertSame('black', $placement->presenter()->colorTheme());

        $waterMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'name' => '水道テスト',
            'category' => BoothFacilityCategory::WaterSupply,
        ]);
        $waterPlacement = SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $waterMaster->id,
            'shape' => SiteMapShape::WaterSupply,
            'color_override' => 'red',
            'pos_x' => 200.0,
            'pos_y' => 200.0,
        ]);
        $waterPlacement->load('boothFacilityMaster');

        $this->assertSame('blue', $waterPlacement->presenter()->colorTheme());
        $this->assertNull($waterPlacement->presenter()->toApiArray()['color_override']);
    }
}
