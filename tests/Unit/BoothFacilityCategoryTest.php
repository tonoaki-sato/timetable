<?php

namespace Tests\Unit;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\SiteMapShape;
use PHPUnit\Framework\TestCase;

class BoothFacilityCategoryTest extends TestCase
{
    public function test_it_separates_booth_and_facility_cases_cleanly(): void
    {
        $this->assertCount(6, BoothFacilityCategory::boothCases());
        $this->assertCount(8, BoothFacilityCategory::facilityCases());
        $this->assertCount(14, BoothFacilityCategory::cases());

        foreach (BoothFacilityCategory::boothCases() as $case) {
            $this->assertTrue($case->isBooth());
            $this->assertFalse($case->isFacility());
        }

        foreach (BoothFacilityCategory::facilityCases() as $case) {
            $this->assertTrue($case->isFacility());
            $this->assertFalse($case->isBooth());
        }

        $this->assertSame(
            array_merge(BoothFacilityCategory::boothValues(), BoothFacilityCategory::facilityValues()),
            BoothFacilityCategory::values()
        );
    }

    public function test_it_derives_color_theme_and_default_shape_deterministically(): void
    {
        $this->assertSame('red', BoothFacilityCategory::GozaOutdoorCooking->mapColorTheme());
        $this->assertSame('red', BoothFacilityCategory::GozaOutdoorCooking->mapColorTheme(BoothType::KitchenCar));
        $this->assertSame('orange', BoothFacilityCategory::GozaCookedFood->mapColorTheme(BoothType::KitchenCar));
        $this->assertSame('green', BoothFacilityCategory::GozaCookedFood->mapColorTheme(BoothType::Tent));
        $this->assertSame('blue', BoothFacilityCategory::WaterSupply->mapColorTheme());
        $this->assertSame('cyan', BoothFacilityCategory::Headquarters->mapColorTheme());
        $this->assertSame('black', BoothFacilityCategory::GarbageStation->mapColorTheme());

        $this->assertSame(SiteMapShape::WaterSupply, BoothFacilityCategory::WaterSupply->defaultShape());
        $this->assertSame(SiteMapShape::WaterSupply, BoothFacilityCategory::WaterSupply->defaultShape(BoothType::Tent));
        $this->assertSame(SiteMapShape::KitchenCar, BoothFacilityCategory::CorporateBooth->defaultShape(BoothType::KitchenCar));
        $this->assertSame(SiteMapShape::FreeArea, BoothFacilityCategory::GarbageStation->defaultShape());
        $this->assertSame(SiteMapShape::FreeArea, BoothFacilityCategory::SpecialEvent->defaultShape(BoothType::FreeArea));
        $this->assertSame(SiteMapShape::Tent2x15Horiz, BoothFacilityCategory::Headquarters->defaultShape(BoothType::PipeTent));
        $this->assertSame(SiteMapShape::FreeArea, BoothFacilityCategory::Headquarters->defaultShape(BoothType::FreeArea));
        $this->assertSame(SiteMapShape::Tent1x15Vert, BoothFacilityCategory::Headquarters->defaultShape(BoothType::Tent));

        $this->assertTrue(BoothFacilityCategory::WaterSupply->isPictogramSymbol());
        $this->assertFalse(BoothFacilityCategory::Headquarters->isPictogramSymbol());
        $this->assertTrue(BoothFacilityCategory::GozaOutdoorCooking->isHygieneTarget());
        $this->assertFalse(BoothFacilityCategory::GozaCookedFood->isHygieneTarget());
    }
}
