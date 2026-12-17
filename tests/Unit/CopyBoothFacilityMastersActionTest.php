<?php

namespace Tests\Unit;

use App\Actions\BoothFacility\CopyBoothFacilityMastersAction;
use App\DTOs\CopyBoothFacilityMastersOptionsDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\EquipmentType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\ParticipationDay;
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
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CopyBoothFacilityMastersActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_copies_masters_participation_days_equipments_and_placements_between_editions(): void
    {
        $sourceEdition = FestivalEdition::factory()->create();
        $targetEdition = FestivalEdition::factory()->create();
        $noMapTargetEdition = FestivalEdition::factory()->create();

        $baseMap = SiteBaseMap::factory()->create();
        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $sourceEdition->id,
            'site_base_map_id' => $baseMap->id,
            'title' => '会場配置図',
        ]);

        $area = Area::factory()->create(['name' => 'A列']);
        $vendor = Vendor::factory()->create();
        $equipment = Equipment::create([
            'name' => '長机',
            'type' => EquipmentType::Committee->value,
            'unit' => '脚',
        ]);
        $app = GozaApplication::factory()->create([
            'festival_edition_id' => $sourceEdition->id,
            'vendor_id' => $vendor->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);

        $boothMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $sourceEdition->id,
            'area_id' => $area->id,
            'code' => 'A01',
            'name' => '出店A',
            'category' => BoothFacilityCategory::GozaOutdoorCooking,
            'participation_days' => ParticipationDay::Day1->value,
            'booth_type' => BoothType::Tent->value,
            'vendor_id' => $vendor->id,
        ]);
        GozaBoothAssignment::create([
            'booth_facility_master_id' => $boothMaster->id,
            'goza_application_id' => $app->id,
            'booth_units' => 1.5,
        ]);

        $hqMaster = BoothFacilityMaster::create([
            'festival_edition_id' => $sourceEdition->id,
            'area_id' => $area->id,
            'code' => 'HQ-01',
            'name' => '本陣詰所',
            'category' => BoothFacilityCategory::Headquarters,
            'participation_days' => ParticipationDay::Day2->value,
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

        // コピー先にもあらかじめ上書き前のレコードを1件配置しておく（overwrite=false ではスキップされる）
        BoothFacilityMaster::create([
            'festival_edition_id' => $targetEdition->id,
            'area_id' => $area->id,
            'code' => 'A01',
            'name' => '既存出店A',
            'category' => BoothFacilityCategory::GozaGeneralGoods,
            'participation_days' => ParticipationDay::Both->value,
        ]);

        $action = app(CopyBoothFacilityMastersAction::class);

        // overwrite=false: A01はスキップ、HQ-01のみ複製（A01がコピー対象外のため配置も0）
        $skipResult = $action->execute(new CopyBoothFacilityMastersOptionsDTO(
            sourceEdition: $sourceEdition,
            targetEdition: $targetEdition,
            overwrite: false,
            copyMapPlacements: true,
        ));
        $this->assertSame(1, $skipResult['masters_count']);
        $this->assertSame(0, $skipResult['placements_count']);
        $this->assertSame('既存出店A', BoothFacilityMaster::where('festival_edition_id', $targetEdition->id)->where('code', 'A01')->firstOrFail()->name);

        // overwrite=true + copyMapPlacements=true: 全件複製・参加日程保持・GozaBoothAssignment非引き継ぎ・配置図生成＆配置複製
        $overwriteResult = $action->execute(new CopyBoothFacilityMastersOptionsDTO(
            sourceEdition: $sourceEdition,
            targetEdition: $targetEdition,
            overwrite: true,
            copyMapPlacements: true,
        ));

        $this->assertSame(2, $overwriteResult['masters_count']);
        $this->assertSame(1, $overwriteResult['placements_count']);

        $copiedBooth = BoothFacilityMaster::where('festival_edition_id', $targetEdition->id)->where('code', 'A01')->firstOrFail();
        $this->assertSame(ParticipationDay::Day1, $copiedBooth->participation_days);
        $this->assertNull($copiedBooth->gozaBoothAssignment);

        $targetSiteMap = SiteMap::where('festival_edition_id', $targetEdition->id)
            ->where('site_base_map_id', $baseMap->id)
            ->firstOrFail();
        $this->assertDatabaseHas('site_map_placements', [
            'site_map_id' => $targetSiteMap->id,
            'booth_facility_master_id' => $copiedBooth->id,
        ]);

        $copiedHq = BoothFacilityMaster::where('festival_edition_id', $targetEdition->id)->where('code', 'HQ-01')->firstOrFail();
        $this->assertSame(ParticipationDay::Day2, $copiedHq->participation_days);
        $this->assertSame(1, $copiedHq->equipments()->count());
        $this->assertSame(3, $copiedHq->equipments()->first()->quantity);

        // copyMapPlacements=false の検証
        $noMapResult = $action->execute(new CopyBoothFacilityMastersOptionsDTO(
            sourceEdition: $sourceEdition,
            targetEdition: $noMapTargetEdition,
            overwrite: false,
            copyMapPlacements: false,
        ));

        $this->assertSame(2, $noMapResult['masters_count']);
        $this->assertSame(0, $noMapResult['placements_count']);
        $this->assertSame(0, SiteMap::where('festival_edition_id', $noMapTargetEdition->id)->count());
    }
}
