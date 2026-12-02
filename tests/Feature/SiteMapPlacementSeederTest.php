<?php

namespace Tests\Feature;

use App\Enums\VisitorMap\VisitorMapPaperSize;
use App\Models\SiteBaseMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Models\VisitorMap;
use App\Models\VisitorMapFacility;
use App\Models\VisitorMapSpot;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LaneSeeder;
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
     * SiteMapPlacementSeeder が第34回・第35回1日目の計214件の配置データを正しく登録すること
     */
    public function test_site_map_placement_seeder_seeds_all_placements_correctly(): void
    {
        $this->seed([
            UserSeeder::class,
            StaffSeeder::class,
            LaneSeeder::class,
            TimetableSeeder::class,
            SiteBaseMapSeeder::class,
            SiteMapPlacementSeeder::class,
        ]);

        $this->assertSame(214, SiteMapPlacement::count());

        $timetable2026 = Timetable::where('target_date', '2026-10-11')
            ->where('name', '第34回保土ケ谷宿場まつり（1日目）')
            ->firstOrFail();
        $timetable2027 = Timetable::where('target_date', '2027-10-10')
            ->where('name', '第35回保土ケ谷宿場まつり（1日目）')
            ->firstOrFail();
        $baseMap = SiteBaseMap::where('cad_version', '260813')
            ->where('svg_path', 'maps/shopping_street_base_map_260813.svg')
            ->firstOrFail();

        $this->assertSame(107, SiteMapPlacement::where('timetable_id', $timetable2026->id)
            ->where('site_base_map_id', $baseMap->id)
            ->count());
        $this->assertSame(107, SiteMapPlacement::where('timetable_id', $timetable2027->id)
            ->where('site_base_map_id', $baseMap->id)
            ->count());

        $expectedShapeCounts = [
            'booth_with_tent' => 44,
            'booth_standard' => 37,
            'tent_2x15_horiz' => 10,
            'water_supply' => 5,
            'free_area' => 5,
            'tent_1x15_vert' => 2,
            'tent_2x15_vert' => 2,
            'kitchen_car' => 2,
        ];
        foreach ($expectedShapeCounts as $shapeType => $count) {
            $this->assertSame(
                $count * 2,
                SiteMapPlacement::where('shape_type', $shapeType)->count(),
                "Unexpected count for shape_type: {$shapeType}"
            );
        }

        $this->assertDatabaseHas('site_map_placements', [
            'timetable_id' => $timetable2027->id,
            'display_text' => 'A51',
            'shape_type' => 'booth_with_tent',
            'color_theme' => 'red',
        ]);
        $this->assertDatabaseHas('site_map_placements', [
            'timetable_id' => $timetable2027->id,
            'display_text' => '本陣詰所',
            'shape_type' => 'tent_2x15_horiz',
            'color_theme' => 'cyan',
        ]);
        $this->assertDatabaseHas('site_map_placements', [
            'timetable_id' => $timetable2027->id,
            'display_text' => 'PAブース',
            'shape_type' => 'tent_2x15_horiz',
            'color_theme' => 'black',
        ]);
        $this->assertDatabaseHas('site_map_placements', [
            'timetable_id' => $timetable2027->id,
            'display_text' => '猿回し',
            'shape_type' => 'free_area',
            'color_theme' => 'black',
        ]);
        $this->assertDatabaseHas('site_map_placements', [
            'timetable_id' => $timetable2027->id,
            'display_text' => 'ごみ集積場',
            'shape_type' => 'free_area',
            'color_theme' => 'black',
        ]);
        $this->assertDatabaseHas('site_map_placements', [
            'timetable_id' => $timetable2027->id,
            'display_text' => "人・まち・文化振興会\nゲーム・クイズ",
            'shape_type' => 'tent_2x15_horiz',
            'color_theme' => 'black',
        ]);
        $this->assertDatabaseHas('site_map_placements', [
            'timetable_id' => $timetable2026->id,
            'display_text' => '保土ヶ谷宿 歴史展示②',
            'shape_type' => 'tent_2x15_horiz',
            'color_theme' => 'black',
        ]);

        // 給水設備表示ラベルの検証（2027-10-10 は W-01 が1件・水が4件、2026-10-11 は水が5件）
        $this->assertSame(1, SiteMapPlacement::where('timetable_id', $timetable2027->id)
            ->where('shape_type', 'water_supply')
            ->where('display_text', 'W-01')
            ->count());
        $this->assertSame(4, SiteMapPlacement::where('timetable_id', $timetable2027->id)
            ->where('shape_type', 'water_supply')
            ->where('display_text', '水')
            ->count());
        $this->assertSame(5, SiteMapPlacement::where('timetable_id', $timetable2026->id)
            ->where('shape_type', 'water_supply')
            ->where('display_text', '水')
            ->count());
    }

    /**
     * SiteMapPlacementSeeder を複数回実行しても冪等性が保たれること
     */
    public function test_site_map_placement_seeder_is_idempotent(): void
    {
        $this->seed([
            UserSeeder::class,
            StaffSeeder::class,
            LaneSeeder::class,
            TimetableSeeder::class,
            SiteBaseMapSeeder::class,
            SiteMapPlacementSeeder::class,
        ]);
        $this->assertSame(214, SiteMapPlacement::count());

        $this->seed(SiteMapPlacementSeeder::class);
        $this->assertSame(214, SiteMapPlacement::count());
    }

    /**
     * DatabaseSeeder 全体を実行した際に白地図配置・来場者マップが台帳と正しく紐づきシードされること
     */
    public function test_database_seeder_runs_site_map_placement_seeder_successfully(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(214, SiteMapPlacement::count());
        $this->assertSame(199, SiteMapPlacement::whereNotNull('layout_item_id')->count());

        $timetable2026 = Timetable::where('target_date', '2026-10-11')->firstOrFail();
        $timetable2027 = Timetable::where('target_date', '2027-10-10')->firstOrFail();

        $this->assertSame(100, SiteMapPlacement::where('timetable_id', $timetable2026->id)->whereNotNull('layout_item_id')->count());
        $this->assertSame(99, SiteMapPlacement::where('timetable_id', $timetable2027->id)->whereNotNull('layout_item_id')->count());

        $visitorMap = VisitorMap::firstOrFail();
        $this->assertSame(VisitorMapPaperSize::A4, $visitorMap->paper_size);
        $this->assertSame('※天候等により内容は変更になる場合があります', $visitorMap->footer_note);
        $this->assertSame(74, VisitorMapSpot::count());
        $this->assertSame(6, VisitorMapFacility::count());
        $this->assertDatabaseMissing('visitor_map_spots', ['name' => '新規スポット']);
    }
}
