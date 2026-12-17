<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\EquipmentType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\ParticipationDay;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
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

    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->edition = FestivalEdition::factory()->create();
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
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'code' => 'BOOTH-ONLY-01',
            'name' => '屋外模擬店テスト屋号',
            'category' => BoothFacilityCategory::GozaOutdoorCooking,
            'participation_days' => ParticipationDay::Day1->value,
            'booth_type' => BoothType::Tent->value,
            'vendor_id' => $vendor->id,
        ]);
        $booth->gozaBoothAssignment()->create([
            'goza_application_id' => $app->id,
            'booth_units' => 1.0,
        ]);

        BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'code' => 'GARBAGE-01',
            'name' => 'ごみ集積場',
            'category' => BoothFacilityCategory::GarbageStation,
            'participation_days' => ParticipationDay::Day2->value,
        ]);

        $response = $this->actingAs($this->admin)->get(route('booth-facility-masters.index', [
            'festival_edition_id' => $this->edition->id,
        ]));

        $response->assertOk()
            ->assertSee('ブース・設備マスター')
            ->assertSee('BOOTH-ONLY-01')
            ->assertSee('屋外模擬店テスト屋号')
            ->assertSee('GARBAGE-01')
            ->assertSee('1日目')
            ->assertSee('2日目')
            ->assertSee('店内手洗')
            ->assertSee('id="btnOpenCreateMasterModal"', false)
            ->assertSee('id="modal-master-form"', false)
            ->assertSee('id="modal-master-detail"', false)
            ->assertSee('id="selectParticipationDays"', false)
            ->assertSee('id="participation-day-filter-buttons"', false)
            ->assertSee('booth-facility-masters-', false);

        // 設備フィルタ検証
        $facilityRes = $this->actingAs($this->admin)->get(route('booth-facility-masters.index', [
            'festival_edition_id' => $this->edition->id,
            'group' => 'facility',
        ]));
        $facilityRes->assertOk()
            ->assertSee('GARBAGE-01')
            ->assertDontSee('BOOTH-ONLY-01')
            ->assertDontSee('屋外模擬店テスト屋号');

        // 参加日程フィルタ検証
        $day1Res = $this->actingAs($this->admin)->get(route('booth-facility-masters.index', [
            'festival_edition_id' => $this->edition->id,
            'participation_days' => ParticipationDay::Day1->value,
        ]));
        $day1Res->assertOk()
            ->assertSee('BOOTH-ONLY-01')
            ->assertDontSee('GARBAGE-01');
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

        // ござ市ブース登録（参加日程未指定時はデフォルト 'both'、GozaBoothAssignment 生成）
        $this->actingAs($this->admin)->post(route('booth-facility-masters.store'), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'code' => 'a10',
            'area_id' => $this->area->id,
            'name' => '焼きそば屋台',
            'booth_type' => BoothType::Tent->value,
            'goza_application_id' => $app->id,
            'booth_units' => '2.0',
        ])->assertRedirect(route('booth-facility-masters.index', ['festival_edition_id' => $this->edition->id]));

        $createdBooth = BoothFacilityMaster::where('festival_edition_id', $this->edition->id)->where('code', 'A10')->firstOrFail();
        $this->assertSame(ParticipationDay::Both, $createdBooth->participation_days);
        $this->assertSame($vendor->id, $createdBooth->vendor_id);
        $this->assertDatabaseHas('goza_booth_assignments', [
            'booth_facility_master_id' => $createdBooth->id,
            'goza_application_id' => $app->id,
            'booth_units' => 2.0,
        ]);

        // 現場設備登録（1日目のみ、資機材紐づけ）
        $this->actingAs($this->admin)->post(route('booth-facility-masters.store'), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::Headquarters->value,
            'participation_days' => ParticipationDay::Day1->value,
            'code' => 'HQ-01',
            'area_id' => $this->area->id,
            'name' => '本陣',
            'equipments' => [
                ['equipment_id' => $eq->id, 'quantity' => 4, 'notes' => '受付'],
            ],
        ])->assertRedirect(route('booth-facility-masters.index', ['festival_edition_id' => $this->edition->id]));

        $hq = BoothFacilityMaster::where('festival_edition_id', $this->edition->id)->where('code', 'HQ-01')->firstOrFail();
        $this->assertSame(ParticipationDay::Day1, $hq->participation_days);
        $this->assertDatabaseHas('booth_facility_master_equipments', [
            'booth_facility_master_id' => $hq->id,
            'equipment_id' => $eq->id,
            'quantity' => 4,
        ]);

        // 更新（参加日程を 2日目へ変更）
        $this->actingAs($this->admin)->put(route('booth-facility-masters.update', $hq), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::Headquarters->value,
            'participation_days' => ParticipationDay::Day2->value,
            'code' => 'HQ-01',
            'area_id' => $this->area->id,
            'name' => '本陣本部',
            'equipments' => [
                ['equipment_id' => $eq->id, 'quantity' => 6, 'notes' => '拡張'],
            ],
        ])->assertRedirect(route('booth-facility-masters.index', ['festival_edition_id' => $this->edition->id]));

        $hqFresh = $hq->fresh();
        $this->assertSame('本陣本部', $hqFresh->name);
        $this->assertSame(ParticipationDay::Day2, $hqFresh->participation_days);
        $this->assertSame(6, $hq->equipments()->first()->quantity);

        // 削除
        $this->actingAs($this->admin)->delete(route('booth-facility-masters.destroy', $hq))
            ->assertRedirect(route('booth-facility-masters.index', ['festival_edition_id' => $this->edition->id]));
        $this->assertDatabaseMissing('booth_facility_masters', ['id' => $hq->id]);
    }

    public function test_code_uniqueness_is_scoped_by_festival_edition(): void
    {
        $otherEdition = FestivalEdition::factory()->create();

        BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'code' => 'A01',
            'category' => BoothFacilityCategory::GozaGeneralGoods,
        ]);

        // 同一開催回次では重複コード登録を拒否
        $this->actingAs($this->admin)->post(route('booth-facility-masters.store'), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'code' => 'A01',
        ])->assertSessionHasErrors('code');

        // 別開催回次では同一コードを登録可能
        $this->actingAs($this->admin)->post(route('booth-facility-masters.store'), [
            'festival_edition_id' => $otherEdition->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'code' => 'A01',
        ])->assertRedirect(route('booth-facility-masters.index', ['festival_edition_id' => $otherEdition->id]));

        $this->assertDatabaseHas('booth_facility_masters', [
            'festival_edition_id' => $otherEdition->id,
            'code' => 'A01',
            'participation_days' => ParticipationDay::Both->value,
        ]);
    }

    public function test_viewer_cannot_mutate_booth_facility_masters(): void
    {
        $master = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'code' => 'A01',
            'category' => BoothFacilityCategory::GozaGeneralGoods,
        ]);

        $this->actingAs($this->viewer)->get(route('booth-facility-masters.index', [
            'festival_edition_id' => $this->edition->id,
        ]))->assertOk();
        $this->actingAs($this->viewer)->post(route('booth-facility-masters.store'), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::GarbageStation->value,
            'code' => 'G-01',
        ])->assertForbidden();
        $this->actingAs($this->viewer)->delete(route('booth-facility-masters.destroy', $master))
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
            $this->actingAs($this->admin)->post(route('booth-facility-masters.store'), [
                'festival_edition_id' => $this->edition->id,
                'category' => $item['category']->value,
                'code' => $item['code'],
                'area_id' => $this->area->id,
                'name' => '設備_'.$item['code'],
                'booth_type' => $item['booth_type']?->value ?? '',
            ])->assertRedirect(route('booth-facility-masters.index', ['festival_edition_id' => $this->edition->id]));

            $this->assertDatabaseHas('booth_facility_masters', [
                'festival_edition_id' => $this->edition->id,
                'code' => $item['code'],
                'category' => $item['category']->value,
                'booth_type' => $item['booth_type']?->value,
                'participation_days' => ParticipationDay::Both->value,
            ]);
        }

        $hq = BoothFacilityMaster::where('festival_edition_id', $this->edition->id)
            ->where('code', 'HQ-10')
            ->firstOrFail();

        $this->actingAs($this->admin)->put(route('booth-facility-masters.update', $hq), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::Headquarters->value,
            'participation_days' => ParticipationDay::Both->value,
            'code' => 'HQ-10',
            'area_id' => $this->area->id,
            'name' => '設備_HQ-10',
            'booth_type' => BoothType::PartnerBuilding->value,
        ])->assertRedirect(route('booth-facility-masters.index', ['festival_edition_id' => $this->edition->id]));

        $this->assertSame(BoothType::PartnerBuilding->value, $hq->fresh()->booth_type);

        $indexRes = $this->actingAs($this->admin)->get(route('booth-facility-masters.index', [
            'festival_edition_id' => $this->edition->id,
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
