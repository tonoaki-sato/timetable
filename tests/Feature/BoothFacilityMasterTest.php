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
        $eq = Equipment::create([
            'name' => '長机',
            'type' => EquipmentType::Committee->value,
            'unit' => '脚',
        ]);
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
            'name' => '屋外模擬店テスト屋号',
            'category' => BoothFacilityCategory::GozaOutdoorCooking,
            'participation_days' => ParticipationDay::Day1->value,
            'booth_type' => BoothType::Tent->value,
            'vendor_id' => $vendor->id,
        ]);
        $booth->equipments()->create([
            'equipment_id' => $eq->id,
            'quantity' => 4,
            'notes' => '受付用',
        ]);
        $booth->gozaBoothAssignment()->create([
            'goza_application_id' => $app->id,
            'booth_units' => 1.0,
        ]);

        BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'name' => 'ごみ集積場テスト',
            'category' => BoothFacilityCategory::GarbageStation,
            'participation_days' => ParticipationDay::Day2->value,
        ]);

        $response = $this->actingAs($this->admin)->get(route('booth-facility-masters.index', [
            'festival_edition_id' => $this->edition->id,
        ]));

        $response->assertOk()
            ->assertSee('ブース・設備マスター')
            ->assertSee('屋外模擬店テスト屋号')
            ->assertSee('ごみ集積場テスト')
            ->assertSee('メイン通りA列')
            ->assertSee('未配置')
            ->assertSee('1日目')
            ->assertSee('2日目')
            ->assertSee('店内手洗')
            ->assertSee('日程・形態・配置')
            ->assertSee('内容 / 割当')
            ->assertDontSee('内容 / 割当・資機材')
            ->assertDontSee('📦 長机×4脚')
            ->assertSee('title="参加日程: 1日目"', false)
            ->assertSee('title="形態: テント"', false)
            ->assertSee('title="火気使用"', false)
            ->assertSee('title="店内手洗あり"', false)
            ->assertSee('id="filterSearch"', false)
            ->assertDontSee('name="per_page"', false)
            ->assertDontSee('>絞り込み<', false)
            ->assertSee('id="btnOpenCreateMasterModal"', false)
            ->assertSee('id="modal-master-form"', false)
            ->assertSee('id="modal-master-detail"', false)
            ->assertSee('id="selectParticipationDays"', false)
            ->assertSee('id="participation-day-filter-buttons"', false)
            ->assertSee('id="placement-status-filter-buttons"', false)
            ->assertSee('id="filterAreaId"', false)
            ->assertDontSee('id="inputMasterCode"', false)
            ->assertDontSee('id="btnAutoSuggestCode"', false)
            ->assertSee('booth-facility-masters-', false);

        // 設備フィルタ検証
        $facilityRes = $this->actingAs($this->admin)->get(route('booth-facility-masters.index', [
            'festival_edition_id' => $this->edition->id,
            'group' => 'facility',
        ]));
        $facilityRes->assertOk()
            ->assertSee('ごみ集積場テスト')
            ->assertDontSee('屋外模擬店テスト屋号');

        // 参加日程フィルタ検証
        $day1Res = $this->actingAs($this->admin)->get(route('booth-facility-masters.index', [
            'festival_edition_id' => $this->edition->id,
            'participation_days' => ParticipationDay::Day1->value,
        ]));
        $day1Res->assertOk()
            ->assertSee('屋外模擬店テスト屋号')
            ->assertDontSee('ごみ集積場テスト');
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
            'area_id' => $this->area->id,
            'name' => '焼きそば屋台',
            'booth_type' => BoothType::Tent->value,
            'goza_application_id' => $app->id,
            'booth_units' => '2.0',
        ])->assertRedirect(route('booth-facility-masters.index', ['festival_edition_id' => $this->edition->id]));

        $createdBooth = BoothFacilityMaster::where('festival_edition_id', $this->edition->id)->where('name', '焼きそば屋台')->firstOrFail();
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
            'area_id' => $this->area->id,
            'name' => '本陣',
            'equipments' => [
                ['equipment_id' => $eq->id, 'quantity' => 4, 'notes' => '受付'],
            ],
        ])->assertRedirect(route('booth-facility-masters.index', ['festival_edition_id' => $this->edition->id]));

        $hq = BoothFacilityMaster::where('festival_edition_id', $this->edition->id)->where('name', '本陣')->firstOrFail();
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

    public function test_name_or_vendor_is_required_for_booth_and_name_is_required_for_facility(): void
    {
        $vendor = Vendor::factory()->create(['name' => '屋号のみ出店者']);

        // 設備区分で名称空は拒否
        $this->actingAs($this->admin)->post(route('booth-facility-masters.store'), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::Headquarters->value,
            'area_id' => $this->area->id,
            'name' => '',
        ])->assertSessionHasErrors('name');

        // 出店ブース区分で名称・出店者・ござ市申込すべて空は拒否
        $this->actingAs($this->admin)->post(route('booth-facility-masters.store'), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'area_id' => $this->area->id,
            'name' => '',
            'vendor_id' => '',
            'goza_application_id' => '',
        ])->assertSessionHasErrors('name');

        // 出店ブース区分で名称空・出店者指定ありは登録可能
        $this->actingAs($this->admin)->post(route('booth-facility-masters.store'), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'area_id' => $this->area->id,
            'name' => '',
            'vendor_id' => $vendor->id,
        ])->assertRedirect(route('booth-facility-masters.index', ['festival_edition_id' => $this->edition->id]));

        $this->assertDatabaseHas('booth_facility_masters', [
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendor->id,
            'name' => null,
        ]);
    }

    public function test_viewer_cannot_mutate_booth_facility_masters(): void
    {
        $master = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'name' => 'テストブース',
            'category' => BoothFacilityCategory::GozaGeneralGoods,
        ]);

        $this->actingAs($this->viewer)->get(route('booth-facility-masters.index', [
            'festival_edition_id' => $this->edition->id,
        ]))->assertOk();
        $this->actingAs($this->viewer)->post(route('booth-facility-masters.store'), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::GarbageStation->value,
            'name' => 'ごみ集積場',
        ])->assertForbidden();
        $this->actingAs($this->viewer)->delete(route('booth-facility-masters.destroy', $master))
            ->assertForbidden();
    }

    public function test_admin_can_store_and_update_facility_with_any_booth_type(): void
    {
        $facilityTypes = [
            ['key' => 'HQ', 'category' => BoothFacilityCategory::Headquarters, 'booth_type' => BoothType::PipeTent],
            ['key' => 'FA', 'category' => BoothFacilityCategory::FirstAid, 'booth_type' => BoothType::PartnerBuilding],
            ['key' => 'W', 'category' => BoothFacilityCategory::WaterSupply, 'booth_type' => BoothType::Tent],
            ['key' => 'STBY', 'category' => BoothFacilityCategory::StaffRoom, 'booth_type' => BoothType::KitchenCar],
            ['key' => 'TOILET', 'category' => BoothFacilityCategory::ToiletFree, 'booth_type' => BoothType::OpenStall],
            ['key' => 'GARBAGE', 'category' => BoothFacilityCategory::GarbageStation, 'booth_type' => BoothType::FreeArea],
            ['key' => 'NURSE', 'category' => BoothFacilityCategory::NursingRoom, 'booth_type' => null],
        ];

        foreach ($facilityTypes as $item) {
            $this->actingAs($this->admin)->post(route('booth-facility-masters.store'), [
                'festival_edition_id' => $this->edition->id,
                'category' => $item['category']->value,
                'area_id' => $this->area->id,
                'name' => '設備_'.$item['key'],
                'booth_type' => $item['booth_type']?->value ?? '',
            ])->assertRedirect(route('booth-facility-masters.index', ['festival_edition_id' => $this->edition->id]));

            $this->assertDatabaseHas('booth_facility_masters', [
                'festival_edition_id' => $this->edition->id,
                'name' => '設備_'.$item['key'],
                'category' => $item['category']->value,
                'booth_type' => $item['booth_type']?->value,
                'participation_days' => ParticipationDay::Both->value,
            ]);
        }

        $hq = BoothFacilityMaster::where('festival_edition_id', $this->edition->id)
            ->where('name', '設備_HQ')
            ->firstOrFail();

        $this->actingAs($this->admin)->put(route('booth-facility-masters.update', $hq), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::Headquarters->value,
            'participation_days' => ParticipationDay::Both->value,
            'area_id' => $this->area->id,
            'name' => '設備_HQ',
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
