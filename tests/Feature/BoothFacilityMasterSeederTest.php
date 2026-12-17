<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\ParticipationDay;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\BoothFacilityMasterEquipment;
use App\Models\FestivalEdition;
use App\Models\GozaBoothAssignment;
use App\Models\SiteMapPlacement;
use App\Models\Vendor;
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
        $equipmentCountFirst = BoothFacilityMasterEquipment::count();
        $assignmentCountFirst = GozaBoothAssignment::count();
        $placementCountFirst = SiteMapPlacement::count();

        $this->assertSame(8, $areaCountFirst);
        $this->assertDatabaseHas('areas', ['name' => '税務署ステージ']);
        $this->assertDatabaseHas('areas', ['name' => 'S&S建屋内']);
        $this->assertSame(156, $masterCountFirst);
        $this->assertSame(0, BoothFacilityMaster::whereNull('name')->whereNull('vendor_id')->count());
        $this->assertGreaterThan(0, $equipmentCountFirst);
        $this->assertGreaterThan(0, $assignmentCountFirst);
        $this->assertGreaterThan(0, $placementCountFirst);
        $this->assertSame(0, SiteMapPlacement::whereNull('booth_facility_master_id')->count());
        $this->assertSame(0, BoothFacilityMaster::where('participation_days', '!=', ParticipationDay::Both->value)->count());
        $this->assertGreaterThan(0, BoothFacilityMaster::where('category', BoothFacilityCategory::GarbageStation->value)->count());
        $this->assertSame(80, Vendor::count());

        // 第34回（2026年）の個別調整（トイレ・授乳室除外、追加17件、使用機材変更）および第35回（空きコマ整理後32件）の検証
        $edition2026 = FestivalEdition::where('year', 2026)->firstOrFail();
        $edition2027 = FestivalEdition::where('year', 2027)->firstOrFail();
        $this->assertSame(124, BoothFacilityMaster::where('festival_edition_id', $edition2026->id)->count());
        $this->assertSame(32, BoothFacilityMaster::where('festival_edition_id', $edition2027->id)->count());

        foreach (['仮設トイレ（無料）', '公衆トイレ（有料）', '授乳室テント'] as $deletedName) {
            $this->assertDatabaseMissing('booth_facility_masters', [
                'festival_edition_id' => $edition2026->id,
                'name' => $deletedName,
            ]);
        }

        foreach (['帷子茶屋', 'わんぱくパーク', '保ドック', 'ぎんがむら', '村役場', '多目的テント'] as $addedName) {
            $this->assertDatabaseHas('booth_facility_masters', [
                'festival_edition_id' => $edition2026->id,
                'name' => $addedName,
                'participation_days' => ParticipationDay::Both->value,
            ]);
        }

        $hq01 = BoothFacilityMaster::with('equipments.equipment')
            ->where('festival_edition_id', $edition2026->id)
            ->where('name', '本陣①')
            ->firstOrFail();
        $weightQty = $hq01->equipments->first(fn ($item): bool => $item->equipment?->code === 'rental_weight_20kg')?->quantity;
        $this->assertSame(4, $weightQty);

        $hq01Next = BoothFacilityMaster::with('equipments.equipment')
            ->where('festival_edition_id', $edition2027->id)
            ->where('name', '本陣・運営本部')
            ->firstOrFail();
        $tableQtyNext = $hq01Next->equipments->first(fn ($item): bool => $item->equipment?->code === 'goza_table')?->quantity;
        $this->assertSame(2, $tableQtyNext);

        // 2回目実行でも重複増しないこと（べき等性）
        $this->seed($seeders);

        $this->assertSame($areaCountFirst, Area::count());
        $this->assertSame($masterCountFirst, BoothFacilityMaster::count());
        $this->assertSame($equipmentCountFirst, BoothFacilityMasterEquipment::count());
        $this->assertSame($assignmentCountFirst, GozaBoothAssignment::count());
        $this->assertSame($placementCountFirst, SiteMapPlacement::count());
    }
}
