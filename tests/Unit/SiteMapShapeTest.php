<?php

namespace Tests\Unit;

use App\Enums\SiteMapShape;
use PHPUnit\Framework\TestCase;

class SiteMapShapeTest extends TestCase
{
    public function test_selectable_cases_exclude_pictogram_shapes(): void
    {
        $selectable = SiteMapShape::selectableCases();

        foreach ($selectable as $shape) {
            $this->assertFalse($shape->isPictogram());
        }

        $this->assertContains(SiteMapShape::BoothStandard, $selectable);
        $this->assertContains(SiteMapShape::FreeArea, $selectable);
        $this->assertNotContains(SiteMapShape::WaterSupply, $selectable);
        $this->assertNotContains(SiteMapShape::ToiletPaid, $selectable);
    }

    public function test_hygiene_zindex_and_metadata_rules(): void
    {
        $this->assertTrue(SiteMapShape::WaterSupply->hasHygieneCircle());
        $this->assertFalse(SiteMapShape::ToiletFree->hasHygieneCircle());

        $this->assertSame(5, SiteMapShape::FreeArea->zIndex());
        $this->assertSame(10, SiteMapShape::BoothStandard->zIndex());
        $this->assertSame(30, SiteMapShape::WaterSupply->zIndex());

        $this->assertFalse(SiteMapShape::WaterSupply->isRotatable());
        $this->assertTrue(SiteMapShape::Tent2x15Horiz->isRotatable());

        $allMeta = SiteMapShape::allMetadataByKey();
        $this->assertArrayHasKey('booth_with_tent', $allMeta);
        $this->assertArrayHasKey('water_supply', $allMeta);
        $this->assertSame(13.86, $allMeta['booth_with_tent']['default_width']);
    }
}
