<?php

namespace Tests\Unit;

use App\Actions\BoothFacility\CopyBoothFacilityMastersAction;
use App\DTOs\CopyBoothFacilityMastersOptionsDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\EquipmentType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\SiteMapShape;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\Equipment;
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

class CopyBoothFacilityMastersActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_copies_masters_equipments_assignments_in_same_edition_and_placements(): void
    {
        $edition = FestivalEdition::factory()->create();
        $otherEdition = FestivalEdition::factory()->create();
        $baseMap = SiteBaseMap::factory()->create();
        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $baseMap->id,
        ]);

        $source = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
        ]);
        $sameEditionTarget = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
        ]);
        $diffEditionTarget = Timetable::factory()->create([
            'festival_edition_id' => $otherEdition->id,
        ]);

        $area = Area::factory()->create(['name' => 'A列']);
        $vendor = Vendor::factory()->create();
        $equipment = Equipment::create([
            'name' => '長机',
            'type' => EquipmentType::Committee->value,
            'unit' => '脚',
        ]);
        $app = GozaApplication::factory()->create([
            'festival_edition_id' => $edition->id,
            'vendor_id' => $vendor->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);

        $boothMaster = BoothFacilityMaster::create([
            'timetable_id' => $source->id,
            'area_id' => $area->id,
            'code' => 'A01',
            'name' => '出店A',
            'category' => BoothFacilityCategory::GozaOutdoorCooking,
            'booth_type' => BoothType::Tent->value,
            'vendor_id' => $vendor->id,
        ]);
        GozaBoothAssignment::create([
            'booth_facility_master_id' => $boothMaster->id,
            'goza_application_id' => $app->id,
            'booth_units' => 1.5,
        ]);

        $hqMaster = BoothFacilityMaster::create([
            'timetable_id' => $source->id,
            'area_id' => $area->id,
            'code' => 'HQ-01',
            'name' => '本陣詰所',
            'category' => BoothFacilityCategory::Headquarters,
        ]);
        $hqMaster->equipments()->create([
            'equipment_id' => $equipment->id,
            'quantity' => 3,
            'notes' => '受付用',
        ]);

        SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $boothMaster->id,
            'shape' => SiteMapShape::BoothWithTent,
            'pos_x' => 353.94,
            'pos_y' => 200.0,
            'width' => 13.86,
            'height' => 13.86,
        ]);

        $action = app(CopyBoothFacilityMastersAction::class);

        // 同一開催回へのコピー（GozaBoothAssignment + SiteMapPlacement 両方引き継ぎ）
        $sameResult = $action->execute(new CopyBoothFacilityMastersOptionsDTO(
            sourceTimetable: $source,
            targetTimetable: $sameEditionTarget,
            overwrite: false,
            copyMapPlacements: true,
        ));

        $this->assertSame(2, $sameResult['masters_count']);
        $this->assertSame(1, $sameResult['placements_count']);

        $copiedBooth = BoothFacilityMaster::where('timetable_id', $sameEditionTarget->id)->where('code', 'A01')->firstOrFail();
        $this->assertNotNull($copiedBooth->gozaBoothAssignment);
        $this->assertSame($app->id, $copiedBooth->gozaBoothAssignment->goza_application_id);
        $this->assertDatabaseHas('site_map_placements', [
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $copiedBooth->id,
        ]);

        $copiedHq = BoothFacilityMaster::where('timetable_id', $sameEditionTarget->id)->where('code', 'HQ-01')->firstOrFail();
        $this->assertSame(1, $copiedHq->equipments()->count());
        $this->assertSame(3, $copiedHq->equipments()->first()->quantity);

        // 異なる開催回へのコピー（GozaBoothAssignmentは引き継がない）
        $diffResult = $action->execute(new CopyBoothFacilityMastersOptionsDTO(
            sourceTimetable: $source,
            targetTimetable: $diffEditionTarget,
            overwrite: false,
            copyMapPlacements: false,
        ));

        $this->assertSame(2, $diffResult['masters_count']);
        $this->assertSame(0, $diffResult['placements_count']);
        $diffBooth = BoothFacilityMaster::where('timetable_id', $diffEditionTarget->id)->where('code', 'A01')->firstOrFail();
        $this->assertNull($diffBooth->gozaBoothAssignment);
    }
}
