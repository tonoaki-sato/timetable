<?php

namespace Tests\Feature;

use App\DTOs\LocationListItemData;
use App\DTOs\LocationStatusEvaluation;
use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\LocationCurrentStatus;
use App\Enums\LocationDailyAvailabilityStatus;
use App\Enums\SiteMapShape;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Location;
use App\Models\LocationSchedule;
use App\Models\LogisticsOperation;
use App\Models\LogisticsOperationItem;
use App\Models\OrganizationUnit;
use App\Models\Section;
use App\Models\SectionRequest;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class Phase0SecurityAndBugFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_organization_unit_all_children_loads_staff_without_exception(): void
    {
        $root = OrganizationUnit::factory()->create(['name' => '実行委員会']);
        $child = OrganizationUnit::factory()->create(['parent_id' => $root->id, 'name' => '総務部']);
        $grandChild = OrganizationUnit::factory()->create(['parent_id' => $child->id, 'name' => '広報班']);
        $staff = Staff::factory()->create(['name' => 'テストスタッフ']);
        $grandChild->staff()->attach($staff->id, ['role' => '担当', 'display_order' => 10]);

        $loaded = OrganizationUnit::with('allChildren')->findOrFail($root->id);

        $this->assertCount(1, $loaded->allChildren);
        $this->assertCount(1, $loaded->allChildren->first()->allChildren);
        $loadedGrandChild = $loaded->allChildren->first()->allChildren->first();
        $this->assertTrue($loadedGrandChild->relationLoaded('staff'));
        $this->assertSame('テストスタッフ', $loadedGrandChild->staff->first()->name);
    }

    public function test_location_list_item_data_for_form_preserves_unavailable_status(): void
    {
        Timetable::factory()->create();
        $location = Location::factory()->create();

        LocationSchedule::create([
            'location_id' => $location->id,
            'start_at' => '2026-10-18 09:00:00',
            'end_at' => '2026-10-18 12:00:00',
            'availability_status' => 'unavailable',
        ]);
        LocationSchedule::create([
            'location_id' => $location->id,
            'start_at' => '2026-10-18 13:00:00',
            'end_at' => '2026-10-18 17:00:00',
            'availability_status' => 'available',
        ]);

        $location->load('schedules');
        $item = new LocationListItemData(
            location: $location,
            currentEvaluation: new LocationStatusEvaluation(LocationCurrentStatus::UnavailablePending, '調整中'),
            dailyStatus: LocationDailyAvailabilityStatus::PartiallyUnavailable,
            todaySchedules: $location->schedules,
        );
        $rows = $item->toFormSchedulesPayload(Carbon::parse('2026-10-18 10:00:00'));

        $this->assertCount(2, $rows);
        $this->assertSame('unavailable', $rows[0]['availability_status']);
        $this->assertSame('available', $rows[1]['availability_status']);
        $this->assertSame('2026-10-18T09:00', $rows[0]['start_at']);
        $this->assertSame('2026-10-18T12:00', $rows[0]['end_at']);
        $this->assertArrayNotHasKey('title', $rows[0]);
        $this->assertArrayNotHasKey('note', $rows[0]);
    }

    public function test_staff_hides_access_token_from_array_and_json_serialization(): void
    {
        $staff = Staff::factory()->create([
            'access_token' => 'secret_token_should_never_leak_12',
        ]);

        $array = $staff->toArray();
        $json = $staff->toJson();

        $this->assertArrayNotHasKey('access_token', $array);
        $this->assertStringNotContainsString('secret_token_should_never_leak_12', $json);
        $this->assertSame('secret_token_should_never_leak_12', $staff->access_token);
        $this->assertStringContainsString('secret_token_should_never_leak_12', $staff->presenter()->myShiftUrl());
    }

    public function test_logistics_operation_item_routes_enforce_scoped_bindings(): void
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create();

        $operationA = LogisticsOperation::factory()->create([
            'festival_edition_id' => $edition->id,
            'title' => '便A',
        ]);
        $operationB = LogisticsOperation::factory()->create([
            'festival_edition_id' => $edition->id,
            'title' => '便B',
        ]);

        $itemOfB = LogisticsOperationItem::factory()->create([
            'logistics_operation_id' => $operationB->id,
            'item_name' => '便Bの機材',
            'is_checked' => false,
        ]);

        $this->actingAs($operator);

        $this->patchJson(route('logistics.operations.items.toggle', [$operationA, $itemOfB]), [
            'is_checked' => true,
        ])->assertStatus(404);

        $this->assertDatabaseHas('logistics_operation_items', [
            'id' => $itemOfB->id,
            'is_checked' => false,
        ]);
    }

    public function test_profile_redirect_works_and_legacy_vendor_route_returns_not_found(): void
    {
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create();
        $timetable = Timetable::factory()->create(['festival_edition_id' => $edition->id]);

        $this->actingAs($operator)
            ->get(route('profile'))
            ->assertRedirect(route('users.index', ['detail' => $operator->id]));

        $this->actingAs($operator)
            ->get("/timetables/{$timetable->id}/vendors")
            ->assertNotFound();
    }

    public function test_viewer_cannot_mutate_vendors_masters_site_maps_or_section_requests_while_operator_can(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);

        $edition = FestivalEdition::factory()->create();
        $timetable = Timetable::factory()->create(['festival_edition_id' => $edition->id]);
        $area = Area::create([
            'name' => 'Aエリア',
            'display_order' => 1,
            'is_active' => true,
        ]);
        $baseMap = SiteBaseMap::create([
            'name' => '平面図',
            'cad_version' => '260927',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 118.8,
            'height_meters' => 168.0,
            'svg_path' => 'maps/shopping_street_base_map_260813.svg',
            'pdf_path' => 'maps/shopping_street_base_map_260813.pdf',
            'viewbox' => '0 0 842 1191',
            'is_default' => true,
            'is_active' => true,
        ]);
        $siteMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $edition->id,
            'site_base_map_id' => $baseMap->id,
        ]);
        $vendor = Vendor::create(['name' => '既存出店者']);
        $master = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => '既存ブース',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
            'vendor_id' => $vendor->id,
        ]);
        $masterUnplaced = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => '未配置ブース',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
        ]);
        $placement = SiteMapPlacement::create([
            'site_map_id' => $siteMap->id,
            'booth_facility_master_id' => $master->id,
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 100,
            'pos_y' => 100,
            'width' => 13.86,
            'height' => 13.86,
        ]);
        $masterSection = Section::factory()->create();
        EditionSection::factory()->create(['festival_edition_id' => $edition->id, 'section_id' => $masterSection->id]);
        $staff = Staff::factory()->create();
        $sectionRequest = SectionRequest::create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
            'target_date' => $timetable->target_date->toDateString(),
            'requested_by_staff_id' => $staff->id,
            'request_type' => 'staffing',
            'requested_count' => 1,
            'status' => 'pending',
        ]);

        // 閲覧権限のみ持つ viewer は一覧表示は可能、書き込み系はすべて 403
        $this->actingAs($viewer);
        $this->get(route('vendors.index'))->assertOk();
        $this->get(route('vendors.export-csv'))->assertOk();
        $this->get(route('booth-facility-masters.index', ['festival_edition_id' => $edition->id]))->assertOk();
        $this->get(route('site-maps.editor', $siteMap))->assertOk();

        $this->postJson(route('vendors.store'), ['name' => '不正登録'])->assertStatus(403);
        $this->putJson(route('vendors.update', $vendor), ['name' => '不正更新'])->assertStatus(403);
        $this->deleteJson(route('vendors.destroy', $vendor))->assertStatus(403);
        $this->post(route('vendors.import-csv'), [
            'csv_file' => UploadedFile::fake()->create('vendors.csv', 10, 'text/csv'),
        ])->assertStatus(403);

        $this->post(route('booth-facility-masters.store'), [
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => '不正ブース',
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::Tent->value,
        ])->assertStatus(403);

        $this->postJson(route('site-maps.booth-placements.store', $siteMap), [
            'booth_facility_master_id' => $masterUnplaced->id,
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 10,
            'pos_y' => 10,
        ])->assertStatus(403);
        $this->putJson(route('site-maps.booth-placements.update', [$siteMap, $placement]), [
            'pos_x' => 20,
        ])->assertStatus(403);
        $this->deleteJson(route('site-maps.booth-placements.destroy', [$siteMap, $placement]))
            ->assertStatus(403);
        $this->postJson(route('site-maps.booth-placements.clear', $siteMap))
            ->assertStatus(403);
        $this->get(route('site-base-maps.index'))->assertOk();
        $this->postJson(route('site-base-maps.store'), ['name' => '不正白地図'])->assertStatus(403);
        $this->putJson(route('site-base-maps.update', $baseMap), ['name' => '不正白地図'])->assertStatus(403);
        $this->deleteJson(route('site-base-maps.destroy', $baseMap))->assertStatus(403);
        $this->get(route('areas.index'))->assertOk();
        $this->postJson(route('areas.store'), ['name' => '不正エリア'])->assertStatus(403);
        $this->putJson(route('areas.update', $area), ['name' => '不正エリア'])->assertStatus(403);
        $this->deleteJson(route('areas.destroy', $area))->assertStatus(403);
        $this->postJson(route('areas.reorder'), ['area_ids' => [$area->id]])->assertStatus(403);
        $this->patchJson(route('section-requests.update-status', $sectionRequest), [
            'status' => 'approved',
        ])->assertStatus(403);

        // operator は登録・更新が可能
        $this->actingAs($operator);
        $this->postJson(route('vendors.store'), ['name' => '正規登録'])->assertOk();
        $this->postJson(route('areas.store'), ['name' => '正規エリア登録'])->assertOk();
        $this->postJson(route('site-base-maps.store'), [
            'name' => '正規白地図登録',
            'cad_version' => '260813',
            'paper_size' => 'A3',
            'scale_ratio' => 7.0866,
            'width_meters' => 118.80,
            'height_meters' => 168.00,
            'svg_path' => 'maps/shopping_street_base_map_260813.svg',
        ])->assertOk();
        $this->patchJson(route('section-requests.update-status', $sectionRequest), [
            'status' => 'approved',
        ])->assertOk();
    }
}
