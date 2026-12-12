<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\GozaBoothAssignment;
use App\Models\SiteMapPlacement;
use Database\Seeders\AreaSeeder;
use Database\Seeders\BoothFacilityMasterSeeder;
use Database\Seeders\EquipmentSeeder;
use Database\Seeders\FestivalEditionSeeder;
use Database\Seeders\Goza2026RosterSeeder;
use Database\Seeders\GozaMasterSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\LocationTypeSeeder;
use Database\Seeders\SiteBaseMapSeeder;
use Database\Seeders\SiteMapPlacementSeeder;
use Database\Seeders\TimetableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoothFacilityMasterSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_create_masters_and_placements_idempotently_with_full_linkage(): void
    {
        $seeders = [
            LocationTypeSeeder::class,
            LocationSeeder::class,
            SiteBaseMapSeeder::class,
            AreaSeeder::class,
            FestivalEditionSeeder::class,
            TimetableSeeder::class,
            EquipmentSeeder::class,
            GozaMasterSeeder::class,
            BoothFacilityMasterSeeder::class,
            Goza2026RosterSeeder::class,
            SiteMapPlacementSeeder::class,
        ];

        $this->seed($seeders);

        $areaCountFirst = Area::count();
        $masterCountFirst = BoothFacilityMaster::count();
        $assignmentCountFirst = GozaBoothAssignment::count();
        $placementCountFirst = SiteMapPlacement::count();

        $this->assertGreaterThanOrEqual(6, $areaCountFirst);
        $this->assertGreaterThan(100, $masterCountFirst);
        $this->assertGreaterThan(0, $assignmentCountFirst);
        $this->assertGreaterThan(100, $placementCountFirst);
        $this->assertSame(0, SiteMapPlacement::whereNull('booth_facility_master_id')->count());
        $this->assertGreaterThan(0, BoothFacilityMaster::where('category', BoothFacilityCategory::GarbageStation->value)->count());

        // 2回目実行でも重複増しないこと（べき等性）
        $this->seed($seeders);

        $this->assertSame($areaCountFirst, Area::count());
        $this->assertSame($masterCountFirst, BoothFacilityMaster::count());
        $this->assertSame($assignmentCountFirst, GozaBoothAssignment::count());
        $this->assertSame($placementCountFirst, SiteMapPlacement::count());
    }
}
