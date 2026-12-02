<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\Location;
use App\Models\LocationType;
use App\Models\LogisticsOperation;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private LocationType $storageType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        $this->storageType = LocationType::create([
            'name' => 'storage',
            'label' => '倉庫・保管庫',
            'color' => 'indigo',
            'display_order' => 1,
            'is_active' => true,
        ]);

        Timetable::factory()->create(['target_date' => '2026-10-11', 'name' => '1日目']);
        Timetable::factory()->create(['target_date' => '2026-10-12', 'name' => '2日目']);
    }

    /**
     * 資材管理一覧画面が表示され、3区分（committee / rental / personal）でフィルタでき、モーダルDOM・Vite JSが含まれること
     */
    public function test_index_displays_and_filters_equipments(): void
    {
        $this->actingAs($this->operator);

        $location = Location::factory()->create([
            'location_type_id' => $this->storageType->id,
            'name' => '番所地下倉庫',
        ]);

        Equipment::factory()->committee()->create([
            'name' => '立て看板',
            'storage_location_id' => $location->id,
        ]);
        Equipment::factory()->rental()->create([
            'name' => '貸出用発電機セット',
            'specification' => '3kVA',
        ]);
        Equipment::factory()->personal()->create(['name' => '私物折りたたみ台車']);

        $response = $this->get(route('equipments.index'));
        $response->assertStatus(200);
        $response->assertSee('機材・備品一覧');
        $response->assertSee('立て看板');
        $response->assertSee('番所地下倉庫');
        $response->assertSee('貸出用発電機セット');
        $response->assertSee('3kVA');
        $response->assertSee('イベント会社手配');
        $response->assertSee('私物折りたたみ台車');
        $response->assertSee('個人保管（持ち込み）');

        // 画面専用JS・モーダルDOM・拠点セレクト・新項目DOMが存在すること
        $html = (string) $response->getContent();
        $this->assertMatchesRegularExpression('/equipments(?:-[a-zA-Z0-9_-]+)?\.js/', $html);
        $response->assertSee('id="modal-equipment-detail"', false);
        $response->assertSee('id="detail-equipment-specification"', false);
        $response->assertSee('id="detail-equipment-rental-price"', false);
        $response->assertSee('id="detail-equipment-price-histories"', false);
        $response->assertSee('id="modal-equipment-form"', false);
        $response->assertSee('id="equipment_specification"', false);
        $response->assertSee('id="rental-quantity-notice"', false);
        $response->assertSee('id="equipment_rental_unit_price"', false);
        $response->assertSee('id="btn-open-create-equipment"', false);
        $response->assertSee('<select id="storage_location_id" name="storage_location_id"', false);

        // 委員会管理のみフィルタ
        $committeeResponse = $this->get(route('equipments.index', ['type' => 'committee']));
        $committeeResponse->assertSee('立て看板');
        $committeeResponse->assertDontSee('貸出用発電機セット');
        $committeeResponse->assertDontSee('私物折りたたみ台車');

        // レンタルのみフィルタ
        $rentalResponse = $this->get(route('equipments.index', ['type' => 'rental']));
        $rentalResponse->assertSee('貸出用発電機セット');
        $rentalResponse->assertDontSee('立て看板');
        $rentalResponse->assertDontSee('私物折りたたみ台車');

        // 私物のみフィルタ
        $personalResponse = $this->get(route('equipments.index', ['type' => 'personal']));
        $personalResponse->assertSee('私物折りたたみ台車');
        $personalResponse->assertDontSee('立て看板');
        $personalResponse->assertDontSee('貸出用発電機セット');
    }

    /**
     * キーワード検索で資材名および定常保管場所（拠点マスター名）で絞り込めること
     */
    public function test_index_keyword_search_includes_storage_location_name(): void
    {
        $this->actingAs($this->operator);

        $bansho = Location::factory()->create([
            'location_type_id' => $this->storageType->id,
            'name' => '番所地下倉庫',
        ]);
        $community = Location::factory()->create([
            'location_type_id' => $this->storageType->id,
            'name' => 'コミュニティルーム',
        ]);

        Equipment::factory()->committee()->create([
            'name' => '特製カラーコーン',
            'storage_location_id' => $bansho->id,
        ]);
        Equipment::factory()->committee()->create([
            'name' => '誘導看板セット',
            'storage_location_id' => $community->id,
        ]);
        Equipment::factory()->rental()->create(['name' => '大型パイプテント']);

        // 資材名検索
        $searchRes = $this->get(route('equipments.index', ['keyword' => '特製']));
        $searchRes->assertSee('特製カラーコーン');
        $searchRes->assertDontSee('大型パイプテント');

        // 拠点マスター名での検索
        $locationSearchRes = $this->get(route('equipments.index', ['keyword' => 'コミュニティ']));
        $locationSearchRes->assertSee('誘導看板セット');
        $locationSearchRes->assertDontSee('特製カラーコーン');
        $locationSearchRes->assertDontSee('大型パイプテント');
    }

    /**
     * 定常保管場所列（storage_location_id）による昇順・降順ソートでNULLが末尾配置されること
     */
    public function test_index_sorts_by_storage_location_id(): void
    {
        $this->actingAs($this->operator);

        $locA = Location::factory()->create([
            'location_type_id' => $this->storageType->id,
            'name' => 'AAA倉庫',
        ]);
        $locZ = Location::factory()->create([
            'location_type_id' => $this->storageType->id,
            'name' => 'ZZZ倉庫',
        ]);

        Equipment::factory()->committee()->create(['name' => '機材_ZZZ保管', 'storage_location_id' => $locZ->id, 'display_order' => 10]);
        Equipment::factory()->committee()->create(['name' => '機材_AAA保管', 'storage_location_id' => $locA->id, 'display_order' => 20]);
        Equipment::factory()->rental()->create(['name' => '機材_レンタル未指定', 'display_order' => 30]);

        $ascRes = $this->get(route('equipments.index', ['sort' => 'storage_location_id', 'direction' => 'asc']));
        $ascRes->assertStatus(200);
        $ascRes->assertSeeInOrder(['機材_AAA保管', '機材_ZZZ保管', '機材_レンタル未指定']);

        $descRes = $this->get(route('equipments.index', ['sort' => 'storage_location_id', 'direction' => 'desc']));
        $descRes->assertStatus(200);
        $descRes->assertSeeInOrder(['機材_ZZZ保管', '機材_AAA保管', '機材_レンタル未指定']);
    }

    /**
     * 委員会管理機材を拠点マスター指定・概数管理フラグ付きで新規登録できること
     */
    public function test_store_creates_committee_equipment_with_approximate_quantity(): void
    {
        $this->actingAs($this->operator);

        $location = Location::factory()->create([
            'location_type_id' => $this->storageType->id,
            'name' => '番所倉庫',
        ]);

        $response = $this->post(route('equipments.store'), [
            'name' => 'カラーコーン（バー付き）',
            'type' => 'committee',
            'quantity' => 60,
            'is_approximate_quantity' => '1',
            'unit' => '本',
            'storage_location_id' => $location->id,
            'description' => '路上規制用コーン',
        ]);

        $equipment = Equipment::where('name', 'カラーコーン（バー付き）')->first();
        $this->assertNotNull($equipment);
        $response->assertRedirect(route('equipments.index'));

        $this->assertTrue($equipment->is_approximate_quantity);
        $this->assertSame('約 60 本', $equipment->presenter()->formattedQuantity());
        $this->assertSame($location->id, $equipment->storage_location_id);
        $this->assertSame('番所倉庫', $equipment->presenter()->storageLocationName());
        $this->assertSame('番所倉庫', $equipment->presenter()->resolvedStorageLocationLabel());

        $this->assertDatabaseHas('equipments', [
            'name' => 'カラーコーン（バー付き）',
            'type' => 'committee',
            'quantity' => 60,
            'is_approximate_quantity' => 1,
            'storage_location_id' => $location->id,
        ]);
    }

    /**
     * イベント会社レンタル機材および私物機材の新規登録ができること
     */
    public function test_store_creates_rental_and_personal_equipment(): void
    {
        $this->actingAs($this->operator);

        $response = $this->post(route('equipments.store'), [
            'name' => 'パイプテント 2K×3K',
            'type' => 'rental',
            'unit' => '張',
        ]);

        $equipment = Equipment::where('name', 'パイプテント 2K×3K')->first();
        $this->assertNotNull($equipment);
        $response->assertRedirect(route('equipments.index'));
        $this->assertNull($equipment->storage_location_id);
        $this->assertNull($equipment->quantity);
        $this->assertFalse($equipment->is_approximate_quantity);
        $this->assertSame('イベント会社手配', $equipment->presenter()->resolvedStorageLocationLabel());
        $this->assertNull($equipment->presenter()->formattedQuantity());

        // 私物（個人持ち込み・拠点未指定）
        $personalRes = $this->post(route('equipments.store'), [
            'name' => 'アルミ脚立（私物）',
            'type' => 'personal',
            'quantity' => 2,
            'unit' => '台',
            'storage_location_id' => '',
        ]);

        $personalEq = Equipment::where('name', 'アルミ脚立（私物）')->first();
        $this->assertNotNull($personalEq);
        $personalRes->assertRedirect(route('equipments.index'));
        $this->assertTrue($personalEq->isPersonal());
        $this->assertNull($personalEq->storage_location_id);
        $this->assertSame('個人保管（持ち込み）', $personalEq->presenter()->resolvedStorageLocationLabel());
    }

    /**
     * 存在しない拠点IDの指定がバリデーションエラーとなること
     */
    public function test_store_and_update_reject_nonexistent_storage_location_id(): void
    {
        $this->actingAs($this->operator);

        $this->post(route('equipments.store'), [
            'name' => '不正拠点機材',
            'type' => 'committee',
            'quantity' => 1,
            'unit' => '個',
            'storage_location_id' => 999999,
        ])->assertSessionHasErrors('storage_location_id');

        $equipment = Equipment::factory()->committee()->create();

        $this->put(route('equipments.update', $equipment), [
            'name' => $equipment->name,
            'type' => 'committee',
            'quantity' => 1,
            'unit' => '個',
            'storage_location_id' => 999999,
        ])->assertSessionHasErrors('storage_location_id');
    }

    /**
     * 資材の更新と削除ができること
     */
    public function test_update_and_destroy_equipment(): void
    {
        $this->actingAs($this->operator);

        $location = Location::factory()->create([
            'location_type_id' => $this->storageType->id,
            'name' => '番所地下倉庫',
        ]);

        $equipment = Equipment::factory()->committee()->create([
            'name' => '旧・機材名',
            'quantity' => 10,
        ]);

        // 更新
        $updateRes = $this->put(route('equipments.update', $equipment), [
            'name' => '新・機材名',
            'type' => 'committee',
            'quantity' => 15,
            'is_approximate_quantity' => '1',
            'unit' => '台',
            'storage_location_id' => $location->id,
        ]);

        $updateRes->assertRedirect(route('equipments.index'));
        $this->assertDatabaseHas('equipments', [
            'id' => $equipment->id,
            'name' => '新・機材名',
            'quantity' => 15,
            'is_approximate_quantity' => 1,
            'storage_location_id' => $location->id,
        ]);

        // 削除
        $destroyRes = $this->delete(route('equipments.destroy', $equipment));
        $destroyRes->assertRedirect(route('equipments.index'));
        $this->assertDatabaseMissing('equipments', ['id' => $equipment->id]);
    }

    /**
     * 紐づく拠点を削除した際、機材の storage_location_id が null に設定されること（nullOnDelete）
     */
    public function test_deleting_location_sets_equipment_storage_location_id_to_null(): void
    {
        $this->actingAs($this->operator);

        $location = Location::factory()->create([
            'location_type_id' => $this->storageType->id,
            'name' => '削除対象倉庫',
        ]);

        $equipment = Equipment::factory()->committee()->create([
            'name' => '一時保管機材',
            'storage_location_id' => $location->id,
        ]);

        $this->assertSame($location->id, $equipment->storage_location_id);

        $location->delete();
        $equipment->refresh();

        $this->assertNull($equipment->storage_location_id);
        $this->assertSame('未指定', $equipment->presenter()->resolvedStorageLocationLabel());
    }

    /**
     * 資材を削除した際、紐づく搬入出明細の equipment_id が NULL になり品目名は保持されること
     */
    public function test_equipment_deletion_nullifies_logistics_item_reference_and_preserves_item_name(): void
    {
        $this->actingAs($this->operator);

        $edition = FestivalEdition::factory()->create();

        $equipment = Equipment::factory()->committee()->create(['name' => '削除検証用資材']);
        $operation = LogisticsOperation::factory()->create([
            'festival_edition_id' => $edition->id,
            'title' => 'テスト搬出便',
        ]);
        $item = $operation->items()->create([
            'equipment_id' => $equipment->id,
            'item_name' => $equipment->name,
            'quantity' => 3,
            'unit' => '個',
        ]);

        $this->assertDatabaseHas('equipments', ['id' => $equipment->id]);
        $this->assertDatabaseHas('logistics_operation_items', [
            'id' => $item->id,
            'equipment_id' => $equipment->id,
        ]);

        $response = $this->delete(route('equipments.destroy', $equipment));
        $response->assertRedirect(route('equipments.index'));

        $this->assertDatabaseMissing('equipments', ['id' => $equipment->id]);
        $this->assertDatabaseHas('logistics_operation_items', [
            'id' => $item->id,
            'equipment_id' => null,
            'item_name' => '削除検証用資材',
        ]);
    }

    /**
     * 持出ルール付きで新規資材を登録し、持出ルールで台帳を絞り込みできること
     */
    public function test_store_and_filter_by_checkout_rule(): void
    {
        $this->actingAs($this->operator);

        $location = Location::factory()->create([
            'location_type_id' => $this->storageType->id,
            'name' => '番所地下倉庫',
        ]);

        $response = $this->post(route('equipments.store'), [
            'name' => '折りたたみ大型台車',
            'checkout_rule' => 'permission_required',
            'type' => 'committee',
            'quantity' => 5,
            'unit' => '台',
            'storage_location_id' => $location->id,
        ]);

        $equipment = Equipment::where('name', '折りたたみ大型台車')->first();
        $this->assertNotNull($equipment);
        $response->assertRedirect(route('equipments.index'));
        $this->assertSame('permission_required', $equipment->checkout_rule);

        Equipment::factory()->create([
            'name' => '自由持出バケツ',
            'checkout_rule' => 'free',
        ]);

        $permResponse = $this->get(route('equipments.index', ['checkout_rule' => 'permission_required']));
        $permResponse->assertStatus(200);
        $permResponse->assertSee('折りたたみ大型台車');
        $permResponse->assertDontSee('自由持出バケツ');

        // 一覧画面に「持ち出しルール」カラムおよびバッジが正しく表示されること
        $indexResponse = $this->get(route('equipments.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('持ち出しルール');
        $indexResponse->assertSee('本陣許可制');
        $indexResponse->assertSee('自由持出可');
    }

    /**
     * 一般スタッフ（権限なし）は資材管理の登録・編集・削除ができないこと
     */
    public function test_unauthorized_user_cannot_manage_equipment(): void
    {
        $regularUser = User::factory()->create([
            'role' => 'staff',
            'is_active' => true,
        ]);
        $this->actingAs($regularUser);

        $response = $this->post(route('equipments.store'), [
            'name' => '不正登録',
            'type' => 'committee',
            'quantity' => 1,
            'unit' => '個',
        ]);

        $response->assertForbidden();
    }

    /**
     * レンタル機材（type=rental）登録・更新時に、保管場所ID・保有数量・概数フラグがnull/falseに正規化されること
     */
    public function test_rental_equipment_clears_default_storage_location(): void
    {
        $this->actingAs($this->operator);

        $location = Location::factory()->create([
            'location_type_id' => $this->storageType->id,
            'name' => '番所地下倉庫',
        ]);

        $response = $this->post(route('equipments.store'), [
            'name' => '足踏み式給水設備',
            'type' => 'rental',
            'checkout_rule' => 'leader_only',
            'quantity' => 5,
            'is_approximate_quantity' => '1',
            'unit' => '台',
            'storage_location_id' => $location->id,
        ]);

        $equipment = Equipment::where('name', '足踏み式給水設備')->first();
        $this->assertNotNull($equipment);
        $response->assertRedirect(route('equipments.index'));
        $this->assertNull($equipment->storage_location_id);
        $this->assertNull($equipment->quantity);
        $this->assertFalse($equipment->is_approximate_quantity);

        // 委員会管理からレンタルへ更新した場合もクリアされること
        $committeeEq = Equipment::factory()->committee()->create([
            'quantity' => 10,
            'is_approximate_quantity' => true,
            'storage_location_id' => $location->id,
        ]);

        $this->put(route('equipments.update', $committeeEq), [
            'name' => $committeeEq->name,
            'type' => 'rental',
            'quantity' => 3,
            'is_approximate_quantity' => '1',
            'unit' => '台',
            'storage_location_id' => $location->id,
        ])->assertRedirect(route('equipments.index'));

        $committeeEq->refresh();
        $this->assertNull($committeeEq->storage_location_id);
        $this->assertNull($committeeEq->quantity);
        $this->assertFalse($committeeEq->is_approximate_quantity);
    }

    /**
     * 初期データ（運行日程・資機材・拠点）が一切ない状態でも資材一覧がエラーなく表示・登録できること
     */
    public function test_empty_initial_data_renders_equipment_views_cleanly(): void
    {
        $this->actingAs($this->operator);
        Timetable::query()->delete();
        Location::query()->delete();

        $this->get(route('equipments.index'))
            ->assertStatus(200)
            ->assertSee('備品がまだ登録されていません')
            ->assertSee('拠点がまだ登録されていません')
            ->assertSee('<select id="equipment_type" name="type"', false)
            ->assertSee('<select id="storage_location_id" name="storage_location_id"', false);

        $this->post(route('equipments.store'), [
            'name' => '初回登録資材',
            'type' => 'committee',
            'quantity' => 1,
            'unit' => '個',
        ])->assertRedirect(route('equipments.index'));

        $this->get(route('equipments.index'))
            ->assertStatus(200)
            ->assertSee('初回登録資材')
            ->assertSee('未指定');
    }

    /**
     * 廃止された旧タイムテーブル配下ルートおよび別ページ遷移ルートが存在しないこと
     */
    public function test_obsolete_equipment_routes_do_not_exist(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::first();
        $equipment = Equipment::factory()->committee()->create();

        // 旧タイムテーブルスコープ配下ルートは完全削除済み
        $this->get("/timetables/{$timetable->id}/equipments")->assertNotFound();
        $this->get("/timetables/{$timetable->id}/equipments/create")->assertNotFound();

        // モーダル完結化により別ページルート（create/show/edit）は廃止（POST/PUT/DELETEルートが存在するため GET は405、/edit は404）
        $this->get('/equipments/create')->assertStatus(405);
        $this->get("/equipments/{$equipment->id}")->assertStatus(405);
        $this->get("/equipments/{$equipment->id}/edit")->assertNotFound();
    }

    /**
     * ドラッグ＆ドロップAPIで備品の表示順（display_order）が一括更新できること
     */
    public function test_reorder_updates_equipment_display_orders(): void
    {
        $this->actingAs($this->operator);

        $eq1 = Equipment::factory()->create(['name' => '備品A', 'display_order' => 10]);
        $eq2 = Equipment::factory()->create(['name' => '備品B', 'display_order' => 20]);
        $eq3 = Equipment::factory()->create(['name' => '備品C', 'display_order' => 30]);

        $response = $this->postJson(route('equipments.reorder'), [
            'equipment_ids' => [$eq3->id, $eq1->id, $eq2->id],
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => '備品の表示順を更新しました。',
        ]);

        $this->assertSame(10, $eq3->fresh()->display_order);
        $this->assertSame(20, $eq1->fresh()->display_order);
        $this->assertSame(30, $eq2->fresh()->display_order);
    }

    /**
     * 一般スタッフは備品の表示順を変更できないこと
     */
    public function test_general_staff_cannot_reorder_equipments(): void
    {
        $regularUser = User::factory()->create([
            'role' => 'staff',
            'is_active' => true,
        ]);
        $this->actingAs($regularUser);

        $eq1 = Equipment::factory()->create(['name' => '備品A', 'display_order' => 10]);
        $eq2 = Equipment::factory()->create(['name' => '備品B', 'display_order' => 20]);

        $response = $this->postJson(route('equipments.reorder'), [
            'equipment_ids' => [$eq2->id, $eq1->id],
        ]);

        $response->assertForbidden();
    }

    /**
     * 規格・寸法（specification）のCRUD・検索・バリデーション、レンタル数量不要・自前数量必須、および数量ソート（NULL末尾）が機能すること
     */
    public function test_specification_crud_search_rental_null_quantity_and_sort(): void
    {
        $this->actingAs($this->operator);

        // レンタル資機材は数量未指定で登録できること（規格トリムも検証）
        $this->post(route('equipments.store'), [
            'name' => 'パイプテント【天幕カラー】',
            'specification' => ' 1.5k×2k ',
            'type' => 'rental',
            'checkout_rule' => 'leader_only',
            'unit' => '張',
        ])->assertRedirect(route('equipments.index'));

        $tent = Equipment::where('name', 'パイプテント【天幕カラー】')->firstOrFail();
        $this->assertSame('1.5k×2k', $tent->specification);
        $this->assertNull($tent->quantity);
        $this->assertNull($tent->presenter()->formattedQuantity());

        // 自前保有資機材は規格空文字→null正規化＋数量必須
        $this->post(route('equipments.store'), [
            'name' => '少量保有備品',
            'specification' => '   ',
            'type' => 'committee',
            'quantity' => 3,
            'unit' => '個',
        ])->assertRedirect(route('equipments.index'));

        $smallStock = Equipment::where('name', '少量保有備品')->firstOrFail();
        $this->assertNull($smallStock->specification);
        $this->assertSame(3, $smallStock->quantity);

        Equipment::factory()->committee()->create([
            'name' => '大量保有備品',
            'specification' => '3kVA',
            'quantity' => 50,
            'unit' => '台',
        ]);

        // 規格・寸法によるキーワード検索
        $specSearchRes = $this->get(route('equipments.index', ['keyword' => '3kVA']));
        $specSearchRes->assertStatus(200);
        $specSearchRes->assertSee('大量保有備品');
        $specSearchRes->assertDontSee('パイプテント【天幕カラー】');

        // 数量昇順・降順ソート（数量NULLのレンタルは常に末尾配置）
        $ascRes = $this->get(route('equipments.index', ['sort' => 'quantity', 'direction' => 'asc']));
        $ascRes->assertStatus(200);
        $ascRes->assertSeeInOrder(['少量保有備品', '大量保有備品', 'パイプテント【天幕カラー】']);

        $descRes = $this->get(route('equipments.index', ['sort' => 'quantity', 'direction' => 'desc']));
        $descRes->assertStatus(200);
        $descRes->assertSeeInOrder(['大量保有備品', '少量保有備品', 'パイプテント【天幕カラー】']);

        // 更新
        $this->put(route('equipments.update', $tent), [
            'name' => 'パイプテント【天幕カラー】',
            'specification' => '2k×3k',
            'type' => 'rental',
            'checkout_rule' => 'leader_only',
            'unit' => '張',
        ])->assertRedirect(route('equipments.index'));

        $tent->refresh();
        $this->assertSame('2k×3k', $tent->specification);
        $this->assertNull($tent->quantity);

        // バリデーションエラー（自前/私物で数量未入力、および100文字超の規格）
        $this->post(route('equipments.store'), [
            'name' => '数量未入力自前資材',
            'specification' => str_repeat('あ', 101),
            'type' => 'committee',
            'quantity' => '',
            'unit' => '個',
        ])->assertSessionHasErrors(['specification', 'quantity']);

        $this->post(route('equipments.store'), [
            'name' => '数量未入力私物資材',
            'type' => 'personal',
            'quantity' => '',
            'unit' => '個',
        ])->assertSessionHasErrors(['quantity']);
    }

    /**
     * レンタル資機材の現行参考単価の登録・随時改定・改定履歴記録、および非レンタル区分での単価除外が機能すること
     */
    public function test_rental_unit_price_can_be_created_revised_with_history_and_ignored_for_non_rental(): void
    {
        $this->actingAs($this->operator);

        // 1. レンタル資機材を初回単価付きで登録
        $this->post(route('equipments.store'), [
            'name' => 'パイプテント【単価テスト】',
            'specification' => '1.5k×2k',
            'type' => 'rental',
            'checkout_rule' => 'leader_only',
            'unit' => '張',
            'rental_unit_price' => 8000,
            'rental_price_revised_at' => '2026-06-01',
            'rental_price_revision_note' => '初期契約単価',
        ])->assertRedirect(route('equipments.index'));

        $tent = Equipment::where('name', 'パイプテント【単価テスト】')->firstOrFail();
        $this->assertSame(8000, $tent->presenter()->latestRentalUnitPrice());
        $this->assertSame('¥8,000 / 張', $tent->presenter()->formattedRentalUnitPrice());
        $this->assertDatabaseCount('equipment_rental_prices', 1);

        // 2. 社会情勢変動により単価改定
        $this->put(route('equipments.update', $tent), [
            'name' => 'パイプテント【単価テスト】',
            'specification' => '1.5k×2k',
            'type' => 'rental',
            'checkout_rule' => 'leader_only',
            'unit' => '張',
            'rental_unit_price' => 9500,
            'rental_price_revised_at' => '2026-09-15',
            'rental_price_revision_note' => '人件費・燃料費高騰による改定',
        ])->assertRedirect(route('equipments.index'));

        $tent->refresh();
        $this->assertSame(9500, $tent->presenter()->latestRentalUnitPrice());
        $this->assertSame('2026-09-15', $tent->presenter()->latestRentalPriceRevisedAt());
        $this->assertDatabaseCount('equipment_rental_prices', 2);

        $histories = $tent->presenter()->rentalPriceHistoryPayloads();
        $this->assertCount(2, $histories);
        $this->assertSame(9500, $histories[0]['unit_price']);
        $this->assertSame(1500, $histories[0]['diff']);
        $this->assertSame('人件費・燃料費高騰による改定', $histories[0]['note']);
        $this->assertSame(8000, $histories[1]['unit_price']);

        // 3. 単価やメモを変更せず名称のみ更新した場合は重複履歴が作られないこと
        $this->put(route('equipments.update', $tent), [
            'name' => 'パイプテント【改名テスト】',
            'specification' => '1.5k×2k',
            'type' => 'rental',
            'checkout_rule' => 'leader_only',
            'unit' => '張',
            'rental_unit_price' => 9500,
            'rental_price_revised_at' => '2026-09-15',
            'rental_price_revision_note' => '人件費・燃料費高騰による改定',
        ])->assertRedirect(route('equipments.index'));
        $this->assertDatabaseCount('equipment_rental_prices', 2);

        // 4. 自前保有資機材では単価が渡されても記録されないこと
        $this->post(route('equipments.store'), [
            'name' => '自前保有テスト備品',
            'type' => 'committee',
            'quantity' => 5,
            'unit' => '個',
            'rental_unit_price' => 5000,
        ])->assertRedirect(route('equipments.index'));

        $committee = Equipment::where('name', '自前保有テスト備品')->firstOrFail();
        $this->assertSame(0, $committee->rentalPrices()->count());

        // 5. 一覧画面に現行参考単価と改定日が表示されること
        $indexRes = $this->get(route('equipments.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('¥9,500 / 張');
        $indexRes->assertSee('2026-09-15');
    }
}
