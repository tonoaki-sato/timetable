<?php

namespace Tests\Unit;

use App\Enums\BoothFacilityCategory;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Models\BoothFacilityMaster;
use App\Models\SiteMapPlacement;
use App\Services\VisitorMap\SiteMapToVisitorCoordinateMapper;
use PHPUnit\Framework\TestCase;

class SiteMapToVisitorCoordinateMapperTest extends TestCase
{
    public function test_maps_north_and_south_placements_preserving_shukuba_geography(): void
    {
        $mapper = new SiteMapToVisitorCoordinateMapper;

        // 左半面・東側A列 (天王町寄りの北端 -> X小)
        $northA = $mapper->mapFromPlacement(353.94, 123.59);
        $this->assertSame(VisitorMapSection::North, $northA['map_section']);
        $this->assertSame(114.0, $northA['y']);
        $this->assertLessThan(200.0, $northA['x']);

        // 左半面・本陣（西側B列 S&S前駐車場正面）
        $hqItem = new BoothFacilityMaster([
            'code' => 'HQ-01',
            'category' => BoothFacilityCategory::Headquarters->value,
        ]);
        $hqPlacement = new SiteMapPlacement([
            'pos_x' => 284.70,
            'pos_y' => 723.67,
        ]);
        $hqMapped = $mapper->map($hqPlacement, $hqItem);
        $this->assertSame(VisitorMapSection::North, $hqMapped['map_section']);
        $this->assertSame(496.0, $hqMapped['x']);
        $this->assertSame(188.0, $hqMapped['y']);

        // S&S前駐車場（左半面西寄り）
        $ssMapped = $mapper->mapFromPlacement(136.72, 721.56);
        $this->assertSame(VisitorMapSection::North, $ssMapped['map_section']);
        $this->assertGreaterThan(200.0, $ssMapped['x']);
        $this->assertLessThan(520.0, $ssMapped['x']);
        $this->assertGreaterThan(240.0, $ssMapped['y']);

        // 長島（旧北川）駐車場（S&S前より右・下段）
        $kcMapped = $mapper->mapFromPlacement(201.86, 887.34);
        $this->assertSame(VisitorMapSection::North, $kcMapped['map_section']);
        $this->assertGreaterThan(550.0, $kcMapped['x']);
        $this->assertGreaterThan(240.0, $kcMapped['y']);

        // 右半面（南側）・税務署前駐車場
        $taxMapped = $mapper->mapFromPlacement(542.97, 710.67);
        $this->assertSame(VisitorMapSection::South, $taxMapped['map_section']);
        $this->assertGreaterThan(400.0, $taxMapped['x']);
        $this->assertLessThan(730.0, $taxMapped['x']);

        // 右半面（南側）・郵便局側支道 (x=340..394) を西側B列が回避すること
        $bSouthSideRoad = $mapper->mapFromPlacement(684.98, 370.0);
        $this->assertSame(VisitorMapSection::South, $bSouthSideRoad['map_section']);
        $this->assertSame(188.0, $bSouthSideRoad['y']);
        $this->assertTrue($bSouthSideRoad['x'] < 340.0 || $bSouthSideRoad['x'] > 394.0);

        // 左半面・B20 (pos_x=309.72, pos_y=853.38) が長島駐車場ではなく西側B列へ写像されること
        $b20Item = new BoothFacilityMaster(['code' => 'B20']);
        $b20Mapped = $mapper->mapFromPlacement(309.72, 853.38, $b20Item);
        $this->assertSame(VisitorMapSection::North, $b20Mapped['map_section']);
        $this->assertSame(188.0, $b20Mapped['y']);
    }
}
