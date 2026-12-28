<?php

namespace Tests\Feature;

use App\Enums\SiteMapType;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapBarricade;
use App\Models\SiteMapCallout;
use App\Models\SiteMapCone;
use App\Models\SiteMapConeBar;
use App\Models\Timetable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\FestivalEditionSeeder;
use Database\Seeders\SectionSeeder;
use Database\Seeders\SiteBaseMapSeeder;
use Database\Seeders\SiteMapConeSeeder;
use Database\Seeders\StaffSeeder;
use Database\Seeders\TimetableSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteMapConeSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * SiteMapConeSeeder が第34回・第35回1日目のカラーコーン・コーンバー・バリケード配置データを正しく登録すること
     */
    public function test_cone_map_seeder_seeds_all_records_correctly(): void
    {
        $this->seed([
            UserSeeder::class,
            StaffSeeder::class,
            SectionSeeder::class,
            FestivalEditionSeeder::class,
            TimetableSeeder::class,
            EquipmentSeeder::class,
            SiteBaseMapSeeder::class,
            SiteMapConeSeeder::class,
        ]);

        $this->assertSame(204, SiteMapCone::count());
        $this->assertSame(93, SiteMapConeBar::count());
        $this->assertSame(4, SiteMapBarricade::count());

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

        $siteMap2026 = SiteMap::where('festival_edition_id', $timetable2026->festival_edition_id)
            ->where('map_type', SiteMapType::Cone->value)
            ->where('site_base_map_id', $baseMap2026->id)
            ->firstOrFail();
        $siteMap2027 = SiteMap::where('festival_edition_id', $timetable2027->festival_edition_id)
            ->where('map_type', SiteMapType::Cone->value)
            ->where('site_base_map_id', $baseMap2027->id)
            ->firstOrFail();

        $this->assertSame(88, SiteMapCone::where('site_map_id', $siteMap2026->id)->count());
        $this->assertSame(46, SiteMapConeBar::where('site_map_id', $siteMap2026->id)->count());
        $this->assertSame(2, SiteMapBarricade::where('site_map_id', $siteMap2026->id)->count());

        $this->assertSame(90, SiteMapCone::where('site_map_id', $siteMap2027->id)->count());
        $this->assertSame(47, SiteMapConeBar::where('site_map_id', $siteMap2027->id)->count());
        $this->assertSame(2, SiteMapBarricade::where('site_map_id', $siteMap2027->id)->count());
        $this->assertSame(1, SiteMapCallout::where('site_map_id', $siteMap2027->id)->count());
        $this->assertDatabaseHas('site_map_callouts', [
            'site_map_id' => $siteMap2027->id,
            'title' => '注意事項',
        ]);

        $kidsConeMap2026 = SiteMap::where('festival_edition_id', $timetable2026->festival_edition_id)
            ->where('map_type', SiteMapType::Cone->value)
            ->where('title', 'カラーコーン配置図 キッズ村')
            ->firstOrFail();
        $this->assertSame(13, SiteMapCone::where('site_map_id', $kidsConeMap2026->id)->count());

        $kidsConeMap2027 = SiteMap::where('festival_edition_id', $timetable2027->festival_edition_id)
            ->where('map_type', SiteMapType::Cone->value)
            ->where('title', 'カラーコーン配置図 キッズ村')
            ->firstOrFail();
        $this->assertSame(13, SiteMapCone::where('site_map_id', $kidsConeMap2027->id)->count());

        $coneIds = SiteMapCone::pluck('id')->all();
        foreach (SiteMapConeBar::all() as $bar) {
            $this->assertContains($bar->start_cone_id, $coneIds);
            $this->assertContains($bar->end_cone_id, $coneIds);
        }

        $this->assertDatabaseHas('site_map_cones', [
            'site_map_id' => $siteMap2027->id,
            'pos_x' => 370.04,
            'pos_y' => 167.32,
            'color' => 'red',
            'group_key' => 'ea96dafd-62d4-416b-9988-abe64cc8e72f',
        ]);
        $this->assertDatabaseHas('site_map_cones', [
            'site_map_id' => $siteMap2026->id,
            'pos_x' => 370.04,
            'pos_y' => 167.32,
            'color' => 'red',
            'group_key' => 'ea96dafd-62d4-416b-9988-abe64cc8e72f',
        ]);
        $this->assertDatabaseHas('site_map_barricades', [
            'site_map_id' => $siteMap2027->id,
            'barricade_type' => 'resin_pipe',
            'pos_x' => 711.45,
            'pos_y' => 1073.56,
            'rotation' => 0,
        ]);
        $this->assertDatabaseHas('site_map_barricades', [
            'site_map_id' => $siteMap2026->id,
            'barricade_type' => 'resin_pipe',
            'pos_x' => 340.27,
            'pos_y' => 64.73,
            'rotation' => 0,
        ]);
    }

    /**
     * SiteMapConeSeeder を複数回実行しても冪等性が保たれること
     */
    public function test_cone_map_seeder_is_idempotent(): void
    {
        $this->seed([
            UserSeeder::class,
            StaffSeeder::class,
            SectionSeeder::class,
            FestivalEditionSeeder::class,
            TimetableSeeder::class,
            EquipmentSeeder::class,
            SiteBaseMapSeeder::class,
            SiteMapConeSeeder::class,
        ]);

        $this->assertSame(204, SiteMapCone::count());
        $this->assertSame(93, SiteMapConeBar::count());
        $this->assertSame(4, SiteMapBarricade::count());

        $this->seed(SiteMapConeSeeder::class);

        $this->assertSame(204, SiteMapCone::count());
        $this->assertSame(93, SiteMapConeBar::count());
        $this->assertSame(4, SiteMapBarricade::count());
    }

    /**
     * DatabaseSeeder 全体を実行した際にカラーコーン配置データが正しくシードされること
     */
    public function test_database_seeder_runs_cone_map_seeder_successfully(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(204, SiteMapCone::count());
        $this->assertSame(93, SiteMapConeBar::count());
        $this->assertSame(4, SiteMapBarricade::count());
    }
}
