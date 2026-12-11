<?php

namespace Tests\Feature;

use App\Enums\BoothCategory;
use App\Enums\BoothType;
use App\Enums\FacilityType;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\LayoutItemStatus;
use App\Enums\LayoutItemType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutItemEquipment;
use App\Models\LayoutMap;
use App\Models\SiteBaseMap;
use App\Models\SiteMapPlacement;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Timetable $timetable;

    protected LayoutMap $map;

    protected LayoutArea $areaA;

    protected LayoutArea $areaPark;

    protected LayoutItem $itemBoothA;

    protected LayoutItem $itemBoothB;

    protected LayoutItem $itemFacilityWater;

    protected LayoutItem $itemFacilityStaff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->timetable = Timetable::factory()->create([
            'name' => '2026年本祭1日目',
            'target_date' => '2026-10-18',
            'created_by' => $this->user->id,
        ]);

        $this->setupLayoutData();
    }

    /**
     * テスト用現場配置データのセットアップ
     */
    protected function setupLayoutData(): void
    {
        $this->map = LayoutMap::create([
            'timetable_id' => $this->timetable->id,
            'name' => 'メイン通り商店街配置図',
            'version_tag' => 'v1.0',
            'notes' => '現場配置計画テスト用データ',
            'created_by' => $this->user->id,
        ]);

        $this->areaA = LayoutArea::create([
            'name' => 'メイン通りA列（東側歩道）',
            'display_order' => 10,
            'is_active' => true,
        ]);

        $this->areaPark = LayoutArea::create([
            'name' => '北川駐車場内',
            'display_order' => 20,
            'is_active' => true,
        ]);

        // 出展者マスター
        $vendor = Vendor::create([
            'name' => '水浅青果',
            'contact_person' => '水浅 太郎',
            'contact' => '090-1111-2222',
        ]);

        // コマ1 (A99 - ブース)
        $this->itemBoothA = LayoutItem::create([
            'layout_map_id' => $this->map->id,
            'layout_area_id' => $this->areaA->id,
            'item_type' => LayoutItemType::Booth,
            'vendor_id' => $vendor->id,
            'code' => 'A99',
            'name' => '水浅青果 本店',
            'category' => BoothCategory::GozaCookedFood->value,
            'booth_type' => BoothType::Tent->value,
            'status' => LayoutItemStatus::Confirmed,
            'location_description' => 'セブンイレブン向かい',
            'notes' => '新鮮野菜販売',
            'display_order' => 1,
        ]);

        // コマ2 (B99 - ブース未定)
        $this->itemBoothB = LayoutItem::create([
            'layout_map_id' => $this->map->id,
            'layout_area_id' => $this->areaA->id,
            'item_type' => LayoutItemType::Booth,
            'vendor_id' => null,
            'code' => 'B99',
            'name' => null,
            'category' => BoothCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::OpenStall->value,
            'status' => LayoutItemStatus::Tentative,
            'display_order' => 2,
        ]);

        // 設備1: 給水設備 (W-99)
        $this->itemFacilityWater = LayoutItem::create([
            'layout_map_id' => $this->map->id,
            'layout_area_id' => $this->areaPark->id,
            'item_type' => LayoutItemType::Facility,
            'code' => 'W-99',
            'name' => '給水設備①',
            'category' => FacilityType::WaterSupply->value,
            'booth_type' => BoothType::OpenStall->value,
            'status' => LayoutItemStatus::Confirmed,
            'location_description' => '北川P入口',
            'notes' => 'ポリタンク常設',
            'display_order' => 1,
        ]);

        // 設備2: スタッフ控室 (STAFF-99)
        $this->itemFacilityStaff = LayoutItem::create([
            'layout_map_id' => $this->map->id,
            'layout_area_id' => $this->areaPark->id,
            'item_type' => LayoutItemType::Facility,
            'code' => 'STAFF-99',
            'name' => 'スタッフ控室',
            'category' => FacilityType::StaffRoom->value,
            'booth_type' => BoothType::PartnerBuilding->value,
            'status' => LayoutItemStatus::Tentative,
            'location_description' => '本部テント裏',
            'display_order' => 2,
        ]);
    }

    /**
     * 配置計画画面が表示されること
     */
    public function test_layout_dashboard_screen_can_be_rendered(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('timetables.layouts.index', $this->timetable));

        $response->assertStatus(200);
        $response->assertSee($this->timetable->name.' 配置一覧・集計');
        $response->assertSee('ござ市、インフラ設備などの配置集計とブース・設備一覧を管理します');
        $response->assertSee('区分別・エリア別サマリー（クリックで展開・一覧絞り込み）');
        $response->assertDontSee('消火器算定・制約');
        $response->assertSee('id="btnOpenCreateItemModal"', false);
        $response->assertDontSee('<span>出展・出店者マスター</span>', false);
        $response->assertDontSee('v1.0');
        $response->assertDontSee('ござ市・出店コマ割');
        $response->assertDontSee('メイン通り配置マップビュー');
        $response->assertDontSee('ZONE_A');
        $response->assertDontSee('全エリアの出展ブースおよび現場設備の配置状況一覧です。');
        $response->assertDontSee('出展一覧 →');
        $response->assertDontSee('現場設備一覧 →');

        // 折りたたみサマリー: 出展区分・設備区分
        $response->assertSee('出展ブース 2件');
        $response->assertSee('現場設備 2箇所');
        $response->assertSee('2エリア');
        $response->assertSee('出展区分 (全2件)');
        $response->assertSee('設備区分 (全2箇所)');
        $response->assertSee(route('timetables.layouts.index', [$this->timetable, 'item_type' => 'booth']));
        $response->assertSee(route('timetables.layouts.index', [$this->timetable, 'item_type' => 'facility']));
        $response->assertSee(route('timetables.layouts.index', [$this->timetable, 'item_type' => 'booth', 'category' => BoothCategory::GozaOutdoorCooking->value]));
        $response->assertSee(route('timetables.layouts.index', [$this->timetable, 'item_type' => 'facility', 'category' => FacilityType::WaterSupply->value]));

        // エリア別内訳
        $response->assertSee('エリア別内訳');
        $response->assertSee(route('timetables.layouts.index', [$this->timetable, 'area_id' => $this->areaA->id]));
        $response->assertSee(route('timetables.layouts.index', [$this->timetable, 'area_id' => $this->areaPark->id]));

        // 一覧テーブルデータ
        $response->assertSee('メイン通りA列（東側歩道）');
        $response->assertSee('北川駐車場内');
        $response->assertSee('給水設備①');
    }

    /**
     * 統合配置一覧・集計画面が表示され、7列構成・詳細モーダル・丸アイコン・layoutsグループタブが確認できること
     */
    public function test_items_list_screen_can_be_rendered(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('timetables.layouts.index', $this->timetable));

        $response->assertStatus(200);
        $response->assertSee('配置一覧・集計');
        $response->assertSee('ござ市、インフラ設備などの配置集計とブース・設備一覧を管理します。');
        $response->assertSee('新規配置追加');
        $response->assertSee('hover:bg-indigo-600 hover:text-white hover:border-indigo-600', false);
        $response->assertDontSee('配置計画に戻る');
        $response->assertDontSee('消火器算定・制約');
        $response->assertSee('配置一覧（全4件）');
        $response->assertSee('A99');
        $response->assertSee('B99');
        $response->assertSee('W-99');
        $response->assertSee('STAFF-99');
        $response->assertSee('テント');
        $response->assertSee('露店・露出');
        $response->assertSee('提携建屋内');
        $response->assertSee('🟢');
        $response->assertSee('🟡');

        // コード列の直後に種別絵文字アイコンが付いていないこと（コードのみのシンプルなバッジ表示）
        $response->assertDontSee('>A99</span><span class="text-[10px]', false);

        // 一覧画面最下部に重複した「変更を保存する」ボタンが露出していないこと（モーダルフォーム内のみに1つ存在）
        $this->assertSame(
            1,
            substr_count($response->getContent(), '💾 変更を保存する'),
            'There should be exactly one save button on the page (inside itemEditModal).'
        );

        // 詳細モーダルの基本情報カードが削除され、ヘッダーにインライン統合されていること
        $response->assertDontSee('grid grid-cols-2 gap-2 bg-slate-50 p-3 rounded-xl', false);

        // モーダル要素とスクリプトが正しくレンダリングされていること
        $response->assertSee('itemEditModal');
        $response->assertSee('modal-item-detail');
        $response->assertSee('detail-vendor-multiple-booths-container');
        $content = $response->getContent();
        $this->assertTrue(
            str_contains($content, 'booths.js') || str_contains($content, 'booths-'),
            'booths.js script should be rendered on the page.'
        );
    }

    /**
     * 配置一覧画面でエリアによる絞り込みが機能すること
     */
    public function test_items_list_screen_can_filter_by_area(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('timetables.layouts.index', [
                $this->timetable,
                'area_id' => $this->areaA->id,
            ]));

        $response->assertStatus(200);
        $response->assertSee('A99');
        $response->assertSee('B99');
        $response->assertDontSee('W-99');
        $response->assertDontSee('STAFF-99');
        $response->assertSee('クリア');
    }

    /**
     * 配置一覧画面で区分による絞り込みが機能すること
     */
    public function test_items_list_screen_can_filter_by_category(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('timetables.layouts.index', [
                $this->timetable,
                'item_type' => 'booth',
                'category' => BoothCategory::GozaCookedFood->value,
            ]));

        $response->assertStatus(200);
        $response->assertSee('A99');
        $response->assertDontSee('B99'); // B99 は GozaGeneralGoods
        $response->assertDontSee('W-99');
        $response->assertDontSee('STAFF-99');
        $response->assertSee('クリア');

        // 設備区分での絞り込み
        $facilityResponse = $this->actingAs($this->user)
            ->get(route('timetables.layouts.index', [
                $this->timetable,
                'item_type' => 'facility',
                'category' => FacilityType::WaterSupply->value,
            ]));

        $facilityResponse->assertStatus(200);
        $facilityResponse->assertSee('W-99');
        $facilityResponse->assertDontSee('STAFF-99');
        $facilityResponse->assertDontSee('A99');
        $facilityResponse->assertDontSee('B99');
        $facilityResponse->assertSee('クリア');
    }

    /**
     * 新規ブース配置が登録できること
     */
    public function test_booth_item_can_be_created(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('timetables.layouts.booths.store', $this->timetable), [
                'item_type' => 'booth',
                'code' => 'KC-01',
                'layout_area_id' => $this->areaPark->id,
                'name' => 'テストキッチンカー',
                'category' => BoothCategory::GozaOutdoorCooking->value,
                'booth_type' => BoothType::KitchenCar->value,
                'status' => 'confirmed',
                'location_description' => '駐車場入口横',
                'notes' => '牛串、フランクフルト。発電機持参',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('layout_items', [
            'layout_map_id' => $this->map->id,
            'layout_area_id' => $this->areaPark->id,
            'item_type' => 'booth',
            'code' => 'KC-01',
            'name' => 'テストキッチンカー',
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::KitchenCar->value,
            'status' => 'confirmed',
            'notes' => '牛串、フランクフルト。発電機持参',
        ]);
    }

    /**
     * 新規設備が同一エンドポイントから登録でき、ブース形態（提携建屋内）も保存されること
     */
    public function test_facility_item_can_be_created(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('timetables.layouts.booths.store', $this->timetable), [
                'item_type' => 'facility',
                'code' => 'STAFF-NEW',
                'layout_area_id' => $this->areaPark->id,
                'name' => '第2スタッフ控室',
                'category' => FacilityType::StaffRoom->value,
                'booth_type' => BoothType::PartnerBuilding->value,
                'status' => 'tentative',
                'location_description' => '商店街会館2階',
                'notes' => '新規配備テスト',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('layout_items', [
            'layout_map_id' => $this->map->id,
            'item_type' => 'facility',
            'code' => 'STAFF-NEW',
            'name' => '第2スタッフ控室',
            'category' => FacilityType::StaffRoom->value,
            'booth_type' => BoothType::PartnerBuilding->value,
            'status' => 'tentative',
            'location_description' => '商店街会館2階',
        ]);
    }

    /**
     * 配置情報（区分・形態・状態・notes）の更新ができること
     */
    public function test_layout_item_can_be_updated(): void
    {
        $response = $this->actingAs($this->user)
            ->put(route('timetables.layouts.booths.update', [$this->timetable, $this->itemBoothA]), [
                'item_type' => 'booth',
                'code' => 'A99-REV',
                'layout_area_id' => $this->areaA->id,
                'name' => '水浅青果 焼き芋店',
                'category' => BoothCategory::GozaOutdoorCooking->value,
                'booth_type' => BoothType::PartnerBuilding->value,
                'status' => 'confirmed',
                'location_description' => 'セブンイレブン向かい',
                'notes' => '石焼き芋、焼きとうもろこし。三方幕テント持参確認',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('layout_items', [
            'id' => $this->itemBoothA->id,
            'code' => 'A99-REV',
            'name' => '水浅青果 焼き芋店',
            'category' => BoothCategory::GozaOutdoorCooking->value,
            'booth_type' => BoothType::PartnerBuilding->value,
            'status' => 'confirmed',
            'notes' => '石焼き芋、焼きとうもろこし。三方幕テント持参確認',
        ]);
    }

    /**
     * 配置が削除できること
     */
    public function test_layout_item_can_be_deleted(): void
    {
        $response = $this->actingAs($this->user)
            ->delete(route('timetables.layouts.booths.destroy', [$this->timetable, $this->itemBoothA]));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('layout_items', [
            'id' => $this->itemBoothA->id,
        ]);
    }

    /**
     * 表示種別によるフィルタリングができること
     */
    public function test_filter_items_by_type(): void
    {
        // 現場設備のみ表示
        $response = $this->actingAs($this->user)
            ->get(route('timetables.layouts.index', [$this->timetable, 'item_type' => 'facility']));

        $response->assertStatus(200);
        $response->assertSee('W-99');
        $response->assertSee('STAFF-99');
        $response->assertDontSee('A99');
        $response->assertDontSee('B99');

        // 出店ブースのみ表示
        $responseBooth = $this->actingAs($this->user)
            ->get(route('timetables.layouts.index', [$this->timetable, 'item_type' => 'booth']));

        $responseBooth->assertStatus(200);
        $responseBooth->assertSee('A99');
        $responseBooth->assertSee('B99');
        $responseBooth->assertDontSee('W-99');
        $responseBooth->assertDontSee('STAFF-99');
    }

    /**
     * 同一配置図面内でのコード重複登録がエラーとなり、小文字コードは大文字正規化されること
     */
    public function test_duplicate_code_is_rejected_and_code_is_normalized_to_uppercase(): void
    {
        $this->actingAs($this->user)
            ->post(route('timetables.layouts.booths.store', $this->timetable), [
                'item_type' => 'booth',
                'code' => 'a99',
                'layout_area_id' => $this->areaA->id,
                'category' => BoothCategory::GozaCookedFood->value,
                'booth_type' => BoothType::Tent->value,
                'status' => 'confirmed',
            ])
            ->assertSessionHasErrors('code');

        $this->actingAs($this->user)
            ->post(route('timetables.layouts.booths.store', $this->timetable), [
                'item_type' => 'booth',
                'code' => ' c01 ',
                'layout_area_id' => $this->areaA->id,
                'category' => BoothCategory::GozaCookedFood->value,
                'booth_type' => BoothType::Tent->value,
                'status' => 'confirmed',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('layout_items', [
            'layout_map_id' => $this->map->id,
            'code' => 'C01',
        ]);
    }

    /**
     * 台帳のコード・区分更新が白地図配置へ自動同期され、台帳削除時は白地図配置もカスケード削除されること
     */
    public function test_layout_item_update_syncs_placement_and_delete_cascades(): void
    {
        $baseMap = SiteBaseMap::factory()->asDefault()->create();
        $this->timetable->update(['site_base_map_id' => $baseMap->id]);

        $placement = SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $baseMap->id,
            'layout_item_id' => $this->itemBoothA->id,
            'shape_type' => 'booth_with_tent',
            'display_text' => 'A99',
            'color_theme' => 'green',
            'pos_x' => 725.58,
            'pos_y' => 950.0,
        ]);

        // 配置一覧画面で配置済・未配置ステータスとエディタ遷移URLが表示されること
        $indexRes = $this->actingAs($this->user)
            ->get(route('timetables.layouts.index', $this->timetable));
        $indexRes->assertOk();
        $indexRes->assertSee('マップ配置済 1 / 4件');
        $indexRes->assertSee(route('timetables.site-maps.editor', [$this->timetable, 'focus_item' => $this->itemBoothA->id]), false);
        $indexRes->assertSee(route('timetables.site-maps.editor', [$this->timetable, 'place_item' => $this->itemBoothB->id]), false);

        // placement_status フィルタ検証
        $this->actingAs($this->user)
            ->get(route('timetables.layouts.index', [$this->timetable, 'placement_status' => 'placed']))
            ->assertOk()
            ->assertSee('A99')
            ->assertDontSee('B99');

        // 台帳のコード・区分を変更 → 白地図配置へ自動同期
        $this->actingAs($this->user)
            ->put(route('timetables.layouts.booths.update', [$this->timetable, $this->itemBoothA]), [
                'item_type' => 'booth',
                'code' => 'A77',
                'layout_area_id' => $this->areaA->id,
                'name' => '水浅青果 本店',
                'category' => BoothCategory::GozaOutdoorCooking->value,
                'booth_type' => BoothType::Tent->value,
                'status' => 'confirmed',
            ])
            ->assertRedirect();

        $placement->refresh();
        $this->assertSame('A77', $placement->display_text);
        $this->assertSame('red', $placement->color_theme);

        // 台帳削除 → 白地図配置もカスケード削除（幽霊オブジェクトなし）
        $this->actingAs($this->user)
            ->delete(route('timetables.layouts.booths.destroy', [$this->timetable, $this->itemBoothA]))
            ->assertRedirect();

        $this->assertDatabaseMissing('site_map_placements', ['id' => $placement->id]);
    }

    /**
     * 別日程複製時に白地図配置座標も新しい layout_item_id へリマップして複製されること
     */
    public function test_copy_from_timetable_also_copies_site_map_placements(): void
    {
        $baseMap = SiteBaseMap::factory()->asDefault()->create();
        $this->timetable->update(['site_base_map_id' => $baseMap->id]);

        SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $baseMap->id,
            'layout_item_id' => $this->itemBoothA->id,
            'shape_type' => 'booth_with_tent',
            'display_text' => 'A99',
            'color_theme' => 'green',
            'pos_x' => 725.58,
            'pos_y' => 950.0,
        ]);
        SiteMapPlacement::create([
            'timetable_id' => $this->timetable->id,
            'site_base_map_id' => $baseMap->id,
            'layout_item_id' => null,
            'shape_type' => 'area_note',
            'display_text' => '注記メモ',
            'color_theme' => 'black',
            'pos_x' => 120.0,
            'pos_y' => 140.0,
        ]);

        $day2 = Timetable::factory()->create([
            'name' => '2026年本祭2日目',
            'target_date' => '2026-10-19',
            'site_base_map_id' => $baseMap->id,
            'created_by' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->post(route('timetables.layouts.copy-from', $day2), [
                'source_timetable_id' => $this->timetable->id,
                'copy_map_placements' => '1',
                'overwrite' => '1',
            ])
            ->assertRedirect(route('timetables.layouts.index', $day2));

        $day2Map = LayoutMap::where('timetable_id', $day2->id)->firstOrFail();
        $day2BoothA = LayoutItem::where('layout_map_id', $day2Map->id)->where('code', 'A99')->firstOrFail();

        $this->assertDatabaseHas('site_map_placements', [
            'timetable_id' => $day2->id,
            'site_base_map_id' => $baseMap->id,
            'layout_item_id' => $day2BoothA->id,
            'display_text' => 'A99',
            'pos_x' => 725.58,
        ]);
        $this->assertDatabaseHas('site_map_placements', [
            'timetable_id' => $day2->id,
            'site_base_map_id' => $baseMap->id,
            'layout_item_id' => null,
            'shape_type' => 'area_note',
            'display_text' => '注記メモ',
        ]);
    }

    /**
     * 非ござ市のブース・設備でマスター資機材との紐付け登録・更新および一覧表示ができること
     */
    public function test_non_goza_item_equipments_can_be_stored_updated_and_rendered(): void
    {
        $tent = Equipment::factory()->rental()->create(['name' => '本部用パイプテント', 'unit' => '張']);
        $table = Equipment::factory()->rental()->create(['name' => '会議用長机', 'unit' => '台']);

        // 重複equipment_idはバリデーションエラーになること
        $this->actingAs($this->user)
            ->post(route('timetables.layouts.booths.store', $this->timetable), [
                'item_type' => 'facility',
                'code' => 'HQ-DUP',
                'layout_area_id' => $this->areaPark->id,
                'name' => '重複検証',
                'category' => FacilityType::Headquarters->value,
                'booth_type' => BoothType::Tent->value,
                'status' => 'confirmed',
                'equipments' => [
                    ['equipment_id' => $tent->id, 'quantity' => 2],
                    ['equipment_id' => $tent->id, 'quantity' => 1],
                ],
            ])
            ->assertSessionHasErrors('equipments.1.equipment_id');

        // 新規作成時に使用資機材を指定（空白行は自動除外）
        $this->actingAs($this->user)
            ->post(route('timetables.layouts.booths.store', $this->timetable), [
                'item_type' => 'facility',
                'code' => 'HQ-10',
                'layout_area_id' => $this->areaPark->id,
                'name' => '実行委員会本部テント',
                'category' => FacilityType::Headquarters->value,
                'booth_type' => BoothType::Tent->value,
                'status' => 'confirmed',
                'equipments' => [
                    ['equipment_id' => $tent->id, 'quantity' => 3, 'notes' => '本部正面'],
                    ['equipment_id' => '', 'quantity' => ''],
                    ['equipment_id' => $table->id, 'quantity' => 4, 'notes' => ''],
                ],
            ])
            ->assertRedirect();

        $hq = LayoutItem::where('code', 'HQ-10')->firstOrFail();
        $this->assertDatabaseHas('layout_item_equipments', [
            'layout_item_id' => $hq->id,
            'equipment_id' => $tent->id,
            'quantity' => 3,
        ]);
        $this->assertDatabaseHas('layout_item_equipments', [
            'layout_item_id' => $hq->id,
            'equipment_id' => $table->id,
            'quantity' => 4,
        ]);

        // 更新時に使用資機材を差し替え
        $this->actingAs($this->user)
            ->put(route('timetables.layouts.booths.update', [$this->timetable, $hq]), [
                'item_type' => 'facility',
                'code' => 'HQ-10',
                'layout_area_id' => $this->areaPark->id,
                'name' => '実行委員会本部テント',
                'category' => FacilityType::Headquarters->value,
                'booth_type' => BoothType::Tent->value,
                'status' => 'confirmed',
                'equipments' => [
                    ['equipment_id' => $table->id, 'quantity' => 6, 'notes' => '増設'],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('layout_item_equipments', [
            'layout_item_id' => $hq->id,
            'equipment_id' => $tent->id,
        ]);
        $this->assertDatabaseHas('layout_item_equipments', [
            'layout_item_id' => $hq->id,
            'equipment_id' => $table->id,
            'quantity' => 6,
            'notes' => '増設',
        ]);

        // 一覧画面にマスター選択肢（masterEquipments）および使用資機材チップが描画されること
        $indexRes = $this->actingAs($this->user)->get(route('timetables.layouts.index', $this->timetable));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('本部用パイプテント');
        $indexRes->assertSee('会議用長机');
        $indexRes->assertSee('6台');
    }

    /**
     * ござ市連動ブース（goza_application_id 設定時）は二重計上防止のため layout_item_equipments を保持しないこと
     */
    public function test_goza_linked_booth_never_stores_layout_item_equipments(): void
    {
        $edition = FestivalEdition::factory()->create();
        $vendor = Vendor::factory()->create();
        $app = GozaApplication::factory()->create([
            'festival_edition_id' => $edition->id,
            'vendor_id' => $vendor->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $equip = Equipment::factory()->rental()->create(['name' => '二重計上防止資材', 'unit' => '脚']);

        // 1. 新規登録時に goza_application_id と同時に equipments を送っても保存されないこと
        $this->actingAs($this->user)
            ->post(route('timetables.layouts.booths.store', $this->timetable), [
                'item_type' => 'booth',
                'code' => 'GZ-01',
                'layout_area_id' => $this->areaA->id,
                'vendor_id' => $vendor->id,
                'goza_application_id' => $app->id,
                'name' => 'ござ市出店ブース',
                'category' => BoothCategory::GozaGeneralGoods->value,
                'booth_type' => BoothType::Tent->value,
                'status' => 'confirmed',
                'equipments' => [
                    ['equipment_id' => $equip->id, 'quantity' => 5],
                ],
            ])
            ->assertRedirect();

        $gozaBooth = LayoutItem::where('code', 'GZ-01')->firstOrFail();
        $this->assertSame(0, LayoutItemEquipment::where('layout_item_id', $gozaBooth->id)->count());

        // 2. 既存非ござ市コマに資機材を登録後、goza_application_id を紐付けて更新すると既存資機材も削除されること
        LayoutItemEquipment::create([
            'layout_item_id' => $this->itemBoothB->id,
            'equipment_id' => $equip->id,
            'quantity' => 3,
        ]);

        $this->actingAs($this->user)
            ->put(route('timetables.layouts.booths.update', [$this->timetable, $this->itemBoothB]), [
                'item_type' => 'booth',
                'code' => $this->itemBoothB->code,
                'layout_area_id' => $this->areaA->id,
                'vendor_id' => $vendor->id,
                'goza_application_id' => $app->id,
                'name' => '途中からござ市連動',
                'category' => BoothCategory::GozaGeneralGoods->value,
                'booth_type' => BoothType::Tent->value,
                'status' => 'confirmed',
                'equipments' => [
                    ['equipment_id' => $equip->id, 'quantity' => 3],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(0, LayoutItemEquipment::where('layout_item_id', $this->itemBoothB->id)->count());
    }

    /**
     * 別日程複製時に各コマの layout_item_equipments も新しい layout_item_id へ複製されること
     */
    public function test_copy_from_timetable_also_copies_layout_item_equipments(): void
    {
        $tank = Equipment::factory()->rental()->create(['name' => '給水設備一式', 'unit' => '台']);
        LayoutItemEquipment::create([
            'layout_item_id' => $this->itemFacilityWater->id,
            'equipment_id' => $tank->id,
            'quantity' => 2,
            'notes' => 'ポリタンク付き',
        ]);

        $day2 = Timetable::factory()->create([
            'name' => '2026年本祭2日目',
            'target_date' => '2026-10-19',
            'created_by' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->post(route('timetables.layouts.copy-from', $day2), [
                'source_timetable_id' => $this->timetable->id,
                'overwrite' => '1',
            ])
            ->assertRedirect(route('timetables.layouts.index', $day2));

        $day2Map = LayoutMap::where('timetable_id', $day2->id)->firstOrFail();
        $day2Water = LayoutItem::where('layout_map_id', $day2Map->id)->where('code', 'W-99')->firstOrFail();

        $this->assertDatabaseHas('layout_item_equipments', [
            'layout_item_id' => $day2Water->id,
            'equipment_id' => $tank->id,
            'quantity' => 2,
            'notes' => 'ポリタンク付き',
        ]);
    }
}
