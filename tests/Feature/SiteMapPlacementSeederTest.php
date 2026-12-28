<?php

namespace Tests\Feature;

use App\Enums\SiteMapShape;
use App\Enums\SiteMapType;
use App\Enums\VisitorMap\VisitorMapPaperSize;
use App\Enums\VisitorMap\VisitorMapSection;
use App\Enums\VisitorMap\VisitorSpotToiletType;
use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Models\VisitorMap;
use App\Models\VisitorMapFacility;
use App\Models\VisitorMapSpot;
use Database\Seeders\AreaSeeder;
use Database\Seeders\BoothFacilityMasterSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\FestivalEditionSeeder;
use Database\Seeders\Goza2026RosterSeeder;
use Database\Seeders\GozaMasterSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\LocationTypeSeeder;
use Database\Seeders\SectionSeeder;
use Database\Seeders\SiteBaseMapSeeder;
use Database\Seeders\SiteMapPlacementSeeder;
use Database\Seeders\StaffSeeder;
use Database\Seeders\TimetableSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteMapPlacementSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * SiteMapPlacementSeeder が第34回・第35回1日目の配置データを全件マスター紐づけで登録すること
     */
    public function test_site_map_placement_seeder_seeds_all_placements_correctly(): void
    {
        $this->seed([
            UserSeeder::class,
            StaffSeeder::class,
            SectionSeeder::class,
            FestivalEditionSeeder::class,
            TimetableSeeder::class,
            LocationTypeSeeder::class,
            LocationSeeder::class,
            EquipmentSeeder::class,
            GozaMasterSeeder::class,
            AreaSeeder::class,
            BoothFacilityMasterSeeder::class,
            Goza2026RosterSeeder::class,
            SiteBaseMapSeeder::class,
            SiteMapPlacementSeeder::class,
        ]);

        $this->assertSame(0, SiteMapPlacement::whereNull('booth_facility_master_id')->count());

        $timetable2026 = Timetable::where('target_date', '2026-10-11')
            ->where('name', '第34回保土ケ谷宿場まつり（1日目）')
            ->firstOrFail();
        $timetable2027 = Timetable::where('target_date', '2027-10-10')
            ->where('name', '第35回保土ケ谷宿場まつり（1日目）')
            ->firstOrFail();
        $baseMap2026 = SiteBaseMap::where('cad_version', '260813')
            ->where('svg_path', 'maps/shopping_street_base_map_260813.svg')
            ->firstOrFail();
        $baseMap2027 = SiteBaseMap::where('cad_version', '261228')
            ->where('svg_path', 'maps/shopping_street_base_map_261228.svg')
            ->firstOrFail();
        $baseMap261227 = SiteBaseMap::where('cad_version', '261227')
            ->where('svg_path', 'maps/shopping_street_base_map_261227.svg')
            ->firstOrFail();
        $siteMap2026 = SiteMap::where('festival_edition_id', $timetable2026->festival_edition_id)
            ->where('map_type', SiteMapType::BoothFacility->value)
            ->where('site_base_map_id', $baseMap2026->id)
            ->firstOrFail();
        $siteMap2027 = SiteMap::where('festival_edition_id', $timetable2027->festival_edition_id)
            ->where('map_type', SiteMapType::BoothFacility->value)
            ->where('site_base_map_id', $baseMap2027->id)
            ->firstOrFail();

        $placements2026All = SiteMapPlacement::with(['boothFacilityMaster.vendor', 'boothFacilityMaster.area'])
            ->where('site_map_id', $siteMap2026->id)
            ->whereHas('boothFacilityMaster', static fn ($q) => $q->where('festival_edition_id', $timetable2026->festival_edition_id))
            ->get();

        $placements2026 = $placements2026All
            ->filter(static fn (SiteMapPlacement $p): bool => $p->code !== null)
            ->keyBy(static fn (SiteMapPlacement $p): string => (string) $p->code);

        $placements2027 = SiteMapPlacement::with(['boothFacilityMaster.vendor', 'boothFacilityMaster.area'])
            ->where('site_map_id', $siteMap2027->id)
            ->whereHas('boothFacilityMaster', static fn ($q) => $q->where('festival_edition_id', $timetable2027->festival_edition_id))
            ->get()
            ->keyBy(static fn (SiteMapPlacement $p): string => (string) $p->code);

        $this->assertSame(114, $placements2026All->count());
        $this->assertSame(104, $placements2026->count());
        $this->assertSame(0, $placements2027->count());
        $this->assertSame(132, SiteMapPlacement::count());
        $this->assertSame($baseMap2027->id, $siteMap2027->site_base_map_id);

        // キッズ村白地図マスターおよび開催年次ごとのキッズ村統合図面を検証
        $this->assertSame(4, SiteBaseMap::count());
        $this->assertSame(
            ['260813', '261216', '261227', '261228'],
            SiteBaseMap::orderBy('id')->pluck('cad_version')->all()
        );
        $this->assertFalse($baseMap2026->is_default);
        $this->assertTrue($baseMap2026->is_active);
        $this->assertFalse($baseMap261227->is_default);
        $this->assertTrue($baseMap261227->is_active);
        $this->assertTrue($baseMap2027->is_default);
        $this->assertTrue($baseMap2027->is_active);
        $this->assertSame('maps/shopping_street_base_map_261228.pdf', $baseMap2027->pdf_path);
        $kidsBaseMap = SiteBaseMap::where('cad_version', '261216')
            ->where('svg_path', 'maps/kids_village_base_map_261216.svg')
            ->firstOrFail();
        $this->assertFalse($kidsBaseMap->is_default);
        $this->assertTrue($kidsBaseMap->is_active);
        $this->assertSame('0 0 842 1191', $kidsBaseMap->viewbox);

        foreach (FestivalEdition::all() as $edition) {
            $isEdition34 = (int) $edition->year === 2026;
            $expectedKidsTitle = 'ブース・設備配置図 キッズ村';
            $kidsSiteMap = SiteMap::where('festival_edition_id', $edition->id)
                ->where('site_base_map_id', $kidsBaseMap->id)
                ->where('map_type', SiteMapType::BoothFacility->value)
                ->where('title', $expectedKidsTitle)
                ->first();
            $this->assertNotNull($kidsSiteMap, "キッズ村統合図面（{$edition->name}）が登録されていること");
            $this->assertSame($isEdition34 ? 18 : 0, $kidsSiteMap->placements()->count());
        }

        // 主データとの結合および Presenter 動的導出の検証（第34回 2026年）
        $pA51 = $placements2026->get('A51');
        $this->assertNotNull($pA51);
        $this->assertSame(SiteMapShape::BoothWithTent, $pA51->presenter()->effectiveShape());
        $this->assertSame('A51', $pA51->presenter()->displayText());

        $pHq01 = $placements2026->get('HQ-01');
        $this->assertNotNull($pHq01);
        $this->assertSame(SiteMapShape::Tent1x15Vert, $pHq01->presenter()->effectiveShape());
        $this->assertSame('blue', $pHq01->color_override);
        $this->assertSame('本陣', $pHq01->presenter()->displayText());

        $pKc01 = $placements2026->get('KC-01');
        $this->assertNotNull($pKc01);
        $this->assertSame('orange', $pKc01->color_override);

        $stagePlacement = $placements2026All->first(
            static fn (SiteMapPlacement $p): bool => $p->boothFacilityMaster?->name === 'ステージ'
        );
        $this->assertNotNull($stagePlacement);

        $pGarbage = $placements2026->get('GARBAGE-01');
        $this->assertNotNull($pGarbage);
        $this->assertSame(SiteMapShape::FreeArea, $pGarbage->presenter()->effectiveShape());
        $this->assertSame('blue', $pGarbage->color_override);
        $this->assertSame('ごみ集積場', $pGarbage->presenter()->displayText());

        $pTax06 = $placements2026->get('TAX-06');
        $this->assertNotNull($pTax06);
        $this->assertSame('保土ヶ谷宿 歴史展示②', $pTax06->presenter()->displayText());

        // 給水設備ピクトグラム（W-01〜W-05）の検証
        foreach (['W-01', 'W-02', 'W-03', 'W-04', 'W-05'] as $waterCode) {
            $waterPlacement = $placements2026->get($waterCode);
            $this->assertNotNull($waterPlacement, "Missing water placement {$waterCode}");
            $this->assertSame(SiteMapShape::WaterSupply, $waterPlacement->presenter()->effectiveShape());
            $this->assertSame('blue', $waterPlacement->presenter()->colorTheme());
            $this->assertSame($waterCode, $waterPlacement->presenter()->displayText());
        }
    }

    /**
     * SiteMapPlacementSeeder を複数回実行しても冪等性が保たれること
     */
    public function test_site_map_placement_seeder_is_idempotent(): void
    {
        $this->seed([
            UserSeeder::class,
            StaffSeeder::class,
            SectionSeeder::class,
            FestivalEditionSeeder::class,
            TimetableSeeder::class,
            LocationTypeSeeder::class,
            LocationSeeder::class,
            EquipmentSeeder::class,
            GozaMasterSeeder::class,
            AreaSeeder::class,
            BoothFacilityMasterSeeder::class,
            Goza2026RosterSeeder::class,
            SiteBaseMapSeeder::class,
            SiteMapPlacementSeeder::class,
        ]);
        $firstCount = SiteMapPlacement::count();
        $firstSiteMapCount = SiteMap::count();
        $this->assertSame(132, $firstCount);

        $this->seed(SiteBaseMapSeeder::class);
        $this->seed(SiteMapPlacementSeeder::class);
        $this->assertSame($firstCount, SiteMapPlacement::count());
        $this->assertSame($firstSiteMapCount, SiteMap::count());
        $this->assertSame(4, SiteBaseMap::count());
    }

    /**
     * DatabaseSeeder 全体を実行した際に白地図配置・来場者マップが台帳と正しく紐づきシードされること
     */
    public function test_database_seeder_runs_site_map_placement_seeder_successfully(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(132, SiteMapPlacement::count());
        $this->assertSame(0, SiteMapPlacement::whereNull('booth_facility_master_id')->count());
        $this->assertSame(4, SiteBaseMap::count());
        $this->assertSame(4, SiteMap::whereHas('siteBaseMap', static fn ($q) => $q->where('cad_version', '261216'))->count());

        $timetable2026 = Timetable::where('target_date', '2026-10-11')->firstOrFail();
        $timetable2027 = Timetable::where('target_date', '2027-10-10')->firstOrFail();

        $baseMap2026 = SiteBaseMap::where('cad_version', '260813')->firstOrFail();
        $baseMap2027 = SiteBaseMap::where('cad_version', '261228')->firstOrFail();
        $logistics2026 = SiteMap::where('festival_edition_id', $timetable2026->festival_edition_id)
            ->where('map_type', SiteMapType::LogisticsRoute->value)
            ->where('title', '搬入・搬出経路図')
            ->firstOrFail();
        $logistics2027 = SiteMap::where('festival_edition_id', $timetable2027->festival_edition_id)
            ->where('map_type', SiteMapType::LogisticsRoute->value)
            ->where('title', '搬入・搬出経路図')
            ->firstOrFail();
        $this->assertSame($baseMap2026->id, $logistics2026->site_base_map_id);
        $this->assertSame($baseMap2027->id, $logistics2027->site_base_map_id);

        $this->assertSame(132, SiteMapPlacement::whereHas('boothFacilityMaster', static fn ($q) => $q->where('festival_edition_id', $timetable2026->festival_edition_id))->count());
        $this->assertSame(0, SiteMapPlacement::whereHas('boothFacilityMaster', static fn ($q) => $q->where('festival_edition_id', $timetable2027->festival_edition_id))->count());

        $visitorMap = VisitorMap::firstOrFail();
        $this->assertSame(VisitorMapPaperSize::A4, $visitorMap->paper_size);
        $this->assertSame('※天候等により内容は変更になる場合があります', $visitorMap->footer_note);
        $this->assertSame(78, VisitorMapSpot::count());
        $this->assertSame(6, VisitorMapFacility::count());
        $this->assertSame(4, VisitorMapFacility::whereNull('booth_facility_master_id')->count());
        $this->assertSame(2, VisitorMapFacility::whereNotNull('booth_facility_master_id')->count());
        $kc04Spot = VisitorMapSpot::where('booth_code', 'KC-04')->firstOrFail();
        $this->assertSame('牽引車カフェ', $kc04Spot->name);
        $this->assertNull($kc04Spot->booth_facility_master_id);
        $this->assertDatabaseMissing('visitor_map_spots', ['name' => '新規スポット']);

        $ss03Spot = VisitorMapSpot::where('booth_code', 'SS-03')->firstOrFail();
        $this->assertSame('S&Sブース', $ss03Spot->name);
        $this->assertSame(34, $ss03Spot->pin_number);
        $this->assertSame(VisitorMapSection::North, $ss03Spot->map_section);
        $this->assertSame(VisitorSpotToiletType::Free, $ss03Spot->toilet_type);
        $this->assertTrue((bool) $ss03Spot->has_nursing_room);

        $paSpot = VisitorMapSpot::where('booth_code', 'SP-03')->firstOrFail();
        $this->assertSame('PAブース', $paSpot->name);
        $this->assertSame(78, $paSpot->pin_number);
        $this->assertFalse((bool) $paSpot->show_on_map);
        $this->assertFalse((bool) $paSpot->show_in_card_list);

        foreach (['A19-20', 'A03', 'B05'] as $paidToiletCode) {
            $paidSpot = VisitorMapSpot::where('booth_code', $paidToiletCode)->firstOrFail();
            $this->assertSame(VisitorSpotToiletType::Paid, $paidSpot->toilet_type, "{$paidToiletCode} should have toilet_type=paid");
        }

        $edenSpot = VisitorMapSpot::where('booth_code', 'SS-02')->firstOrFail();
        $this->assertSame('横浜エデンの園', $edenSpot->name);
        $this->assertSame(VisitorMapSection::South, $edenSpot->map_section);
        $this->assertSame(77, $edenSpot->pin_number);

        $paidToiletFacility = VisitorMapFacility::where('map_section', 'south')->where('facility_kind', 'toilet_paid')->firstOrFail();
        $this->assertEqualsWithDelta(886.67, (float) $paidToiletFacility->pos_x, 0.01);
        $this->assertEqualsWithDelta(60.67, (float) $paidToiletFacility->pos_y, 0.01);

        $southNursingFacility = VisitorMapFacility::where('map_section', 'south')->where('facility_kind', 'nursing')->firstOrFail();
        $this->assertEqualsWithDelta(927.76, (float) $southNursingFacility->pos_x, 0.01);
        $this->assertEqualsWithDelta(60.67, (float) $southNursingFacility->pos_y, 0.01);

        $hqFacility = VisitorMapFacility::where('map_section', 'north')->where('facility_kind', 'headquarters')->firstOrFail();
        $this->assertEqualsWithDelta(476.29, (float) $hqFacility->pos_x, 0.01);
        $this->assertEqualsWithDelta(188.0, (float) $hqFacility->pos_y, 0.01);
    }
}
