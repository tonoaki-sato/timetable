<?php

namespace Tests\Feature;

use App\Actions\Equipment\DownloadEquipmentRequirementsPdfAction;
use App\DTOs\WorkspaceContextDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaItemRole;
use App\Enums\ParticipationDay;
use App\Enums\WorkspaceMode;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\BoothFacilityMasterEquipment;
use App\Models\Equipment;
use App\Models\EquipmentRentalPrice;
use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use App\Models\GozaApplication;
use App\Models\GozaItem;
use App\Models\Location;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapBarricade;
use App\Models\SiteMapCone;
use App\Models\SiteMapConeBar;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use App\Services\EquipmentRequirementAggregationService;
use App\Services\ReadinessChecklistService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentRequirementSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $viewer;

    protected FestivalEdition $edition2026;

    protected FestivalEdition $edition2027;

    protected Timetable $day1;

    protected Timetable $day2;

    protected Timetable $edition2027Day1;

    protected Equipment $pipeTent;

    protected Equipment $foldingTable;

    protected Equipment $gozaWeight;

    protected Equipment $cone;

    protected Equipment $coneWeight;

    protected Equipment $coneBar;

    protected Equipment $barricadeA;

    protected Equipment $unusedEquip;

    protected Equipment $personalBrush;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $this->edition2026 = FestivalEdition::factory()->create([
            'year' => 2026,
            'edition_number' => 10,
            'name' => '2026年 宿場まつり',
            'status' => 'open',
        ]);
        $this->edition2027 = FestivalEdition::factory()->create([
            'year' => 2027,
            'edition_number' => 11,
            'name' => '2027年 宿場まつり',
            'status' => 'draft',
        ]);

        $baseMap = SiteBaseMap::factory()->asDefault()->create();

        $this->day1 = Timetable::factory()->create([
            'festival_edition_id' => $this->edition2026->id,
            'name' => '本祭1日目',
            'target_date' => '2026-10-17',
        ]);
        $this->day2 = Timetable::factory()->create([
            'festival_edition_id' => $this->edition2026->id,
            'name' => '本祭2日目',
            'target_date' => '2026-10-18',
        ]);
        $this->edition2027Day1 = Timetable::factory()->create([
            'festival_edition_id' => $this->edition2027->id,
            'name' => '2027本祭1日目',
            'target_date' => '2027-10-16',
        ]);

        $warehouse = Location::factory()->create(['name' => '番所地下倉庫']);
        $owner = Staff::factory()->create(['name' => '佐藤 外亮']);

        $this->pipeTent = Equipment::factory()->rental()->create([
            'code' => 'EQ-TENT',
            'name' => '=テスト大型テント',
            'specification' => '2K×3K',
            'unit' => '張',
        ]);
        EquipmentRentalPrice::create([
            'equipment_id' => $this->pipeTent->id,
            'unit_price' => 10000,
            'revised_at' => '2026-06-01',
            'created_by' => $this->admin->id,
        ]);

        $this->foldingTable = Equipment::factory()->rental()->create([
            'code' => 'EQ-TABLE',
            'name' => '折りたたみ長机',
            'specification' => '1800x450',
            'unit' => '台',
        ]);
        EquipmentRentalPrice::create([
            'equipment_id' => $this->foldingTable->id,
            'unit_price' => 1500,
            'revised_at' => '2026-06-01',
            'created_by' => $this->admin->id,
        ]);

        $this->gozaWeight = Equipment::factory()->committee($warehouse)->create([
            'code' => 'goza_weight',
            'name' => 'タープ用ウエイト',
            'unit' => '個',
        ]);

        $this->cone = Equipment::factory()->committee($warehouse)->create([
            'code' => Equipment::CODE_SAFETY_CONE,
            'name' => 'カラーコーン',
            'unit' => '個',
        ]);
        $this->coneWeight = Equipment::factory()->committee($warehouse)->create([
            'code' => Equipment::CODE_SAFETY_CONE_WEIGHT,
            'name' => 'カラーコーン用ウエイト',
            'unit' => '個',
        ]);
        $this->coneBar = Equipment::factory()->committee($warehouse)->create([
            'code' => Equipment::CODE_SAFETY_CONE_BAR,
            'name' => 'コーンバー',
            'unit' => '本',
        ]);
        $this->barricadeA = Equipment::factory()->committee($warehouse)->create([
            'code' => Equipment::CODE_SAFETY_BARRICADE_A,
            'name' => 'A型バリケード',
            'unit' => '台',
        ]);
        $this->unusedEquip = Equipment::factory()->committee($warehouse)->create([
            'code' => 'EQ-UNUSED',
            'name' => '未使用予備資材',
            'unit' => '個',
        ]);
        $this->personalBrush = Equipment::factory()->personal($owner)->create([
            'code' => 'deck_brush',
            'name' => 'デッキブラシ',
            'unit' => '本',
        ]);

        // ござ市貸出マスタ（資機材マスターとは独立）
        $rentalTableItem = GozaItem::factory()->create([
            'item_role' => GozaItemRole::Table->value,
            'name' => '長机',
            'unit_pack_size' => 1,
        ]);
        $rentalWeightItem = GozaItem::factory()->create([
            'item_role' => GozaItemRole::Weight->value,
            'name' => 'ウエイト',
            'unit_pack_size' => 1,
        ]);

        $vendor = Vendor::factory()->create(['name' => 'テスト宿場商店']);

        // 2026 確定ござ市申込（長机3, ウエイト10）— 自動合算されないことの確認用
        $approvedApp = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition2026->id,
            'vendor_id' => $vendor->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $approvedApp->equipments()->create([
            'goza_item_id' => $rentalTableItem->id,
            'requested_qty' => 99,
            'unit_price' => 1000,
            'unit_pack_size' => 1,
            'unit_label' => '台',
            'subtotal_fee' => 99000,
        ]);

        // 2027 確定ござ市申込（自動集計されないことの確認用：長机15）
        $app2027 = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition2027->id,
            'vendor_id' => $vendor->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $app2027->equipments()->create([
            'goza_item_id' => $rentalTableItem->id,
            'requested_qty' => 15,
            'unit_price' => 1000,
            'unit_pack_size' => 1,
            'unit_label' => '台',
            'subtotal_fee' => 15000,
        ]);

        // ブース・設備マスター
        $area = Area::create(['name' => '本部エリア', 'display_order' => 1, 'is_active' => true]);

        // Day1: ござ市ブース（ブース・設備マスターへ直接手動登録した長机3, ウエイト10が集計対象となる）
        $gozaBoothDay1 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition2026->id,
            'area_id' => $area->id,
            'vendor_id' => $vendor->id,
            'name' => 'ござ市ブース',
            'booth_type' => BoothType::Tent->value,
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'participation_days' => ParticipationDay::Day1->value,
        ]);
        BoothFacilityMasterEquipment::create([
            'booth_facility_master_id' => $gozaBoothDay1->id,
            'equipment_id' => $this->foldingTable->id,
            'quantity' => 3,
            'notes' => 'ござ市ブース手動登録',
        ]);
        BoothFacilityMasterEquipment::create([
            'booth_facility_master_id' => $gozaBoothDay1->id,
            'equipment_id' => $this->gozaWeight->id,
            'quantity' => 10,
            'notes' => 'ござ市ブース手動登録',
        ]);

        // Day1: 非ござ市設備 HQ-01（テント4, 長机6）
        $hqDay1 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition2026->id,
            'area_id' => $area->id,
            'name' => '実行委員会本部',
            'category' => BoothFacilityCategory::Headquarters->value,
            'booth_type' => BoothType::Tent->value,
            'participation_days' => ParticipationDay::Day1->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $hqDay1->id, 'equipment_id' => $this->pipeTent->id, 'quantity' => 4, 'notes' => '本部2基＋救護2基']);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $hqDay1->id, 'equipment_id' => $this->foldingTable->id, 'quantity' => 6]);

        // Day2: 非ござ市設備 HQ-02（テント1, 長机1）
        $hqDay2 = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition2026->id,
            'area_id' => $area->id,
            'name' => '2日目本部縮小',
            'category' => BoothFacilityCategory::Headquarters->value,
            'booth_type' => BoothType::Tent->value,
            'participation_days' => ParticipationDay::Day2->value,
        ]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $hqDay2->id, 'equipment_id' => $this->pipeTent->id, 'quantity' => 1]);
        BoothFacilityMasterEquipment::create(['booth_facility_master_id' => $hqDay2->id, 'equipment_id' => $this->foldingTable->id, 'quantity' => 1]);

        $coneMap1 = SiteMap::factory()->cone()->create([
            'festival_edition_id' => $this->edition2026->id,
            'site_base_map_id' => $baseMap->id,
            'title' => '1日目カラーコーン配置図',
        ]);
        $coneMap2 = SiteMap::factory()->cone()->create([
            'festival_edition_id' => $this->edition2026->id,
            'site_base_map_id' => $baseMap->id,
            'title' => '2日目カラーコーン配置図',
        ]);

        // 図面1（コーン3・ウエイト3 + バー2 + A型バリケード1）
        $d1c1 = SiteMapCone::create(['site_map_id' => $coneMap1->id, 'equipment_id' => $this->cone->id, 'weight_equipment_id' => $this->coneWeight->id, 'pos_x' => 100, 'pos_y' => 100]);
        $d1c2 = SiteMapCone::create(['site_map_id' => $coneMap1->id, 'equipment_id' => $this->cone->id, 'weight_equipment_id' => $this->coneWeight->id, 'pos_x' => 120, 'pos_y' => 100]);
        $d1c3 = SiteMapCone::create(['site_map_id' => $coneMap1->id, 'equipment_id' => $this->cone->id, 'weight_equipment_id' => $this->coneWeight->id, 'pos_x' => 140, 'pos_y' => 100]);
        SiteMapConeBar::create(['site_map_id' => $coneMap1->id, 'equipment_id' => $this->coneBar->id, 'start_cone_id' => $d1c1->id, 'end_cone_id' => $d1c2->id]);
        SiteMapConeBar::create(['site_map_id' => $coneMap1->id, 'equipment_id' => $this->coneBar->id, 'start_cone_id' => $d1c2->id, 'end_cone_id' => $d1c3->id]);
        SiteMapBarricade::create(['site_map_id' => $coneMap1->id, 'equipment_id' => $this->barricadeA->id, 'barricade_type' => 'type_a', 'pos_x' => 200, 'pos_y' => 200]);

        // 図面2（コーン6・ウエイト6）=> 全カラーコーン配置図合算: コーン=3+6=9, ウエイト=3+6=9
        for ($i = 0; $i < 6; $i++) {
            SiteMapCone::create(['site_map_id' => $coneMap2->id, 'equipment_id' => $this->cone->id, 'weight_equipment_id' => $this->coneWeight->id, 'pos_x' => 100 + $i * 10, 'pos_y' => 200]);
        }
    }

    public function test_aggregates_goza_booths_and_cone_map_across_editions_without_double_counting(): void
    {
        $service = app(EquipmentRequirementAggregationService::class);
        $result2026 = $service->aggregateForEdition($this->edition2026);
        $this->assertArrayNotHasKey('daily_breakdown', $result2026);
        $this->assertArrayNotHasKey('daily_breakdown', $service->aggregateForEdition(null));

        $all2026 = collect(array_merge($result2026['committee_items'], $result2026['rental_items'], $result2026['personal_items']))
            ->keyBy('equipmentId');

        // 長机 = max(Day1: ござ市3+本部6=9, Day2: 1) = 9（ござ市申込側の99は自動合算されない）
        $tableDto = $all2026->get($this->foldingTable->id);
        $this->assertNotNull($tableDto);
        $this->assertSame(9, $tableDto->boothPeakQuantity);
        $this->assertSame(9, $tableDto->autoRequiredQuantity);
        $this->assertSame(9, $tableDto->totalRequiredQuantity);
        $this->assertSame(9 * 1500, $tableDto->estimatedRentalSubtotal);

        // パイプテント = max(Day1:4, Day2:1) = 4
        $tentDto = $all2026->get($this->pipeTent->id);
        $this->assertSame(4, $tentDto->totalRequiredQuantity);
        $this->assertSame(4 * 10000, $tentDto->estimatedRentalSubtotal);

        // タープウエイト = max(Day1:10, Day2:0) = 10
        $this->assertSame(10, $all2026->get($this->gozaWeight->id)->totalRequiredQuantity);

        // カラーコーン = 図面1(3) + 図面2(6) = 9（全カラーコーン配置図の単純合算）
        $coneDto = $all2026->get($this->cone->id);
        $this->assertSame(9, $coneDto->coneMapTotalQuantity);
        $this->assertSame(9, $coneDto->autoRequiredQuantity);
        $this->assertSame(9, $coneDto->totalRequiredQuantity);
        $this->assertCount(2, $coneDto->breakdowns);
        $this->assertSame('1日目カラーコーン配置図', $coneDto->breakdowns[0]['label']);
        $this->assertSame(3, $coneDto->breakdowns[0]['quantity']);
        $this->assertSame('2日目カラーコーン配置図', $coneDto->breakdowns[1]['label']);
        $this->assertSame(6, $coneDto->breakdowns[1]['quantity']);
        $this->assertStringContainsString('/site-maps/', (string) $coneDto->breakdowns[0]['url']);
        $this->assertStringContainsString('/site-maps/', (string) $coneDto->breakdowns[1]['url']);
        $this->assertNotSame($coneDto->breakdowns[0]['url'], $coneDto->breakdowns[1]['url']);

        // カラーコーン用ウエイト = 図面1(3) + 図面2(6) = 9
        $this->assertSame(9, $all2026->get($this->coneWeight->id)->totalRequiredQuantity);
        // コーンバー = 図面1(2) + 図面2(0) = 2
        $this->assertSame(2, $all2026->get($this->coneBar->id)->totalRequiredQuantity);
        // A型バリケード = 図面1(1) + 図面2(0) = 1
        $this->assertSame(1, $all2026->get($this->barricadeA->id)->totalRequiredQuantity);

        // サマリー（2026）：実行委員会備品5品目(31点)、レンタル2品目(13点)
        $this->assertSame(7, $result2026['summary']->totalRequiredItemCount);
        $this->assertSame(44, $result2026['summary']->totalRequiredQuantity);
        $this->assertSame(9, $result2026['summary']->totalConeCount);
        $this->assertSame(4 * 10000 + 9 * 1500, $result2026['summary']->rentalEstimatedSubtotalExclTax);

        // 2027開催回次は独立集計（申込15は自動合算されずブース未登録のため0）
        $result2027 = $service->aggregateForEdition($this->edition2027);
        $all2027 = collect(array_merge($result2027['committee_items'], $result2027['rental_items'], $result2027['personal_items']))
            ->keyBy('equipmentId');
        $this->assertSame(0, $all2027->get($this->foldingTable->id)->totalRequiredQuantity);
        $this->assertSame(0, $all2027->get($this->pipeTent->id)->totalRequiredQuantity);

        // 画面表示・フィルタ（only_needed=1）・Vite JS・CSP検証
        $res = $this->actingAs($this->viewer)
            ->get(route('equipments.requirements.index', ['festival_edition_id' => $this->edition2026->id]));
        $res->assertStatus(200);
        $res->assertSee('年次 資機材必要数・在庫管理');
        $res->assertDontSee('id="edition-select-switcher"', false);
        $res->assertSee('資機材手配・レンタルセクション');
        preg_match('/<nav aria-label="資機材手配・レンタルセクション".*?<\/nav>/s', (string) $res->getContent(), $tabNavMatches);
        $this->assertNotEmpty($tabNavMatches);
        $this->assertStringContainsString('年次必要数・在庫', $tabNavMatches[0]);
        $this->assertStringContainsString('レンタル数量・料金', $tabNavMatches[0]);
        $this->assertStringNotContainsString('拠点マスター', $tabNavMatches[0]);
        $this->assertStringNotContainsString('エリアマスター', $tabNavMatches[0]);
        $this->assertStringNotContainsString('白地図マスター', $tabNavMatches[0]);
        $res->assertSee('カラーコーン合計');
        $res->assertSee('参考税抜');
        $res->assertDontSee('開催日別 自動算定サマリー');
        $res->assertDontSee('見積へ →');
        $res->assertDontSee('レンタル数量・料金管理（発注書・諸経費）へ →');
        $res->assertDontSee('<span>機材・備品一覧</span>', false);
        $res->assertSee('1日目カラーコーン配置図');
        $res->assertSee('2日目カラーコーン配置図');
        $res->assertSee('=テスト大型テント');
        $res->assertSee('未使用予備資材');
        $res->assertSee('佐藤 外亮');
        $res->assertSee('9 台');

        $filteredRes = $this->actingAs($this->viewer)
            ->get(route('equipments.requirements.index', [
                'festival_edition_id' => $this->edition2026->id,
                'only_needed' => 1,
            ]));
        $filteredRes->assertStatus(200);
        $filteredRes->assertSee('=テスト大型テント');
        $filteredRes->assertDontSee('未使用予備資材');

        $content = (string) $filteredRes->getContent();
        $this->assertMatchesRegularExpression('/equipment-requirements(?:-[a-zA-Z0-9_-]+)?\.js/', $content);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $content);
    }

    public function test_bulk_save_sync_auto_and_clone_edition_manage_edition_specific_quantities(): void
    {
        // 1. 閲覧のみユーザーは編集系エンドポイントが403
        $this->actingAs($this->viewer)
            ->post(route('equipments.requirements.bulk-save'), [
                'festival_edition_id' => $this->edition2026->id,
                'items' => [
                    ['equipment_id' => $this->gozaWeight->id, 'required_quantity' => 12, 'stock_quantity' => 8],
                ],
            ])->assertForbidden();

        $this->actingAs($this->viewer)
            ->post(route('equipments.requirements.sync-auto'), ['festival_edition_id' => $this->edition2026->id])
            ->assertForbidden();

        // 2. 管理者による一括保存（2026回次：必要数量・在庫数・持込数・メモ、種別外カラムはnull正規化）
        $this->actingAs($this->admin)
            ->post(route('equipments.requirements.bulk-save'), [
                'festival_edition_id' => $this->edition2026->id,
                'items' => [
                    [
                        'equipment_id' => $this->gozaWeight->id,
                        'required_quantity' => 12,
                        'stock_quantity' => 8,
                        'bring_in_quantity' => 99,
                        'notes' => '4個破損のため買足し要',
                    ],
                    [
                        'equipment_id' => $this->personalBrush->id,
                        'required_quantity' => 3,
                        'stock_quantity' => 99,
                        'bring_in_quantity' => 2,
                        'notes' => '佐藤さん自宅から2本持込',
                    ],
                    [
                        'equipment_id' => $this->pipeTent->id,
                        'required_quantity' => 5,
                        'stock_quantity' => 10,
                        'bring_in_quantity' => 10,
                        'notes' => '予備1張含む',
                    ],
                ],
            ])->assertRedirect();

        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition2026->id,
            'equipment_id' => $this->gozaWeight->id,
            'required_quantity' => 12,
            'stock_quantity' => 8,
            'bring_in_quantity' => null,
            'notes' => '4個破損のため買足し要',
        ]);
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition2026->id,
            'equipment_id' => $this->personalBrush->id,
            'required_quantity' => 3,
            'stock_quantity' => null,
            'bring_in_quantity' => 2,
        ]);
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition2026->id,
            'equipment_id' => $this->pipeTent->id,
            'required_quantity' => 5,
            'stock_quantity' => null,
            'bring_in_quantity' => null,
        ]);

        // 2027回次は独立しており未登録のまま
        $this->assertSame(0, FestivalEditionEquipment::where('festival_edition_id', $this->edition2027->id)->count());

        // 過不足と集計反映の検証（ウエイト: 8-12=-4, デッキブラシ: 2-3=-1 => 不足2品目）
        $service = app(EquipmentRequirementAggregationService::class);
        $agg2026 = $service->aggregateForEdition($this->edition2026);
        $all2026 = collect(array_merge($agg2026['committee_items'], $agg2026['rental_items'], $agg2026['personal_items']))
            ->keyBy('equipmentId');

        $this->assertSame(-4, $all2026->get($this->gozaWeight->id)->shortageOrSurplus);
        $this->assertSame(-1, $all2026->get($this->personalBrush->id)->shortageOrSurplus);
        $this->assertSame(5, $all2026->get($this->pipeTent->id)->totalRequiredQuantity);
        $this->assertSame(5 * 10000, $all2026->get($this->pipeTent->id)->estimatedRentalSubtotal);
        $this->assertSame(2, $agg2026['summary']->shortageItemCount);

        // 3. 自動算定反映（stock_quantity / bring_in_quantity / notes は保持され required_quantity のみ更新）
        $this->actingAs($this->admin)
            ->post(route('equipments.requirements.sync-auto'), [
                'festival_edition_id' => $this->edition2026->id,
            ])->assertRedirect();

        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition2026->id,
            'equipment_id' => $this->gozaWeight->id,
            'required_quantity' => 10,
            'stock_quantity' => 8,
            'notes' => '4個破損のため買足し要',
        ]);
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition2026->id,
            'equipment_id' => $this->cone->id,
            'required_quantity' => 9,
        ]);

        // 4. 過去回次コピー（2026 → 2027、overwrite=0 の場合は既存2027行を上書きしない）
        FestivalEditionEquipment::factory()->create([
            'festival_edition_id' => $this->edition2027->id,
            'equipment_id' => $this->gozaWeight->id,
            'required_quantity' => 99,
            'stock_quantity' => 50,
            'notes' => '2027独自設定',
        ]);

        $this->actingAs($this->admin)
            ->post(route('equipments.requirements.clone-edition'), [
                'festival_edition_id' => $this->edition2027->id,
                'source_edition_id' => $this->edition2026->id,
                'overwrite' => '0',
            ])->assertRedirect();

        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition2027->id,
            'equipment_id' => $this->gozaWeight->id,
            'required_quantity' => 99,
            'stock_quantity' => 50,
        ]);
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition2027->id,
            'equipment_id' => $this->personalBrush->id,
            'bring_in_quantity' => 2,
        ]);

        // overwrite=1 で上書きコピー
        $this->actingAs($this->admin)
            ->post(route('equipments.requirements.clone-edition'), [
                'festival_edition_id' => $this->edition2027->id,
                'source_edition_id' => $this->edition2026->id,
                'overwrite' => '1',
            ])->assertRedirect();

        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition2027->id,
            'equipment_id' => $this->gozaWeight->id,
            'required_quantity' => 10,
            'stock_quantity' => 8,
        ]);
    }

    public function test_requirements_csv_and_pdf_export_work_and_preserve_dompdf_margins(): void
    {
        FestivalEditionEquipment::factory()->create([
            'festival_edition_id' => $this->edition2026->id,
            'equipment_id' => $this->gozaWeight->id,
            'required_quantity' => 10,
            'stock_quantity' => 8,
        ]);

        // CSV エクスポート検証（BOM付き・数式インジェクション無害化・必要数量・過不足出力）
        $csvRes = $this->actingAs($this->admin)
            ->get(route('equipments.requirements.export-csv', ['festival_edition_id' => $this->edition2026->id]));
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));
        $csvBody = $csvRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvBody);
        $this->assertStringContainsString("'=テスト大型テント", $csvBody);
        $this->assertStringContainsString(',9,9,', $csvBody);
        $this->assertStringContainsString(',10,8,-2,', $csvBody);

        // PDF エクスポート検証
        $pdfRes = $this->actingAs($this->admin)
            ->get(route('equipments.requirements.pdf', ['festival_edition_id' => $this->edition2026->id]));
        $pdfRes->assertStatus(200);
        $this->assertSame('application/pdf', $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        // DomPDF ページ余白（margin_top > 0）が保持されていること
        $dompdf = app(DownloadEquipmentRequirementsPdfAction::class)->renderDompdf($this->edition2026);
        $pageStyles = $dompdf->getCss()->get_page_styles();
        $this->assertGreaterThan(0, (float) $pageStyles['base']->margin_top);
    }

    public function test_readiness_checklist_reflects_annual_equipment_requirements(): void
    {
        $checklistService = app(ReadinessChecklistService::class);

        // 必要数ありの 2026 回次は ok
        $ctx2026 = new WorkspaceContextDTO(
            edition: $this->edition2026,
            timetable: $this->day1,
            mode: WorkspaceMode::Planning,
            isAutoOperationsDay: false,
            editions: new EloquentCollection([$this->edition2026]),
            editionTimetables: new EloquentCollection([$this->day1, $this->day2]),
        );
        $checklist2026 = $checklistService->evaluate($ctx2026);
        $equipItem2026 = collect($checklist2026['items'])->firstWhere('key', 'equipments');
        $this->assertNotNull($equipItem2026);
        $this->assertSame('ok', $equipItem2026->status);
        $this->assertSame(0, $equipItem2026->issueCount);
        $this->assertStringContainsString('7品目・計 44点', $equipItem2026->summary);
        $this->assertSame(
            route('equipments.requirements.index', ['festival_edition_id' => $this->edition2026->id]),
            $equipItem2026->actionUrl
        );

        // 資機材使用予定が0件の回次は warning
        $emptyEdition = FestivalEdition::factory()->create(['year' => 2028, 'edition_number' => 12]);
        $ctxEmpty = new WorkspaceContextDTO(
            edition: $emptyEdition,
            timetable: null,
            mode: WorkspaceMode::Planning,
            isAutoOperationsDay: false,
            editions: new EloquentCollection([$emptyEdition]),
            editionTimetables: new EloquentCollection,
        );
        $checklistEmpty = $checklistService->evaluate($ctxEmpty);
        $equipItemEmpty = collect($checklistEmpty['items'])->firstWhere('key', 'equipments');
        $this->assertNotNull($equipItemEmpty);
        $this->assertSame('warning', $equipItemEmpty->status);
        $this->assertSame(1, $equipItemEmpty->issueCount);
    }

    public function test_unauthenticated_users_cannot_access_requirements_routes(): void
    {
        $this->get(route('equipments.requirements.index'))->assertRedirect(route('login'));
        $this->get(route('equipments.requirements.export-csv', ['festival_edition_id' => $this->edition2026->id]))->assertRedirect(route('login'));
        $this->get(route('equipments.requirements.pdf', ['festival_edition_id' => $this->edition2026->id]))->assertRedirect(route('login'));
        $this->post(route('equipments.requirements.bulk-save'))->assertRedirect(route('login'));
        $this->put(route('equipments.requirements.items.update', $this->gozaWeight))->assertRedirect(route('login'));
        $this->post(route('equipments.requirements.sync-auto'))->assertRedirect(route('login'));
        $this->post(route('equipments.requirements.clone-edition'))->assertRedirect(route('login'));
    }

    public function test_requirements_table_columns_detail_modal_and_role_visibility(): void
    {
        FestivalEditionEquipment::factory()->create([
            'festival_edition_id' => $this->edition2026->id,
            'equipment_id' => $this->gozaWeight->id,
            'required_quantity' => 12,
            'stock_quantity' => 8,
            'notes' => 'ウエイト4個不足のため買い足し検討',
        ]);

        // viewer 閲覧時
        $viewerRes = $this->actingAs($this->viewer)
            ->get(route('equipments.requirements.index', ['festival_edition_id' => $this->edition2026->id]));
        $viewerRes->assertStatus(200);
        $viewerHtml = (string) $viewerRes->getContent();

        $this->assertSame(
            ['品名', '規格・寸法', '自動算定', '必要数量', '在庫数', '過不足'],
            $this->extractTableHeaders($viewerHtml, 'committee')
        );
        $this->assertSame(
            ['品名', '規格・寸法', '自動算定', '必要数量', '単価 / 概算(税抜)'],
            $this->extractTableHeaders($viewerHtml, 'rental')
        );
        $this->assertSame(
            ['品名', '規格・寸法', '所有者 / 保管場所', '自動算定', '必要数量', '持込数', '過不足'],
            $this->extractTableHeaders($viewerHtml, 'personal')
        );

        $viewerRes->assertDontSee('btn-edit-requirement', false);
        $viewerRes->assertDontSee('id="modal-equipment-requirement-edit"', false);
        $viewerRes->assertSee('id="modal-equipment-requirement-detail"', false);
        $viewerRes->assertSee('title="年次メモあり"', false);

        // 閲覧専用詳細モーダル内にフォームや編集・削除ボタンがないこと
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$viewerHtml);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);
        $detailModalNode = $xpath->query('//*[@id="modal-equipment-requirement-detail"]')->item(0);
        $this->assertNotNull($detailModalNode);
        $detailModalHtml = (string) $dom->saveHTML($detailModalNode);
        $this->assertSame(0, $xpath->query('.//form', $detailModalNode)->length);
        $this->assertSame(0, $xpath->query('.//*[contains(@class, "btn-edit-requirement")]', $detailModalNode)->length);
        $this->assertStringNotContainsString('削除', $detailModalHtml);

        // data-requirement JSON に詳細項目（コード・保管場所・年次メモ・自動算定内訳）が含まれること
        $this->assertMatchesRegularExpression('/data-requirement="([^"]*goza_weight[^"]*)"/u', $viewerHtml);
        preg_match_all('/data-requirement="([^"]+)"/u', $viewerHtml, $payloadMatches);
        $payloadsByCode = [];
        foreach ($payloadMatches[1] as $encoded) {
            $decoded = json_decode(html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
            if (is_array($decoded) && isset($decoded['code'])) {
                $payloadsByCode[$decoded['code']] = $decoded;
            }
        }

        $weightPayload = $payloadsByCode['goza_weight'] ?? null;
        $this->assertNotNull($weightPayload);
        $this->assertSame('番所地下倉庫', $weightPayload['storage_location_name']);
        $this->assertSame('ウエイト4個不足のため買い足し検討', $weightPayload['edition_notes']);
        $this->assertNotEmpty($weightPayload['breakdowns']);

        $tentPayload = $payloadsByCode['EQ-TENT'] ?? null;
        $this->assertNotNull($tentPayload);
        $this->assertSame(10000, $tentPayload['latest_rental_unit_price']);
        $this->assertNotEmpty($tentPayload['breakdowns']);

        $brushPayload = $payloadsByCode['deck_brush'] ?? null;
        $this->assertNotNull($brushPayload);
        $this->assertSame('佐藤 外亮', $brushPayload['owner_staff_name']);

        // Strict CSP & Vite アセット検証 (viewer)
        $this->assertMatchesRegularExpression('/equipment-requirements(?:-[a-zA-Z0-9_-]+)?\.js/', $viewerHtml);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $viewerHtml);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $viewerHtml);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $viewerHtml);

        // admin 閲覧時（操作列・編集ボタン・編集モーダルあり）
        $adminRes = $this->actingAs($this->admin)
            ->get(route('equipments.requirements.index', ['festival_edition_id' => $this->edition2026->id]));
        $adminRes->assertStatus(200);
        $adminHtml = (string) $adminRes->getContent();

        $this->assertSame(
            ['品名', '規格・寸法', '自動算定', '必要数量', '在庫数', '過不足', '操作'],
            $this->extractTableHeaders($adminHtml, 'committee')
        );
        $this->assertSame(
            ['品名', '規格・寸法', '自動算定', '必要数量', '単価 / 概算(税抜)', '操作'],
            $this->extractTableHeaders($adminHtml, 'rental')
        );
        $this->assertSame(
            ['品名', '規格・寸法', '所有者 / 保管場所', '自動算定', '必要数量', '持込数', '過不足', '操作'],
            $this->extractTableHeaders($adminHtml, 'personal')
        );

        $adminRes->assertSee('btn-edit-requirement', false);
        $adminRes->assertSee('id="modal-equipment-requirement-edit"', false);
        $this->assertMatchesRegularExpression('/equipment-requirements(?:-[a-zA-Z0-9_-]+)?\.js/', $adminHtml);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $adminHtml);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $adminHtml);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $adminHtml);
    }

    public function test_update_item_endpoint_and_bulk_save_preserves_existing_notes(): void
    {
        // viewer は 403
        $this->actingAs($this->viewer)
            ->put(route('equipments.requirements.items.update', $this->gozaWeight), [
                'festival_edition_id' => $this->edition2026->id,
                'required_quantity' => 15,
                'stock_quantity' => 10,
                'notes' => '不正更新',
            ])->assertForbidden();

        // 実行委員会備品: 個別更新（区分外の bring_in_quantity は null 正規化、only_needed 維持）
        $committeeRes = $this->actingAs($this->admin)
            ->put(route('equipments.requirements.items.update', $this->gozaWeight), [
                'festival_edition_id' => $this->edition2026->id,
                'only_needed' => '1',
                'required_quantity' => 14,
                'stock_quantity' => 9,
                'bring_in_quantity' => 99,
                'notes' => '倉庫棚Bで保管',
            ]);
        $committeeRes->assertRedirect(route('equipments.requirements.index', [
            'festival_edition_id' => $this->edition2026->id,
            'only_needed' => 1,
        ]));
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition2026->id,
            'equipment_id' => $this->gozaWeight->id,
            'required_quantity' => 14,
            'stock_quantity' => 9,
            'bring_in_quantity' => null,
            'notes' => '倉庫棚Bで保管',
        ]);

        // レンタル機材: 個別更新（stock / bring_in は null 正規化）
        $this->actingAs($this->admin)
            ->put(route('equipments.requirements.items.update', $this->pipeTent), [
                'festival_edition_id' => $this->edition2026->id,
                'required_quantity' => 6,
                'stock_quantity' => 50,
                'bring_in_quantity' => 50,
                'notes' => '予備2張追加手配',
            ])->assertRedirect();
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition2026->id,
            'equipment_id' => $this->pipeTent->id,
            'required_quantity' => 6,
            'stock_quantity' => null,
            'bring_in_quantity' => null,
            'notes' => '予備2張追加手配',
        ]);

        // 個人持込機材: 個別更新（stock は null 正規化）
        $this->actingAs($this->admin)
            ->put(route('equipments.requirements.items.update', $this->personalBrush), [
                'festival_edition_id' => $this->edition2026->id,
                'required_quantity' => 4,
                'stock_quantity' => 50,
                'bring_in_quantity' => 3,
                'notes' => '前日夕方搬入',
            ])->assertRedirect();
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition2026->id,
            'equipment_id' => $this->personalBrush->id,
            'required_quantity' => 4,
            'stock_quantity' => null,
            'bring_in_quantity' => 3,
            'notes' => '前日夕方搬入',
        ]);

        // notes キーを含まない bulk-save では既存の年次メモが保持されること
        $this->actingAs($this->admin)
            ->post(route('equipments.requirements.bulk-save'), [
                'festival_edition_id' => $this->edition2026->id,
                'items' => [
                    [
                        'equipment_id' => $this->gozaWeight->id,
                        'required_quantity' => 16,
                        'stock_quantity' => 11,
                    ],
                ],
            ])->assertRedirect();
        $this->assertDatabaseHas('festival_edition_equipments', [
            'festival_edition_id' => $this->edition2026->id,
            'equipment_id' => $this->gozaWeight->id,
            'required_quantity' => 16,
            'stock_quantity' => 11,
            'notes' => '倉庫棚Bで保管',
        ]);

        // 全項目空で個別保存するとレコードが削除されること
        $this->actingAs($this->admin)
            ->put(route('equipments.requirements.items.update', $this->gozaWeight), [
                'festival_edition_id' => $this->edition2026->id,
                'required_quantity' => '',
                'stock_quantity' => '',
                'notes' => '',
            ])->assertRedirect();
        $this->assertDatabaseMissing('festival_edition_equipments', [
            'festival_edition_id' => $this->edition2026->id,
            'equipment_id' => $this->gozaWeight->id,
        ]);
    }

    /**
     * @return list<string>
     */
    protected function extractTableHeaders(string $html, string $section): array
    {
        preg_match('/<table[^>]*data-section="'.preg_quote($section, '/').'".*?<thead>(.*?)<\/thead>/s', $html, $tableMatches);
        $this->assertNotEmpty($tableMatches, "Table for section '{$section}' was not found.");

        preg_match_all('/<th[^>]*>(.*?)<\/th>/s', $tableMatches[1], $thMatches);

        return array_map(
            static fn (string $raw): string => trim(preg_replace('/\s+/u', ' ', strip_tags($raw)) ?? ''),
            $thMatches[1]
        );
    }

    public function test_booth_peak_aggregation_handles_day1_day2_and_both_participation_schedules(): void
    {
        $area = Area::firstOrFail();

        // 両日参加の共通救護所 FA-BOTH に長机 1 脚を追加 => Day1: 3+6+1=10, Day2: 1+1=2 => ピーク10
        $faBoth = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition2026->id,
            'area_id' => $area->id,
            'name' => '両日救護所',
            'category' => BoothFacilityCategory::FirstAid->value,
            'participation_days' => ParticipationDay::Both->value,
        ]);
        BoothFacilityMasterEquipment::create([
            'booth_facility_master_id' => $faBoth->id,
            'equipment_id' => $this->foldingTable->id,
            'quantity' => 1,
        ]);

        // 2日目限定の設備 HQ-DAY2-EX にパイプテント 5 基 => Day1: 4, Day2: 1+5=6 => ピーク6
        $hqDay2Extra = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition2026->id,
            'area_id' => $area->id,
            'name' => '2日目追加テント',
            'category' => BoothFacilityCategory::Headquarters->value,
            'participation_days' => ParticipationDay::Day2->value,
        ]);
        BoothFacilityMasterEquipment::create([
            'booth_facility_master_id' => $hqDay2Extra->id,
            'equipment_id' => $this->pipeTent->id,
            'quantity' => 5,
        ]);

        $service = app(EquipmentRequirementAggregationService::class);
        $result = $service->aggregateForEdition($this->edition2026);
        $all = collect(array_merge($result['committee_items'], $result['rental_items'], $result['personal_items']))
            ->keyBy('equipmentId');

        $tableDto = $all->get($this->foldingTable->id);
        $this->assertSame(10, $tableDto->boothPeakQuantity);
        $this->assertSame(10, $tableDto->autoRequiredQuantity);

        $tentDto = $all->get($this->pipeTent->id);
        $this->assertSame(6, $tentDto->boothPeakQuantity);
    }
}
