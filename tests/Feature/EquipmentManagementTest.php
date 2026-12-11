<?php

namespace Tests\Feature;

use App\Enums\BoothType;
use App\Enums\LayoutItemStatus;
use App\Enums\LayoutItemType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\FestivalEditionEquipment;
use App\Models\GozaRentalItem;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutItemEquipment;
use App\Models\LayoutMap;
use App\Models\Location;
use App\Models\LocationType;
use App\Models\LogisticsOperation;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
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
        $owner = Staff::factory()->create(['name' => '佐藤 外亮']);

        Equipment::factory()->committee($location)->create([
            'name' => '立て看板',
        ]);
        Equipment::factory()->rental()->create([
            'name' => '貸出用発電機セット',
            'specification' => '3kVA',
        ]);
        Equipment::factory()->personal($owner)->create(['name' => '私物折りたたみ台車']);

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
        $response->assertSee('佐藤 外亮');

        // 画面専用JS・モーダルDOM・拠点/所有者セレクトが存在し、廃止機能・旧列見出しが存在しないこと
        $html = (string) $response->getContent();
        $this->assertMatchesRegularExpression('/equipments(?:-[a-zA-Z0-9_-]+)?\.js/', $html);
        $response->assertSeeInOrder([
            '品名',
            '規格・寸法',
            '区分',
            '保管場所 / 調達',
            '所有者',
            '操作',
        ]);
        $response->assertSee('sort=specification', false);
        $response->assertDontSee('品名 / 規格・寸法');
        $response->assertDontSee('単位 / 単価(税抜)');
        $response->assertDontSee('sort=unit', false);
        $response->assertSee('id="modal-equipment-detail"', false);
        $response->assertSee('id="detail-equipment-specification"', false);
        $response->assertSee('id="detail-equipment-owner"', false);
        $response->assertSee('id="detail-equipment-rental-price"', false);
        $response->assertSee('id="detail-equipment-price-histories"', false);
        $response->assertSee('id="modal-equipment-form"', false);
        $response->assertSee('id="equipment_specification"', false);
        $response->assertSee('id="equipment_rental_unit_price"', false);
        $response->assertSee('id="btn-open-create-equipment"', false);
        $response->assertSee(route('equipments.requirements.index'), false);
        $response->assertSee('<select id="storage_location_id" name="storage_location_id"', false);
        $response->assertSee('<select id="owner_staff_id" name="owner_staff_id"', false);
        $response->assertDontSee('draggable="true"', false);
        $response->assertDontSee('checkout_rule', false);
        $response->assertDontSee('持ち出しルール');

        // 委員会備品のみフィルタ
        $committeeResponse = $this->get(route('equipments.index', ['type' => 'committee']));
        $committeeResponse->assertSee('立て看板');
        $committeeResponse->assertDontSee('貸出用発電機セット');
        $committeeResponse->assertDontSee('私物折りたたみ台車');

        // レンタルのみフィルタ
        $rentalResponse = $this->get(route('equipments.index', ['type' => 'rental']));
        $rentalResponse->assertSee('貸出用発電機セット');
        $rentalResponse->assertDontSee('立て看板');
        $rentalResponse->assertDontSee('私物折りたたみ台車');

        // 個人持込のみフィルタ
        $personalResponse = $this->get(route('equipments.index', ['type' => 'personal']));
        $personalResponse->assertSee('私物折りたたみ台車');
        $personalResponse->assertDontSee('立て看板');
        $personalResponse->assertDontSee('貸出用発電機セット');
    }

    /**
     * デフォルト並び順が type → name → id の昇順であること
     */
    public function test_index_defaults_to_type_name_id_ascending_order(): void
    {
        $this->actingAs($this->operator);

        $location = Location::factory()->create(['location_type_id' => $this->storageType->id]);
        $owner = Staff::factory()->create(['name' => '鈴木 一郎']);

        Equipment::factory()->rental()->create(['name' => 'R_レンタルB']);
        Equipment::factory()->personal($owner)->create(['name' => 'P_私物A']);
        Equipment::factory()->committee($location)->create(['name' => 'C_委員会B']);
        Equipment::factory()->committee($location)->create(['name' => 'C_委員会A']);
        Equipment::factory()->rental()->create(['name' => 'R_レンタルA']);

        $res = $this->get(route('equipments.index'));
        $res->assertStatus(200);
        $res->assertSeeInOrder([
            'C_委員会A',
            'C_委員会B',
            'P_私物A',
            'R_レンタルA',
            'R_レンタルB',
        ]);
    }

    /**
     * キーワード検索で品名・保管場所（拠点マスター名）・所有者（スタッフ名）で絞り込めること
     */
    public function test_index_keyword_search_includes_storage_location_and_owner_staff_name(): void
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
        $owner = Staff::factory()->create(['name' => '高橋 太郎']);

        Equipment::factory()->committee($bansho)->create(['name' => '特製カラーコーン']);
        Equipment::factory()->committee($community)->create(['name' => '誘導看板セット']);
        Equipment::factory()->personal($owner)->create(['name' => '個人持込工具箱']);
        Equipment::factory()->rental()->create(['name' => '大型パイプテント']);

        // 品名検索
        $searchRes = $this->get(route('equipments.index', ['keyword' => '特製']));
        $searchRes->assertSee('特製カラーコーン');
        $searchRes->assertDontSee('大型パイプテント');

        // 拠点マスター名での検索
        $locationSearchRes = $this->get(route('equipments.index', ['keyword' => 'コミュニティ']));
        $locationSearchRes->assertSee('誘導看板セット');
        $locationSearchRes->assertDontSee('特製カラーコーン');
        $locationSearchRes->assertDontSee('大型パイプテント');

        // 所有者スタッフ名での検索
        $ownerSearchRes = $this->get(route('equipments.index', ['keyword' => '高橋']));
        $ownerSearchRes->assertSee('個人持込工具箱');
        $ownerSearchRes->assertDontSee('特製カラーコーン');
    }

    /**
     * 保管場所列（storage_location_id）による昇順・降順ソートでNULLが末尾配置されること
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

        Equipment::factory()->committee($locZ)->create(['name' => '機材_ZZZ保管']);
        Equipment::factory()->committee($locA)->create(['name' => '機材_AAA保管']);
        Equipment::factory()->rental()->create(['name' => '機材_レンタル未指定']);

        $ascRes = $this->get(route('equipments.index', ['sort' => 'storage_location_id', 'direction' => 'asc']));
        $ascRes->assertStatus(200);
        $ascRes->assertSeeInOrder(['機材_AAA保管', '機材_ZZZ保管', '機材_レンタル未指定']);

        $descRes = $this->get(route('equipments.index', ['sort' => 'storage_location_id', 'direction' => 'desc']));
        $descRes->assertStatus(200);
        $descRes->assertSeeInOrder(['機材_ZZZ保管', '機材_AAA保管', '機材_レンタル未指定']);
    }

    /**
     * 実行委員会備品を保管場所指定付きで新規登録でき、未指定時はバリデーションエラーになること
     */
    public function test_store_creates_committee_equipment_and_requires_storage_location(): void
    {
        $this->actingAs($this->operator);

        $location = Location::factory()->create([
            'location_type_id' => $this->storageType->id,
            'name' => '番所倉庫',
        ]);
        $staff = Staff::factory()->create(['name' => '不要スタッフ']);

        // 保管場所未指定はエラー
        $this->post(route('equipments.store'), [
            'name' => '保管場所なし備品',
            'type' => 'committee',
            'unit' => '個',
            'storage_location_id' => '',
        ])->assertSessionHasErrors('storage_location_id');

        // 正常登録（owner_staff_id が渡されても null 正規化される）
        $response = $this->post(route('equipments.store'), [
            'name' => 'カラーコーン（バー付き）',
            'type' => 'committee',
            'unit' => '本',
            'storage_location_id' => $location->id,
            'owner_staff_id' => $staff->id,
            'description' => '路上規制用コーン',
        ]);

        $equipment = Equipment::where('name', 'カラーコーン（バー付き）')->first();
        $this->assertNotNull($equipment);
        $response->assertRedirect(route('equipments.index'));

        $this->assertSame('本', $equipment->unit);
        $this->assertSame($location->id, $equipment->storage_location_id);
        $this->assertNull($equipment->owner_staff_id);
        $this->assertSame('番所倉庫', $equipment->presenter()->storageLocationName());
        $this->assertSame('番所倉庫', $equipment->presenter()->resolvedStorageLocationLabel());

        $this->assertDatabaseHas('equipments', [
            'name' => 'カラーコーン（バー付き）',
            'type' => 'committee',
            'unit' => '本',
            'storage_location_id' => $location->id,
            'owner_staff_id' => null,
        ]);
    }

    /**
     * レンタル機材および個人持込機材（所有者必須・保管場所任意）の新規登録・検証ができること
     */
    public function test_store_creates_rental_and_personal_equipment(): void
    {
        $this->actingAs($this->operator);

        $owner = Staff::factory()->create(['name' => '佐藤 外亮']);

        $response = $this->post(route('equipments.store'), [
            'name' => 'パイプテント 2K×3K',
            'type' => 'rental',
            'unit' => '張',
        ]);

        $equipment = Equipment::where('name', 'パイプテント 2K×3K')->first();
        $this->assertNotNull($equipment);
        $response->assertRedirect(route('equipments.index'));
        $this->assertNull($equipment->storage_location_id);
        $this->assertNull($equipment->owner_staff_id);
        $this->assertSame('張', $equipment->unit);
        $this->assertSame('イベント会社手配', $equipment->presenter()->resolvedStorageLocationLabel());

        // 個人持込で所有者未指定はエラー
        $this->post(route('equipments.store'), [
            'name' => '所有者なし私物',
            'type' => 'personal',
            'unit' => '台',
            'owner_staff_id' => '',
        ])->assertSessionHasErrors('owner_staff_id');

        // 個人持込（所有者指定・保管場所未指定）
        $personalRes = $this->post(route('equipments.store'), [
            'name' => 'アルミ脚立（私物）',
            'type' => 'personal',
            'unit' => '台',
            'owner_staff_id' => $owner->id,
            'storage_location_id' => '',
        ]);

        $personalEq = Equipment::with('ownerStaff')->where('name', 'アルミ脚立（私物）')->first();
        $this->assertNotNull($personalEq);
        $personalRes->assertRedirect(route('equipments.index'));
        $this->assertTrue($personalEq->isPersonal());
        $this->assertNull($personalEq->storage_location_id);
        $this->assertSame($owner->id, $personalEq->owner_staff_id);
        $this->assertSame('佐藤 外亮', $personalEq->presenter()->ownerStaffName());
        $this->assertSame('個人保管（持ち込み）', $personalEq->presenter()->resolvedStorageLocationLabel());
        $payload = $personalEq->presenter()->toModalPayload();
        $this->assertSame($owner->id, $payload['owner_staff_id']);
        $this->assertSame('佐藤 外亮', $payload['owner_staff_name']);
    }

    /**
     * 存在しない拠点ID・スタッフIDの指定および更新時の必須制約が機能すること
     */
    public function test_store_and_update_validate_location_and_owner_staff(): void
    {
        $this->actingAs($this->operator);

        $location = Location::factory()->create(['location_type_id' => $this->storageType->id]);

        $this->post(route('equipments.store'), [
            'name' => '不正拠点機材',
            'type' => 'committee',
            'unit' => '個',
            'storage_location_id' => 999999,
        ])->assertSessionHasErrors('storage_location_id');

        $this->post(route('equipments.store'), [
            'name' => '不正所有者機材',
            'type' => 'personal',
            'unit' => '個',
            'owner_staff_id' => 999999,
        ])->assertSessionHasErrors('owner_staff_id');

        $equipment = Equipment::factory()->committee($location)->create();

        $this->put(route('equipments.update', $equipment), [
            'name' => $equipment->name,
            'type' => 'committee',
            'unit' => '個',
            'storage_location_id' => '',
        ])->assertSessionHasErrors('storage_location_id');

        $this->put(route('equipments.update', $equipment), [
            'name' => $equipment->name,
            'type' => 'committee',
            'unit' => '個',
            'storage_location_id' => 999999,
        ])->assertSessionHasErrors('storage_location_id');

        $this->put(route('equipments.update', $equipment), [
            'name' => $equipment->name,
            'type' => 'personal',
            'unit' => '個',
            'owner_staff_id' => '',
        ])->assertSessionHasErrors('owner_staff_id');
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
        ]);

        // 更新
        $updateRes = $this->put(route('equipments.update', $equipment), [
            'name' => '新・機材名',
            'type' => 'committee',
            'unit' => '台',
            'storage_location_id' => $location->id,
        ]);

        $updateRes->assertRedirect(route('equipments.index'));
        $this->assertDatabaseHas('equipments', [
            'id' => $equipment->id,
            'name' => '新・機材名',
            'unit' => '台',
            'storage_location_id' => $location->id,
        ]);

        // 削除
        $destroyRes = $this->delete(route('equipments.destroy', $equipment));
        $destroyRes->assertRedirect(route('equipments.index'));
        $this->assertDatabaseMissing('equipments', ['id' => $equipment->id]);
    }

    /**
     * 機材が参照している保管場所拠点および所有者スタッフは削除保護されること
     */
    public function test_deleting_referenced_location_or_owner_staff_is_blocked(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin);

        $location = Location::factory()->create([
            'location_type_id' => $this->storageType->id,
            'name' => '保護対象倉庫',
        ]);
        $owner = Staff::factory()->create(['name' => '保護対象スタッフ']);

        Equipment::factory()->committee($location)->create(['name' => '倉庫紐付き備品']);
        Equipment::factory()->personal($owner)->create(['name' => '所有者紐付き私物']);

        $this->delete(route('locations.destroy', $location))
            ->assertSessionHasErrors('location');
        $this->assertDatabaseHas('locations', ['id' => $location->id]);

        $this->delete(route('staff.destroy', $owner))
            ->assertSessionHasErrors('staff');
        $this->assertDatabaseHas('staff', ['id' => $owner->id]);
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
            'type' => 'rental',
            'unit' => '個',
        ]);

        $response->assertForbidden();
    }

    /**
     * レンタル機材（type=rental）登録・更新時に、保管場所ID・所有者IDがnullに正規化されること
     */
    public function test_rental_equipment_clears_storage_location_and_owner_staff(): void
    {
        $this->actingAs($this->operator);

        $location = Location::factory()->create([
            'location_type_id' => $this->storageType->id,
            'name' => '番所地下倉庫',
        ]);
        $owner = Staff::factory()->create(['name' => '一時所有者']);

        $response = $this->post(route('equipments.store'), [
            'name' => '足踏み式給水設備',
            'type' => 'rental',
            'unit' => '台',
            'storage_location_id' => $location->id,
            'owner_staff_id' => $owner->id,
        ]);

        $equipment = Equipment::where('name', '足踏み式給水設備')->first();
        $this->assertNotNull($equipment);
        $response->assertRedirect(route('equipments.index'));
        $this->assertNull($equipment->storage_location_id);
        $this->assertNull($equipment->owner_staff_id);

        // 委員会管理からレンタルへ更新した場合も保管場所がクリアされること
        $committeeEq = Equipment::factory()->committee($location)->create();

        $this->put(route('equipments.update', $committeeEq), [
            'name' => $committeeEq->name,
            'type' => 'rental',
            'unit' => '台',
            'storage_location_id' => $location->id,
            'owner_staff_id' => $owner->id,
        ])->assertRedirect(route('equipments.index'));

        $committeeEq->refresh();
        $this->assertNull($committeeEq->storage_location_id);
        $this->assertNull($committeeEq->owner_staff_id);
    }

    /**
     * 初期データ（運行日程・資機材・拠点）が一切ない状態でも資材一覧が表示でき、レンタル機材登録や拠点未登録時の委員会備品ガードが機能すること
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

        // 拠点なしでは委員会備品は登録不可
        $this->post(route('equipments.store'), [
            'name' => '拠点なし委員会備品',
            'type' => 'committee',
            'unit' => '個',
        ])->assertSessionHasErrors('storage_location_id');

        // レンタル機材は拠点なしでも登録可能
        $this->post(route('equipments.store'), [
            'name' => '初回登録レンタル機材',
            'type' => 'rental',
            'unit' => '台',
        ])->assertRedirect(route('equipments.index'));

        $this->get(route('equipments.index'))
            ->assertStatus(200)
            ->assertSee('初回登録レンタル機材')
            ->assertSee('イベント会社手配');
    }

    /**
     * 廃止された旧タイムテーブル配下ルート・別ページ遷移ルート・並び替えルートが存在しないこと
     */
    public function test_obsolete_equipment_routes_do_not_exist(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::first();
        $equipment = Equipment::factory()->committee()->create();

        // 旧タイムテーブルスコープ配下ルートは完全削除済み
        $this->get("/timetables/{$timetable->id}/equipments")->assertNotFound();
        $this->get("/timetables/{$timetable->id}/equipments/create")->assertNotFound();

        // display_order 並び替えAPIは完全削除済み（/equipments/{equipment} に一致するため 405、名前付きルートも不在）
        $this->assertFalse(Route::has('equipments.reorder'));
        $this->postJson('/equipments/reorder', ['equipment_ids' => [$equipment->id]])->assertStatus(405);

        // モーダル完結化により別ページルート（create/show/edit）は廃止
        $this->get('/equipments/create')->assertStatus(405);
        $this->get("/equipments/{$equipment->id}")->assertStatus(405);
        $this->get("/equipments/{$equipment->id}/edit")->assertNotFound();
    }

    /**
     * 規格・寸法（specification）のCRUD・検索・バリデーション、および規格・寸法ソート（未設定末尾配置）と旧unitソートのフォールバックが機能すること
     */
    public function test_specification_crud_search_and_sort(): void
    {
        $this->actingAs($this->operator);

        $location = Location::factory()->create(['location_type_id' => $this->storageType->id]);

        // レンタル資機材登録（規格トリムも検証）
        $this->post(route('equipments.store'), [
            'name' => 'パイプテント【天幕カラー】',
            'specification' => ' 1.5k×2k ',
            'type' => 'rental',
            'unit' => '張',
        ])->assertRedirect(route('equipments.index'));

        $tent = Equipment::where('name', 'パイプテント【天幕カラー】')->firstOrFail();
        $this->assertSame('1.5k×2k', $tent->specification);

        // 自前保有資機材は規格空文字→null正規化
        $this->post(route('equipments.store'), [
            'name' => '備品AAA',
            'specification' => '   ',
            'type' => 'committee',
            'unit' => 'A個',
            'storage_location_id' => $location->id,
        ])->assertRedirect(route('equipments.index'));

        $smallStock = Equipment::where('name', '備品AAA')->firstOrFail();
        $this->assertNull($smallStock->specification);

        Equipment::factory()->committee($location)->create([
            'name' => '備品ZZZ',
            'specification' => '3kVA',
            'unit' => 'Z台',
        ]);

        // 規格・寸法によるキーワード検索
        $specSearchRes = $this->get(route('equipments.index', ['keyword' => '3kVA']));
        $specSearchRes->assertStatus(200);
        $specSearchRes->assertSee('備品ZZZ');
        $specSearchRes->assertDontSee('パイプテント【天幕カラー】');

        // 規格・寸法の昇順・降順ソート（NULLは常に末尾）
        $ascRes = $this->get(route('equipments.index', ['sort' => 'specification', 'direction' => 'asc']));
        $ascRes->assertStatus(200);
        $ascRes->assertSeeInOrder(['パイプテント【天幕カラー】', '備品ZZZ', '備品AAA']);

        $descRes = $this->get(route('equipments.index', ['sort' => 'specification', 'direction' => 'desc']));
        $descRes->assertStatus(200);
        $descRes->assertSeeInOrder(['備品ZZZ', 'パイプテント【天幕カラー】', '備品AAA']);

        // 廃止された unit ソートはデフォルト列（type）へフォールバックすること
        $fallbackAscRes = $this->get(route('equipments.index', ['sort' => 'unit']));
        $fallbackAscRes->assertStatus(200);
        $fallbackAscRes->assertSeeInOrder(['備品AAA', '備品ZZZ', 'パイプテント【天幕カラー】']);

        $fallbackDescRes = $this->get(route('equipments.index', ['sort' => 'unit', 'direction' => 'desc']));
        $fallbackDescRes->assertStatus(200);
        $fallbackDescRes->assertSeeInOrder(['パイプテント【天幕カラー】', '備品AAA', '備品ZZZ']);

        // 更新
        $this->put(route('equipments.update', $tent), [
            'name' => 'パイプテント【天幕カラー】',
            'specification' => '2k×3k',
            'type' => 'rental',
            'unit' => '張',
        ])->assertRedirect(route('equipments.index'));

        $tent->refresh();
        $this->assertSame('2k×3k', $tent->specification);

        // バリデーションエラー（単位未入力・100文字超の規格）
        $this->post(route('equipments.store'), [
            'name' => '規格超過資材',
            'specification' => str_repeat('あ', 101),
            'type' => 'committee',
            'unit' => '',
            'storage_location_id' => $location->id,
        ])->assertSessionHasErrors(['specification', 'unit']);
    }

    /**
     * レンタル資機材の現行参考単価の登録・随時改定・改定履歴記録、および非レンタル区分での単価除外が機能すること
     */
    public function test_rental_unit_price_can_be_created_revised_with_history_and_ignored_for_non_rental(): void
    {
        $this->actingAs($this->operator);

        $location = Location::factory()->create(['location_type_id' => $this->storageType->id]);

        // 1. レンタル資機材を初回単価付きで登録
        $this->post(route('equipments.store'), [
            'name' => 'パイプテント【単価テスト】',
            'specification' => '1.5k×2k',
            'type' => 'rental',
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
            'unit' => '個',
            'storage_location_id' => $location->id,
            'rental_unit_price' => 5000,
        ])->assertRedirect(route('equipments.index'));

        $committee = Equipment::where('name', '自前保有テスト備品')->firstOrFail();
        $this->assertSame(0, $committee->rentalPrices()->count());

        // 5. 一覧テーブルには単価列が存在せず、詳細モーダル用ペイロードに現行参考単価と改定日が含まれること
        $indexRes = $this->get(route('equipments.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertDontSee('単位 / 単価(税抜)');
        $indexRes->assertDontSee('¥9,500 / 張');
        $indexRes->assertSee('¥9,500 \/ 張');
        $indexRes->assertSee('2026-09-15');
    }

    /**
     * システム固定コード・現場配置使用中・ござ市貸出紐付き・年次管理参照中の資機材は削除が拒否されること
     */
    public function test_delete_equipment_blocks_system_codes_layout_items_goza_rental_items_and_edition_records(): void
    {
        $this->actingAs($this->operator);

        // 1. システム自動算定固定コード
        $systemEq = Equipment::factory()->committee()->create([
            'code' => Equipment::CODE_SAFETY_CONE,
            'name' => 'システム固定コーン',
        ]);
        $this->delete(route('equipments.destroy', $systemEq))
            ->assertSessionHasErrors('equipment');
        $this->assertDatabaseHas('equipments', ['id' => $systemEq->id]);

        // 2. 現場配置ブースで使用中（layout_item_equipments）
        $layoutEq = Equipment::factory()->rental()->create(['name' => '現場配置使用中資材']);
        $timetable = Timetable::factory()->create();
        $map = LayoutMap::create(['timetable_id' => $timetable->id, 'name' => '検証配置図']);
        $area = LayoutArea::create(['name' => '検証エリア', 'display_order' => 1, 'is_active' => true]);
        $item = LayoutItem::create([
            'layout_map_id' => $map->id,
            'layout_area_id' => $area->id,
            'item_type' => LayoutItemType::Facility,
            'code' => 'HQ-01',
            'name' => '本部',
            'status' => LayoutItemStatus::Confirmed,
            'booth_type' => BoothType::Tent->value,
        ]);
        LayoutItemEquipment::create([
            'layout_item_id' => $item->id,
            'equipment_id' => $layoutEq->id,
            'quantity' => 2,
        ]);

        $this->delete(route('equipments.destroy', $layoutEq))
            ->assertSessionHasErrors('equipment');
        $this->assertDatabaseHas('equipments', ['id' => $layoutEq->id]);

        // 3. ござ市貸出備品マスタ（goza_rental_items）で参照中
        $gozaEq = Equipment::factory()->committee()->create([
            'name' => 'ござ市紐付き資材',
        ]);
        GozaRentalItem::factory()->create(['equipment_id' => $gozaEq->id]);

        $this->delete(route('equipments.destroy', $gozaEq))
            ->assertSessionHasErrors('equipment');
        $this->assertDatabaseHas('equipments', ['id' => $gozaEq->id]);

        // 4. 開催年次別の数量・在庫データ（festival_edition_equipments）で参照中
        $editionEq = Equipment::factory()->committee()->create([
            'name' => '年次在庫紐付き資材',
        ]);
        FestivalEditionEquipment::factory()->create([
            'equipment_id' => $editionEq->id,
            'stock_quantity' => 10,
        ]);

        $this->delete(route('equipments.destroy', $editionEq))
            ->assertSessionHasErrors('equipment');
        $this->assertDatabaseHas('equipments', ['id' => $editionEq->id]);
    }

    /**
     * トグル絞り込みUI・検索ボタン/表示件数セレクト削除・50件固定ページネーション・カテゴリ/持出ルール除外を検証
     */
    public function test_toggle_filter_fixed_50_per_page_excludes_deprecated_columns(): void
    {
        $this->actingAs($this->operator);

        $location = Location::factory()->create(['location_type_id' => $this->storageType->id]);

        Equipment::factory()->committee($location)->create([
            'name' => 'AAA_先頭テスト備品',
        ]);

        for ($i = 1; $i <= 50; $i++) {
            Equipment::factory()->rental()->create([
                'name' => sprintf('レンタルテスト%02d', $i),
            ]);
        }

        $page1 = $this->get(route('equipments.index', ['per_page' => 20]));
        $page1->assertStatus(200);
        $page1->assertSee('data-filter-type=""', false);
        $page1->assertSee('data-filter-type="committee"', false);
        $page1->assertSee('data-filter-type="rental"', false);
        $page1->assertSee('data-filter-type="personal"', false);
        $page1->assertDontSee('name="per_page"', false);
        $this->assertDoesNotMatchRegularExpression('/<button[^>]*type="submit"[^>]*>\s*検索\s*<\/button>/u', (string) $page1->getContent());
        $page1->assertDontSee('id="equipment_category"', false);
        $page1->assertDontSee('id="equipment_checkout_rule"', false);

        // 51件中1ページ目は50件表示され、2ページ目に残り1件が出ること（type昇順で委員会が先、レンタル50が空く）
        $page1->assertSee('全 <span class="font-bold text-slate-700">51</span> 件中', false);
        $page1->assertSee('1〜50 件');
        $page1->assertSee('AAA_先頭テスト備品');
        $page1->assertDontSee('レンタルテスト50');

        $page2 = $this->get(route('equipments.index', ['page' => 2]));
        $page2->assertStatus(200);
        $page2->assertSee('51〜51 件');
        $page2->assertSee('レンタルテスト50');
    }
}
