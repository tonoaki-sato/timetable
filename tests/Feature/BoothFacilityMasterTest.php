<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\EquipmentType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaFireUsageType;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoothFacilityMasterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $viewer;

    private FestivalEdition $edition;

    private Timetable $timetable;

    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->edition = FestivalEdition::factory()->create();
        $this->timetable = Timetable::factory()->create(['festival_edition_id' => $this->edition->id]);
        $this->area = Area::factory()->create(['name' => 'メイン通りA列']);
    }

    public function test_index_renders_with_vite_assets_modal_doms_and_filters(): void
    {
        $vendor = Vendor::factory()->create(['name' => 'テスト焼鳥店']);
        $app = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendor->id,
            'status' => GozaApplicationStatus::Approved->value,
            'fire_usage_type' => GozaFireUsageType::Fire->value,
            'has_in_store_handwash' => true,
        ]);

        $booth = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'area_id' => $this->area->id,
            'code' => 'BOOTH-ONLY-01',
            'name' => '屋外模擬店テスト屋号',
            'category' => BoothFacilityCategory::GozaOutdoorCooking,
            'booth_type' => BoothType::Tent->value,
            'vendor_id' => $vendor->id,
        ]);
        $booth->gozaBoothAssignment()->create([
            'goza_application_id' => $app->id,
            'booth_units' => 1.0,
        ]);

        BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'area_id' => $this->area->id,
            'code' => 'GARBAGE-01',
            'name' => 'ごみ集積場',
            'category' => BoothFacilityCategory::GarbageStation,
        ]);

        $response = $this->actingAs($this->admin)->get(route('timetables.booth-facility-masters.index', $this->timetable));

        $response->assertOk()
            ->assertSee('ブース・設備マスター')
            ->assertSee('BOOTH-ONLY-01')
            ->assertSee('屋外模擬店テスト屋号')
            ->assertSee('GARBAGE-01')
            ->assertSee('店内手洗')
            ->assertSee('id="btnOpenCreateMasterModal"', false)
            ->assertSee('id="modal-master-form"', false)
            ->assertSee('id="modal-master-detail"', false)
            ->assertSee('booth-facility-masters-', false);

        // 設備フィルタ検証
        $facilityRes = $this->actingAs($this->admin)->get(route('timetables.booth-facility-masters.index', [
            'timetable' => $this->timetable,
            'group' => 'facility',
        ]));
        $facilityRes->assertOk()
            ->assertSee('GARBAGE-01')
            ->assertDontSee('BOOTH-ONLY-01')
            ->assertDontSee('屋外模擬店テスト屋号');
    }

    public function test_admin_can_store_update_delete_booth_and_facility_masters(): void
    {
        $vendor = Vendor::factory()->create(['name' => 'テスト出店者']);
        $app = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendor->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $eq = Equipment::create([
            'name' => '長机',
            'type' => EquipmentType::Committee->value,
            'unit' => '脚',
        ]);

        // ござ市ブース登録（GozaBoothAssignment 生成）
        $this->actingAs($this->admin)->post(route('timetables.booth-facility-masters.store', $this->timetable), [
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'code' => 'a10',
            'area_id' => $this->area->id,
            'name' => '焼きそば屋台',
            'booth_type' => BoothType::Tent->value,
            'goza_application_id' => $app->id,
            'booth_units' => '2.0',
        ])->assertRedirect(route('timetables.booth-facility-masters.index', $this->timetable));

        $createdBooth = BoothFacilityMaster::where('timetable_id', $this->timetable->id)->where('code', 'A10')->firstOrFail();
        $this->assertSame($vendor->id, $createdBooth->vendor_id);
        $this->assertDatabaseHas('goza_booth_assignments', [
            'booth_facility_master_id' => $createdBooth->id,
            'goza_application_id' => $app->id,
            'booth_units' => 2.0,
        ]);

        // 現場設備登録（資機材紐づけ）
        $this->actingAs($this->admin)->post(route('timetables.booth-facility-masters.store', $this->timetable), [
            'category' => BoothFacilityCategory::Headquarters->value,
            'code' => 'HQ-01',
            'area_id' => $this->area->id,
            'name' => '本陣',
            'equipments' => [
                ['equipment_id' => $eq->id, 'quantity' => 4, 'notes' => '受付'],
            ],
        ])->assertRedirect(route('timetables.booth-facility-masters.index', $this->timetable));

        $hq = BoothFacilityMaster::where('timetable_id', $this->timetable->id)->where('code', 'HQ-01')->firstOrFail();
        $this->assertDatabaseHas('booth_facility_master_equipments', [
            'booth_facility_master_id' => $hq->id,
            'equipment_id' => $eq->id,
            'quantity' => 4,
        ]);

        // 更新
        $this->actingAs($this->admin)->put(route('timetables.booth-facility-masters.update', [$this->timetable, $hq]), [
            'category' => BoothFacilityCategory::Headquarters->value,
            'code' => 'HQ-01',
            'area_id' => $this->area->id,
            'name' => '本陣本部',
            'equipments' => [
                ['equipment_id' => $eq->id, 'quantity' => 6, 'notes' => '拡張'],
            ],
        ])->assertRedirect(route('timetables.booth-facility-masters.index', $this->timetable));

        $this->assertSame('本陣本部', $hq->fresh()->name);
        $this->assertSame(6, $hq->equipments()->first()->quantity);

        // 削除
        $this->actingAs($this->admin)->delete(route('timetables.booth-facility-masters.destroy', [$this->timetable, $hq]))
            ->assertRedirect(route('timetables.booth-facility-masters.index', $this->timetable));
        $this->assertDatabaseMissing('booth_facility_masters', ['id' => $hq->id]);
    }

    public function test_viewer_cannot_mutate_booth_facility_masters(): void
    {
        $master = BoothFacilityMaster::create([
            'timetable_id' => $this->timetable->id,
            'area_id' => $this->area->id,
            'code' => 'A01',
            'category' => BoothFacilityCategory::GozaGeneralGoods,
        ]);

        $this->actingAs($this->viewer)->get(route('timetables.booth-facility-masters.index', $this->timetable))->assertOk();
        $this->actingAs($this->viewer)->post(route('timetables.booth-facility-masters.store', $this->timetable), [
            'category' => BoothFacilityCategory::GarbageStation->value,
            'code' => 'G-01',
        ])->assertForbidden();
        $this->actingAs($this->viewer)->delete(route('timetables.booth-facility-masters.destroy', [$this->timetable, $master]))
            ->assertForbidden();
    }

    public function test_admin_can_store_and_update_facility_with_any_booth_type(): void
    {
        $facilityTypes = [
            ['code' => 'HQ-10', 'category' => BoothFacilityCategory::Headquarters, 'booth_type' => BoothType::PipeTent],
            ['code' => 'FA-10', 'category' => BoothFacilityCategory::FirstAid, 'booth_type' => BoothType::PartnerBuilding],
            ['code' => 'W-10', 'category' => BoothFacilityCategory::WaterSupply, 'booth_type' => BoothType::Tent],
            ['code' => 'STBY-10', 'category' => BoothFacilityCategory::StaffRoom, 'booth_type' => BoothType::KitchenCar],
            ['code' => 'TOILET-10', 'category' => BoothFacilityCategory::ToiletFree, 'booth_type' => BoothType::OpenStall],
            ['code' => 'GARBAGE-10', 'category' => BoothFacilityCategory::GarbageStation, 'booth_type' => BoothType::FreeArea],
            ['code' => 'NURSE-10', 'category' => BoothFacilityCategory::NursingRoom, 'booth_type' => null],
        ];

        foreach ($facilityTypes as $item) {
            $this->actingAs($this->admin)->post(route('timetables.booth-facility-masters.store', $this->timetable), [
                'category' => $item['category']->value,
                'code' => $item['code'],
                'area_id' => $this->area->id,
                'name' => '設備_'.$item['code'],
                'booth_type' => $item['booth_type']?->value ?? '',
            ])->assertRedirect(route('timetables.booth-facility-masters.index', $this->timetable));

            $this->assertDatabaseHas('booth_facility_masters', [
                'timetable_id' => $this->timetable->id,
                'code' => $item['code'],
                'category' => $item['category']->value,
                'booth_type' => $item['booth_type']?->value,
            ]);
        }

        $hq = BoothFacilityMaster::where('timetable_id', $this->timetable->id)
            ->where('code', 'HQ-10')
            ->firstOrFail();

        $this->actingAs($this->admin)->put(route('timetables.booth-facility-masters.update', [$this->timetable, $hq]), [
            'category' => BoothFacilityCategory::Headquarters->value,
            'code' => 'HQ-10',
            'area_id' => $this->area->id,
            'name' => '設備_HQ-10',
            'booth_type' => BoothType::PartnerBuilding->value,
        ])->assertRedirect(route('timetables.booth-facility-masters.index', $this->timetable));

        $this->assertSame(BoothType::PartnerBuilding->value, $hq->fresh()->booth_type);

        $indexRes = $this->actingAs($this->admin)->get(route('timetables.booth-facility-masters.index', [
            'timetable' => $this->timetable,
            'group' => 'facility',
        ]));
        $indexRes->assertOk()
            ->assertSee(BoothType::PartnerBuilding->label())
            ->assertSee(BoothType::Tent->label())
            ->assertSee(BoothType::KitchenCar->label())
            ->assertSee(BoothType::OpenStall->label())
            ->assertSee(BoothType::FreeArea->label());
    }
}
