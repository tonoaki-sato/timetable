<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\EquipmentType;
use App\Enums\ParticipationDay;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\Equipment;
use App\Models\FestivalEdition;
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
        $this->edition = FestivalEdition::factory()->create(['year' => 2024]);
        $this->area = Area::factory()->create(['name' => 'メイン通りA列']);
    }

    public function test_index_renders_grouped_category_toggles_and_omits_removed_filters_and_map_links(): void
    {
        $vendor = Vendor::factory()->create(['name' => 'テスト焼鳥店']);
        $eq = Equipment::create([
            'name' => '長机',
            'type' => EquipmentType::Committee->value,
            'unit' => '脚',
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

        BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'name' => 'ごみ集積場テスト',
            'category' => BoothFacilityCategory::GarbageStation,
            'participation_days' => ParticipationDay::Day2->value,
        ]);

        BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $this->area->id,
            'name' => '本陣テスト',
            'category' => BoothFacilityCategory::Headquarters,
            'participation_days' => ParticipationDay::Both->value,
        ]);

        $response = $this->actingAs($this->admin)
            ->withSession(['workspace.festival_edition_id' => $this->edition->id])
            ->get(route('booth-facility-masters.index'));

        $response->assertOk()
            ->assertSee('ブース・設備マスター')
            ->assertSee('屋外模擬店テスト屋号')
            ->assertSee('ごみ集積場テスト')
            ->assertSee('本陣テスト')
            ->assertSee('メイン通りA列')
            ->assertSee('1日目')
            ->assertSee('2日目')
            ->assertSee('日程・形態')
            ->assertSee('内容 / 備考')
            ->assertDontSee('日程・形態・配置')
            ->assertDontSee('内容 / 割当')
            ->assertDontSee('id="gozaBoothFieldsWrapper"', false)
            ->assertDontSee('id="masterEquipmentsGozaNotice"', false)
            ->assertSee('title="参加日程: 1日目"', false)
            ->assertSee('title="形態: テント"', false)
            ->assertSee('id="category-filter-bar"', false)
            ->assertSee('id="booth-category-toggles"', false)
            ->assertSee('id="facility-category-toggles"', false)
            ->assertSee('data-category="goza_outdoor_cooking"', false)
            ->assertSee('data-category="garbage_station"', false)
            ->assertSee('data-action="select-all-categories"', false)
            ->assertSee('data-action="deselect-all-categories"', false)
            ->assertSee('id="filterSearch"', false)
            ->assertSee('id="btnOpenCreateMasterModal"', false)
            ->assertSee('id="modal-master-form"', false)
            ->assertSee('id="modal-master-detail"', false)
            ->assertSee('id="selectParticipationDays"', false)
            ->assertSee('id="participation-day-filter-buttons"', false)
            ->assertSee('id="filterAreaId"', false)
            ->assertDontSee('id="placement-status-filter-buttons"', false)
            ->assertDontSee('id="group-filter-buttons"', false)
            ->assertDontSee('id="filterEditionId"', false)
            ->assertDontSee('id="filterCategory"', false)
            ->assertDontSee('白地図エディタへ')
            ->assertDontSee('site-maps/editor')
            ->assertDontSee('focus_master')
            ->assertDontSee('place_master')
            ->assertDontSee('name="per_page"', false)
            ->assertDontSee('>絞り込み<', false)
            ->assertDontSee('id="inputMasterCode"', false)
            ->assertDontSee('id="btnAutoSuggestCode"', false)
            ->assertSee('booth-facility-masters-', false);

        // 設備区分（複数指定）フィルタ検証
        $facilityRes = $this->actingAs($this->admin)
            ->withSession(['workspace.festival_edition_id' => $this->edition->id])
            ->get(route('booth-facility-masters.index', [
                'categories' => implode(',', BoothFacilityCategory::facilityValues()),
            ]));
        $facilityRes->assertOk()
            ->assertSee('ごみ集積場テスト')
            ->assertSee('本陣テスト')
            ->assertDontSee('屋外模擬店テスト屋号');

        // ブース＋特定設備の混在トグル検証
        $mixedRes = $this->actingAs($this->admin)
            ->withSession(['workspace.festival_edition_id' => $this->edition->id])
            ->get(route('booth-facility-masters.index', [
                'categories' => 'goza_outdoor_cooking,garbage_station',
            ]));
        $mixedRes->assertOk()
            ->assertSee('屋外模擬店テスト屋号')
            ->assertSee('ごみ集積場テスト')
            ->assertDontSee('本陣テスト');

        // 全解除（categories=none）時は 0 件表示
        $noneRes = $this->actingAs($this->admin)
            ->withSession(['workspace.festival_edition_id' => $this->edition->id])
            ->get(route('booth-facility-masters.index', [
                'categories' => 'none',
            ]));
        $noneRes->assertOk()
            ->assertSee('表示対象の区分が選択されていません。')
            ->assertDontSee('屋外模擬店テスト屋号')
            ->assertDontSee('ごみ集積場テスト')
            ->assertDontSee('本陣テスト');

        // 参加日程フィルタ検証
        $day1Res = $this->actingAs($this->admin)
            ->withSession(['workspace.festival_edition_id' => $this->edition->id])
            ->get(route('booth-facility-masters.index', [
                'participation_days' => ParticipationDay::Day1->value,
            ]));
        $day1Res->assertOk()
            ->assertSee('屋外模擬店テスト屋号')
            ->assertDontSee('ごみ集積場テスト');
    }

    public function test_index_inherits_selected_festival_edition_from_header_workspace_context(): void
    {
        $editionA = FestivalEdition::factory()->create(['year' => 2025, 'name' => '第33回 2025']);
        $editionB = FestivalEdition::factory()->create(['year' => 2026, 'name' => '第34回 2026']);

        BoothFacilityMaster::create([
            'festival_edition_id' => $editionA->id,
            'area_id' => $this->area->id,
            'name' => '2025限定ブース',
            'category' => BoothFacilityCategory::GozaOutdoorCooking,
        ]);

        BoothFacilityMaster::create([
            'festival_edition_id' => $editionB->id,
            'area_id' => $this->area->id,
            'name' => '2026限定ブース',
            'category' => BoothFacilityCategory::GozaOutdoorCooking,
        ]);

        $resA = $this->actingAs($this->admin)
            ->withSession(['workspace.festival_edition_id' => $editionA->id])
            ->get(route('booth-facility-masters.index'));

        $resA->assertOk()
            ->assertSee('第33回 2025 ブース・設備マスター')
            ->assertSee('2025限定ブース')
            ->assertDontSee('2026限定ブース');

        $resB = $this->actingAs($this->admin)
            ->withSession(['workspace.festival_edition_id' => $editionB->id])
            ->get(route('booth-facility-masters.index'));

        $resB->assertOk()
            ->assertSee('第34回 2026 ブース・設備マスター')
            ->assertSee('2026限定ブース')
            ->assertDontSee('2025限定ブース');
    }

    public function test_admin_can_store_update_delete_and_preserve_filter_query_on_redirect(): void
    {
        $vendor = Vendor::factory()->create(['name' => 'テスト出店者']);
        $eq = Equipment::create([
            'name' => '長机',
            'type' => EquipmentType::Committee->value,
            'unit' => '脚',
        ]);

        $returnQuery = [
            'categories' => 'goza_outdoor_cooking,headquarters',
            'area_id' => (string) $this->area->id,
            'participation_days' => ParticipationDay::Day2->value,
            'search' => '本陣',
            'sort' => 'name',
            'direction' => 'desc',
            'page' => '2',
        ];

        // ござ市ブース登録（参加日程未指定時はデフォルト 'both'、使用資機材も直接登録可能）
        $this->actingAs($this->admin)->post(route('booth-facility-masters.store'), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::GozaOutdoorCooking->value,
            'area_id' => $this->area->id,
            'name' => '焼きそば屋台',
            'booth_type' => BoothType::Tent->value,
            'vendor_id' => $vendor->id,
            'equipments' => [
                ['equipment_id' => $eq->id, 'quantity' => 2, 'notes' => '販売台'],
            ],
            'return_query' => $returnQuery,
        ])->assertRedirect(route('booth-facility-masters.index', $returnQuery));

        $createdBooth = BoothFacilityMaster::where('festival_edition_id', $this->edition->id)->where('name', '焼きそば屋台')->firstOrFail();
        $this->assertSame(ParticipationDay::Both, $createdBooth->participation_days);
        $this->assertSame($vendor->id, $createdBooth->vendor_id);
        $this->assertDatabaseHas('booth_facility_master_equipments', [
            'booth_facility_master_id' => $createdBooth->id,
            'equipment_id' => $eq->id,
            'quantity' => 2,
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
        ])->assertRedirect(route('booth-facility-masters.index'));

        $hq = BoothFacilityMaster::where('festival_edition_id', $this->edition->id)->where('name', '本陣')->firstOrFail();
        $this->assertSame(ParticipationDay::Day1, $hq->participation_days);
        $this->assertDatabaseHas('booth_facility_master_equipments', [
            'booth_facility_master_id' => $hq->id,
            'equipment_id' => $eq->id,
            'quantity' => 4,
        ]);

        // 更新（絞り込みクエリ引き継ぎ + 未許可パラメータ無視の検証）
        $this->actingAs($this->admin)->put(route('booth-facility-masters.update', $hq), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::Headquarters->value,
            'participation_days' => ParticipationDay::Day2->value,
            'area_id' => $this->area->id,
            'name' => '本陣本部',
            'equipments' => [
                ['equipment_id' => $eq->id, 'quantity' => 6, 'notes' => '拡張'],
            ],
            'return_query' => array_merge($returnQuery, ['disallowed_key' => 'evil']),
        ])->assertRedirect(route('booth-facility-masters.index', $returnQuery));

        $hqFresh = $hq->fresh();
        $this->assertSame('本陣本部', $hqFresh->name);
        $this->assertSame(ParticipationDay::Day2, $hqFresh->participation_days);
        $this->assertSame(6, $hq->equipments()->first()->quantity);

        // 削除（絞り込みクエリ引き継ぎ検証）
        $this->actingAs($this->admin)->delete(route('booth-facility-masters.destroy', $hq), [
            'return_query' => $returnQuery,
        ])->assertRedirect(route('booth-facility-masters.index', $returnQuery));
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

        // 出店ブース区分で名称・出店者すべて空は拒否
        $this->actingAs($this->admin)->post(route('booth-facility-masters.store'), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'area_id' => $this->area->id,
            'name' => '',
            'vendor_id' => '',
        ])->assertSessionHasErrors('name');

        // 出店ブース区分で名称空・出店者指定ありは登録可能
        $this->actingAs($this->admin)->post(route('booth-facility-masters.store'), [
            'festival_edition_id' => $this->edition->id,
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'area_id' => $this->area->id,
            'name' => '',
            'vendor_id' => $vendor->id,
        ])->assertRedirect(route('booth-facility-masters.index'));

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

        $this->actingAs($this->viewer)
            ->withSession(['workspace.festival_edition_id' => $this->edition->id])
            ->get(route('booth-facility-masters.index'))
            ->assertOk();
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
            ])->assertRedirect(route('booth-facility-masters.index'));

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
        ])->assertRedirect(route('booth-facility-masters.index'));

        $this->assertSame(BoothType::PartnerBuilding->value, $hq->fresh()->booth_type);

        $indexRes = $this->actingAs($this->admin)
            ->withSession(['workspace.festival_edition_id' => $this->edition->id])
            ->get(route('booth-facility-masters.index', [
                'categories' => implode(',', BoothFacilityCategory::facilityValues()),
            ]));
        $indexRes->assertOk()
            ->assertSee(BoothType::PartnerBuilding->label())
            ->assertSee(BoothType::Tent->label())
            ->assertSee(BoothType::KitchenCar->label())
            ->assertSee(BoothType::OpenStall->label())
            ->assertSee(BoothType::FreeArea->label());
    }
}
