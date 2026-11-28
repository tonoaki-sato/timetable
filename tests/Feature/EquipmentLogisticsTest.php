<?php

namespace Tests\Feature;

use App\Actions\Logistics\DownloadEquipmentLogisticsPdfAction;
use App\Models\Equipment;
use App\Models\EquipmentLogisticsPattern;
use App\Models\Location;
use App\Models\Timetable;
use App\Models\User;
use App\Services\PdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class EquipmentLogisticsTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private Timetable $timetable1;

    private Timetable $timetable2;

    private Location $locationTaxOffice;

    private Location $locationKitagawa;

    private EquipmentLogisticsPattern $pattern;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        $this->timetable1 = Timetable::factory()->create(['target_date' => '2026-10-11', 'name' => '1日目', 'status' => 'active']);
        $this->timetable2 = Timetable::factory()->create(['target_date' => '2026-10-12', 'name' => '2日目']);

        $this->locationTaxOffice = Location::factory()->create([
            'name' => '税務署前駐車場',
        ]);
        $this->locationKitagawa = Location::factory()->create([
            'name' => '長島駐車場（旧北川駐車場）',
        ]);

        $this->pattern = EquipmentLogisticsPattern::create([
            'name' => 'テスト標準パターンA',
            'target_type' => 'committee',
            'description' => 'テスト用の搬出入パターン',
        ]);

        $this->pattern->steps()->createMany([
            [
                'display_order' => 10,
                'day_phase' => 'pre_day',
                'action_type' => 'staging_move',
                'title' => '前日倉庫出し',
                'from_location_id' => null,
                'to_location_id' => $this->locationTaxOffice->id,
                'operator_type' => 'committee',
                'witness_required' => false,
            ],
            [
                'display_order' => 20,
                'day_phase' => 'day1_evening',
                'action_type' => 'night_storage',
                'title' => '1日目夜間保管',
                'from_location_id' => null,
                'to_location_id' => $this->locationTaxOffice->id,
                'operator_type' => 'committee',
                'witness_required' => false,
            ],
            [
                'display_order' => 30,
                'day_phase' => 'post_day',
                'action_type' => 'return_storage',
                'title' => '翌日倉庫返還',
                'from_location_id' => null,
                'to_location_id' => null,
                'operator_type' => 'committee',
                'witness_required' => false,
            ],
        ]);
    }

    /**
     * 搬出入計画一覧画面（デフォルトタブ）が表示されること
     */
    public function test_logistics_dashboard_displays_correctly(): void
    {
        $this->actingAs($this->operator);

        $banshoLocation = Location::factory()->create(['name' => '番所地下倉庫']);

        $equipment = Equipment::factory()->committee()->create([
            'name' => 'テストパイプ椅子',
            'storage_location_id' => $banshoLocation->id,
        ]);
        $plan = $equipment->plans()->create([
            'timetable_id' => $this->timetable1->id,
            'title' => '前日会場搬入',
            'target_date' => '2026-10-10',
            'day_phase' => 'pre_day',
            'action_type' => 'staging_move',
            'start_time' => null,
            'quantity' => 5,
            'witness_required' => true,
            'status' => 'planned',
        ]);
        // 同フェーズで開始時刻指定あり（先に表示され、警告対象外）
        $equipment->plans()->create([
            'timetable_id' => $this->timetable1->id,
            'title' => '前日朝倉庫出し',
            'target_date' => '2026-10-10',
            'day_phase' => 'pre_day',
            'action_type' => 'storage_out',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'status' => 'planned',
        ]);
        // 後続フェーズ（フェーズ優先により pre_day 時間未指定より後）
        $equipment->plans()->create([
            'timetable_id' => $this->timetable1->id,
            'title' => '1日目朝設置',
            'target_date' => '2026-10-11',
            'day_phase' => 'day1_morning',
            'action_type' => 'setup',
            'start_time' => '08:00',
            'status' => 'planned',
        ]);
        // 完了済みかつ時間未指定（警告バッジ対象外）
        $equipment->plans()->create([
            'timetable_id' => $this->timetable1->id,
            'title' => '翌日完了ステップ',
            'target_date' => null,
            'day_phase' => 'post_day',
            'action_type' => 'return_storage',
            'start_time' => null,
            'status' => 'completed',
        ]);

        $rentalEquipment = Equipment::factory()->rental()->create([
            'name' => 'ステップ未設定資材',
        ]);

        $response = $this->get(route('timetables.logistics.index', $this->timetable1));
        $response->assertStatus(200);
        $response->assertSee('搬出入計画一覧');
        $response->assertSee('搬出入指示書PDF');
        $response->assertSee('id="btn-download-logistics-pdf"', false);
        $response->assertSee('data-base-print-url="'.route('timetables.logistics.print', $this->timetable1).'"', false);
        $response->assertDontSee('preview=1', false);
        $response->assertSee('🔍 表示資材:');
        $response->assertSee('data-action="select-all-equipments"', false);
        $response->assertSee('data-action="deselect-all-equipments"', false);
        $response->assertSee('id="equipment-filter-chips"', false);
        $response->assertSee("id=\"chip-equipment-{$equipment->id}\"", false);
        $response->assertSee("id=\"chip-equipment-{$rentalEquipment->id}\"", false);
        $response->assertSee('id="equipment-count-indicator"', false);
        $response->assertSee('全 2 資材表示中');
        $response->assertSee('id="logistics-filter-empty-state"', false);
        $response->assertDontSee('name="timetable_lane_id"', false);
        $response->assertDontSee('name="type"', false);
        $response->assertDontSee('すべての担当班');
        $response->assertDontSee('すべての区分');
        $response->assertSee('すべて折りたたむ');
        $response->assertSee('<details', false);
        $response->assertSee('<table', false);
        $response->assertSee('順序');
        $response->assertSee('フェーズ');
        $response->assertSee('ステップ表示名');
        $response->assertSee('>日付</th>', false);
        $response->assertSee('>時間</th>', false);
        $response->assertSee('移動元 ➔ 移動先');
        $response->assertSee('>操作</th>', false);
        $response->assertSeeInOrder(['順序', 'フェーズ', 'ステップ表示名', '日付', '時間', '移動元 ➔ 移動先', '操作']);
        $response->assertDontSee('>作業主体</th>', false);
        $response->assertDontSee('>状態</th>', false);
        $response->assertDontSee('>日時</th>', false);
        $response->assertDontSee('>種別</th>', false);
        $response->assertDontSee('>立会</th>', false);
        $response->assertSee('2026-10-10');
        $response->assertSee('09:00〜10:00');
        $response->assertSee('2026-10-11');
        $response->assertSee('08:00');
        $response->assertDontSee('計画・ステップ編集');
        $response->assertDontSee('0/1 完了');
        $response->assertDontSee('数量: 5');
        $response->assertDontSee('name="display_order"', false);
        $response->assertSee('data-action="open-plan-create"', false);
        $response->assertSee('ステップ追加');
        $response->assertSee('data-action="open-logistics-plan-create"', false);
        $response->assertSee('計画の新規作成');
        $response->assertSee('data-action="open-plan-detail"', false);
        $response->assertSee('text-slate-900 hover:text-indigo-600', false);
        $response->assertSee('data-action="open-plan-edit"', false);
        $response->assertSee(route('timetables.logistics.plans.destroy', [$this->timetable1, $plan]), false);
        $response->assertSee('title="スタッフ立会必須"', false);
        $response->assertSee('id="plan-detail-modal"', false);
        $response->assertSee('id="plan-create-modal"', false);
        $response->assertSee('id="plan-edit-modal"', false);
        $response->assertSee('id="logistics-plan-create-modal"', false);
        $response->assertSee('data-plan-mode-tab="step"', false);
        $response->assertSee('data-plan-mode-tab="pattern"', false);
        $response->assertSee('個別ステップ登録');
        $response->assertSee('パターンから一括生成');
        $response->assertSee('id="new_plan_equipment_select"', false);
        $response->assertSee('id="new_plan_target_date" name="target_date" value="2026-10-11"', false);
        $response->assertSee(route('timetables.logistics.apply-template', [$this->timetable1, $equipment]), false);
        $response->assertSee('テスト標準パターンA');
        $response->assertSee('data-default-target-date="2026-10-11"', false);
        $response->assertSee('id="create_plan_target_date" name="target_date" value="2026-10-11"', false);
        $response->assertSee('id="edit_plan_target_date" name="target_date" value="2026-10-11"', false);
        $response->assertSee('立会スタッフ');
        $response->assertSee('スタッフ立会必須');
        $response->assertDontSee('立会幹事スタッフ');
        $response->assertDontSee('幹事・スタッフ立会必須');
        $response->assertSee('⚠️ 時間未指定');
        $response->assertSee('bg-amber-50/70', false);
        $response->assertSee('border-l-amber-400', false);
        $response->assertSee('テストパイプ椅子');
        $response->assertSee('<span class="text-slate-900 font-bold text-xs sm:text-sm truncate">', false);
        $response->assertDontSee('/logistics/equipments/', false);
        $response->assertDontSee('パターン適用・ステップ追加画面を開く');
        $response->assertSeeInOrder(['前日朝倉庫出し', '前日会場搬入', '1日目朝設置', '翌日完了ステップ']);
        $response->assertSee('前日（準備日）');
        $response->assertSee('ステップ未設定資材');
        $response->assertSee('ステップ未設定');

        $content = $response->getContent();
        $this->assertSame(1, substr_count($content, '⚠️ 時間未指定'));
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $content);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $content);
    }

    /**
     * 搬出入計画一覧のアコーディオンヘッダーから個別ステップを新規追加でき、権限のない閲覧者は拒否されること
     */
    public function test_store_plan_creates_individual_step_on_logistics_dashboard(): void
    {
        $equipment = Equipment::factory()->committee()->create([
            'name' => 'ステップ個別追加資材',
            'quantity' => 12,
        ]);

        $payload = [
            'equipment_id' => $equipment->id,
            'day_phase' => 'day1_morning',
            'action_type' => 'setup',
            'status' => 'planned',
            'title' => '1日目朝 会場本設置',
            'target_date' => '2026-10-11',
            'start_time' => '08:00',
            'end_time' => '09:00',
            'from_location_id' => $this->locationTaxOffice->id,
            'from_location' => $this->locationTaxOffice->name,
            'to_location_id' => $this->locationKitagawa->id,
            'to_location' => $this->locationKitagawa->name,
            'quantity' => 12,
            'operator_type' => 'committee',
            'witness_required' => false,
        ];

        $this->actingAs($this->operator);
        $response = $this->post(route('timetables.logistics.plans.store', $this->timetable1), $payload);
        $response->assertRedirect();
        $this->assertDatabaseHas('equipment_logistics_plans', [
            'timetable_id' => $this->timetable1->id,
            'equipment_id' => $equipment->id,
            'title' => '1日目朝 会場本設置',
            'day_phase' => 'day1_morning',
            'start_time' => '08:00',
        ]);

        $viewer = User::factory()->create([
            'role' => 'viewer',
            'is_active' => true,
        ]);
        $this->actingAs($viewer);
        $this->post(route('timetables.logistics.plans.store', $this->timetable1), $payload)
            ->assertForbidden();
    }

    /**
     * 搬出入計画一覧の「計画の新規作成」モーダルからパターン一括生成でき、絞り込み時でも全資材選択・権限制御が機能すること
     */
    public function test_logistics_dashboard_new_plan_modal_supports_pattern_apply_filtering_and_authorization(): void
    {
        $committeeEquipment = Equipment::factory()->committee()->create([
            'name' => '新規計画モーダル用パイプ椅子',
            'quantity' => 10,
        ]);
        $rentalEquipment = Equipment::factory()->rental()->create([
            'name' => '絞り込み表示用テント',
            'quantity' => 2,
        ]);

        $this->actingAs($this->operator);

        // equipment_ids で一部資材のみ表示指定しても、モーダル内の対象資材セレクトには全資材が含まれ、PDF URLにも連動すること
        $filteredResponse = $this->get(route('timetables.logistics.index', [
            'timetable' => $this->timetable1,
            'equipment_ids' => (string) $rentalEquipment->id,
        ]));
        $filteredResponse->assertStatus(200);
        $filteredResponse->assertSee('id="logistics-plan-create-modal"', false);
        $filteredResponse->assertSee('新規計画モーダル用パイプ椅子');
        $filteredResponse->assertSee('全 2 資材中 1 資材表示中');
        $filteredResponse->assertSee("equipment-panel-{$committeeEquipment->id} bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden group hidden", false);
        $filteredResponse->assertSee('equipment_ids='.$rentalEquipment->id, false);
        $filteredResponse->assertDontSee('id="new_plan_staging_location_id"', false);
        $filteredResponse->assertDontSee('id="new_plan_night_location_1_id"', false);
        $filteredResponse->assertDontSee('id="new_plan_night_location_2_id"', false);
        $filteredResponse->assertDontSee('id="new_plan_pattern_witness_staff_id"', false);

        // 一覧画面からパターン一括適用を実行すると一覧画面へリダイレクトし、全ステップが生成されること
        $applyResponse = $this->from(route('timetables.logistics.index', $this->timetable1))
            ->post(route('timetables.logistics.apply-template', [$this->timetable1, $committeeEquipment]), [
                'pattern_id' => $this->pattern->id,
                'override_existing' => '1',
            ]);

        $applyResponse->assertRedirect(route('timetables.logistics.index', $this->timetable1));
        $this->assertSame(
            3,
            $committeeEquipment->plans()->where('timetable_id', $this->timetable1->id)->count()
        );

        // 閲覧専用ユーザーには新規作成ボタン・モーダルが表示されず、一括適用リクエストも拒否されること
        $viewer = User::factory()->create([
            'role' => 'viewer',
            'is_active' => true,
        ]);
        $this->actingAs($viewer);

        $viewerResponse = $this->get(route('timetables.logistics.index', $this->timetable1));
        $viewerResponse->assertStatus(200);
        $viewerResponse->assertDontSee('data-action="open-logistics-plan-create"', false);
        $viewerResponse->assertDontSee('id="logistics-plan-create-modal"', false);

        $this->post(route('timetables.logistics.apply-template', [$this->timetable1, $committeeEquipment]), [
            'pattern_id' => $this->pattern->id,
        ])->assertForbidden();
    }

    /**
     * 搬出入パターンマスター一覧画面が表示されること
     */
    public function test_equipment_patterns_master_index_displays_correctly(): void
    {
        $this->actingAs($this->operator);

        $response = $this->get(route('equipment-patterns.index'));
        $response->assertStatus(200);
        $response->assertSee('搬出入パターン一覧');
        $response->assertSee('テスト標準パターンA');
        $response->assertSee('税務署前駐車場');
        $response->assertSee('前日倉庫出し');
        $response->assertSee('すべて折りたたむ');
    }

    /**
     * 運行情報一覧および運行詳細に搬出入計画への導線が存在すること
     */
    public function test_timetable_pages_include_logistics_navigation(): void
    {
        $this->actingAs($this->operator);

        $this->get(route('timetables.index'))
            ->assertStatus(200)
            ->assertSee(route('timetables.logistics.index', $this->timetable1))
            ->assertSee('搬出入');

        $this->get(route('timetables.show', $this->timetable1))
            ->assertStatus(200)
            ->assertSee('資材搬出入・物流配備サマリー')
            ->assertSee(route('timetables.logistics.index', $this->timetable1));
    }

    /**
     * カスタム搬出入パターンの新規登録・更新・削除ができること
     */
    public function test_can_manage_logistics_patterns(): void
    {
        $this->actingAs($this->operator);

        // 1. 新規登録
        $response = $this->post(route('equipment-patterns.store'), [
            'name' => '新規作成パターン',
            'target_type' => 'rental',
            'description' => '業者レンタル機材用',
            'steps' => [
                [
                    'display_order' => 10,
                    'day_phase' => 'pre_day',
                    'action_type' => 'vendor_receive',
                    'title' => '業者受取・立会',
                    'operator_type' => 'committee',
                    'witness_required' => 1,
                ],
                [
                    'display_order' => 20,
                    'day_phase' => 'post_day',
                    'action_type' => 'vendor_pickup',
                    'title' => '業者回収・立会',
                    'operator_type' => 'committee',
                    'witness_required' => 1,
                ],
            ],
        ]);

        $response->assertRedirect(route('equipment-patterns.index'));
        $newPattern = EquipmentLogisticsPattern::where('name', '新規作成パターン')->first();
        $this->assertNotNull($newPattern);
        $this->assertEquals(2, $newPattern->steps()->count());

        // 2. 更新
        $updateResponse = $this->put(route('equipment-patterns.update', $newPattern), [
            'name' => '更新後パターン名',
            'target_type' => 'rental',
            'description' => '更新後の説明',
            'steps' => [
                [
                    'display_order' => 10,
                    'day_phase' => 'day1_morning',
                    'action_type' => 'setup',
                    'title' => '朝設営',
                    'operator_type' => 'committee',
                    'witness_required' => 0,
                ],
            ],
        ]);

        $updateResponse->assertRedirect(route('equipment-patterns.index'));
        $newPattern->refresh();
        $this->assertEquals('更新後パターン名', $newPattern->name);
        $this->assertEquals(1, $newPattern->steps()->count());

        // 3. 削除
        $deleteResponse = $this->delete(route('equipment-patterns.destroy', $newPattern));
        $deleteResponse->assertRedirect(route('equipment-patterns.index'));
        $this->assertDatabaseMissing('equipment_logistics_patterns', ['id' => $newPattern->id]);
    }

    /**
     * 資材へパターンを一括適用できること
     */
    public function test_can_apply_pattern_to_equipment(): void
    {
        $this->actingAs($this->operator);

        $banshoLocation = Location::factory()->create(['name' => '番所地下倉庫']);

        $equipment = Equipment::factory()->committee()->create([
            'name' => '大型パイプテント',
            'quantity' => 10,
            'storage_location_id' => $banshoLocation->id,
        ]);

        $response = $this->post(route('timetables.logistics.apply-template', [$this->timetable1, $equipment]), [
            'pattern_id' => $this->pattern->id,
            'staging_location_id' => $this->locationTaxOffice->id,
            'night_location_1_id' => $this->locationKitagawa->id,
            'night_location_2_id' => '',
        ]);

        $response->assertRedirect();

        // 3ステップが登録されていること
        $this->assertEquals(3, $equipment->plans()->count());

        // 移動先が反映されていること
        $stagingPlan = $equipment->plans()->where('day_phase', 'pre_day')->first();
        $this->assertNotNull($stagingPlan);
        $this->assertEquals($this->locationTaxOffice->id, $stagingPlan->to_location_id);
        $this->assertEquals($this->timetable1->id, $stagingPlan->timetable_id);
    }

    /**
     * 搬出入指示書兼現場チェックリストPDFダウンロードが正常に動作し、previewパラメータ指定時も直接PDFを返すこと
     */
    public function test_can_download_logistics_pdf(): void
    {
        $this->actingAs($this->operator);

        $response = $this->get(route('timetables.logistics.print', $this->timetable1));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('equipment_logistics_plan_', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        // preview=1 が付与されてもプレビューHTMLではなく直接PDFが返却されること
        $previewQueryResponse = $this->get(route('timetables.logistics.print', [
            'timetable' => $this->timetable1,
            'preview' => 1,
        ]));

        $previewQueryResponse->assertStatus(200);
        $previewQueryResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $previewQueryResponse->getContent());
    }

    /**
     * 個別の搬出入ステップを更新できること
     */
    public function test_update_plan_updates_individual_step(): void
    {
        $this->actingAs($this->operator);

        $equipment = Equipment::factory()->committee()->create();
        $plan = $equipment->plans()->create([
            'timetable_id' => $this->timetable1->id,
            'title' => '更新前ステップ名',
            'day_phase' => 'pre_day',
            'action_type' => 'staging_move',
            'operator_type' => 'committee',
            'witness_required' => false,
        ]);

        $response = $this->from(route('timetables.logistics.index', $this->timetable1))
            ->put(route('timetables.logistics.plans.update', [$this->timetable1, $plan]), [
                'day_phase' => 'day1_morning',
                'action_type' => 'setup',
                'status' => 'completed',
                'title' => '更新後ステップ名',
                'operator_type' => 'event_company',
                'witness_required' => '1',
                'notes' => '立会確認メモ',
            ]);

        $response->assertRedirect(route('timetables.logistics.index', $this->timetable1));

        $plan->refresh();
        $this->assertSame('更新後ステップ名', $plan->title);
        $this->assertSame('day1_morning', $plan->day_phase);
        $this->assertSame('setup', $plan->action_type);
        $this->assertSame('completed', $plan->status);
        $this->assertTrue($plan->witness_required);
        $this->assertSame('立会確認メモ', $plan->notes);
    }

    /**
     * 個別の搬出入ステップを削除できること
     */
    public function test_destroy_plan_removes_individual_step(): void
    {
        $this->actingAs($this->operator);

        $equipment = Equipment::factory()->committee()->create();
        $plan = $equipment->plans()->create([
            'timetable_id' => $this->timetable1->id,
            'title' => '不要になった個別ステップ',
            'day_phase' => 'pre_day',
        ]);

        $response = $this->delete(route('timetables.logistics.plans.destroy', [$this->timetable1, $plan]));
        $response->assertRedirect();

        $this->assertDatabaseMissing('equipment_logistics_plans', ['id' => $plan->id]);
    }

    /**
     * 搬出入指示書PDF出力で区分によるフィルタリングが正常に動作すること
     */
    public function test_pdf_download_supports_type_filtering(): void
    {
        $this->actingAs($this->operator);

        $rentalEquipment = Equipment::factory()->rental()->create([
            'name' => 'トランシーバー特小',
        ]);
        $committeeEquipment = Equipment::factory()->committee()->create([
            'name' => '除外対象パイプ椅子',
        ]);

        $rentalEquipment->plans()->create([
            'timetable_id' => $this->timetable1->id,
            'title' => '前日受取立会',
            'day_phase' => 'pre_day',
            'action_type' => 'vendor_receive',
            'operator_type' => 'committee',
            'witness_required' => true,
        ]);

        $action = app(DownloadEquipmentLogisticsPdfAction::class);
        $viewData = $action->buildViewData(Request::create('/logistics/print', 'GET', ['type' => 'rental']), $this->timetable1);
        $viewData['japaneseFontPath'] = app(PdfService::class)->getJapaneseFontPath();

        $this->assertArrayNotHasKey('locationsData', $viewData);

        $html = view('pdf.equipment_logistics', $viewData)->render();
        $this->assertStringContainsString('size: A4 portrait;', $html);
        $this->assertStringContainsString('margin: 12mm;', $html);
        $this->assertStringNotContainsString('主要中継拠点・保管場所', $html);
        $this->assertStringContainsString('トランシーバー特小', $html);
        $this->assertStringContainsString('前日受取立会', $html);
        $this->assertStringContainsString('#1', $html);
        $this->assertStringContainsString('[立会要]', $html);
        $this->assertStringNotContainsString($committeeEquipment->name, $html);

        $response = $this->get(route('timetables.logistics.print', [
            'timetable' => $this->timetable1,
            'type' => 'rental',
        ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    /**
     * 搬出入指示書PDF出力が equipment_ids による資材絞り込みに対応していること
     */
    public function test_pdf_download_respects_equipment_ids_filter(): void
    {
        $this->actingAs($this->operator);

        $included = Equipment::factory()->rental()->create([
            'name' => '表示対象トランシーバー',
        ]);
        $excluded = Equipment::factory()->committee()->create([
            'name' => '除外対象カラーコーン',
        ]);

        $action = app(DownloadEquipmentLogisticsPdfAction::class);
        $viewData = $action->buildViewData(
            Request::create('/logistics/print', 'GET', ['equipment_ids' => (string) $included->id]),
            $this->timetable1
        );
        $viewData['japaneseFontPath'] = app(PdfService::class)->getJapaneseFontPath();

        $html = view('pdf.equipment_logistics', $viewData)->render();
        $this->assertStringContainsString('表示対象トランシーバー', $html);
        $this->assertStringContainsString('表示資材指定: 1件', $html);
        $this->assertStringNotContainsString('除外対象カラーコーン', $html);

        $pdfResponse = $this->get(route('timetables.logistics.print', [
            'timetable' => $this->timetable1,
            'equipment_ids' => (string) $included->id,
        ]));

        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }

    /**
     * パターンデータや拠点が0件の状態でも、搬出入計画一覧やPDFダウンロードが例外なく動作すること
     */
    public function test_logistics_views_and_print_render_cleanly_when_initial_data_is_empty(): void
    {
        $this->actingAs($this->operator);

        EquipmentLogisticsPattern::query()->delete();
        Location::query()->delete();
        Equipment::query()->delete();

        $this->get(route('timetables.logistics.index', $this->timetable1))
            ->assertStatus(200)
            ->assertSee('搬出入計画一覧')
            ->assertSee('条件に該当する資材はありません');

        $action = app(DownloadEquipmentLogisticsPdfAction::class);
        $viewData = $action->buildViewData(Request::create('/logistics/print', 'GET'), $this->timetable1);
        $viewData['japaneseFontPath'] = app(PdfService::class)->getJapaneseFontPath();
        $html = view('pdf.equipment_logistics', $viewData)->render();
        $this->assertStringContainsString('該当する資材または搬出入計画データはありません。', $html);
        $this->assertStringNotContainsString('主要中継拠点・保管場所', $html);

        $pdfResponse = $this->get(route('timetables.logistics.print', $this->timetable1));
        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }

    /**
     * 拠点が未登録（0件）の状態でもパターン一括適用がエラーなく動作すること
     */
    public function test_apply_pattern_works_when_no_locations_exist(): void
    {
        $this->actingAs($this->operator);

        Location::query()->delete();

        $equipment = Equipment::factory()->committee()->create([
            'name' => '拠点なし検証資材',
            'quantity' => 10,
            'storage_location_id' => null,
        ]);

        $response = $this->post(route('timetables.logistics.apply-template', [$this->timetable1, $equipment]), [
            'pattern_id' => $this->pattern->id,
            'staging_location_id' => '',
            'night_location_1_id' => '',
            'night_location_2_id' => '',
        ]);

        $response->assertRedirect();
        $this->assertSame(3, $equipment->plans()->where('timetable_id', $this->timetable1->id)->count());
    }

    /**
     * 廃止された旧互換ロジスティクスルートが存在しないこと
     */
    public function test_obsolete_legacy_logistics_routes_do_not_exist(): void
    {
        $this->actingAs($this->operator);

        $equipment = Equipment::factory()->committee()->create();
        $plan = $equipment->plans()->create([
            'timetable_id' => $this->timetable1->id,
            'title' => 'レガシールート検証ステップ',
            'day_phase' => 'pre_day',
            'action_type' => 'storage_out',
        ]);

        $this->get('/logistics/print')->assertNotFound();
        $this->put("/logistics/plans/{$plan->id}", [])->assertNotFound();
        $this->delete("/logistics/plans/{$plan->id}")->assertNotFound();
    }

    /**
     * /logistics（logistics.index）がアクティブな運行日または指定運行日の搬出入計画一覧へリダイレクトされること
     */
    public function test_logistics_route_redirects_to_active_timetable_logistics(): void
    {
        $this->actingAs($this->operator);

        // 1. timetable_id パラメータ指定時
        $this->get(route('logistics.index', ['timetable_id' => $this->timetable1->id]))
            ->assertRedirect(route('timetables.logistics.index', $this->timetable1));

        // 2. timetable_id パラメータなし（アクティブ運行日へリダイレクト）
        $this->get('/logistics')
            ->assertRedirect(route('timetables.logistics.index', $this->timetable1));

        // 3. 運行日程が0件の場合は timetables.index へリダイレクト
        Timetable::query()->delete();
        $this->get('/logistics')
            ->assertRedirect(route('timetables.index'));
    }

    /**
     * 搬出入計画ステータスを1タップAPIで更新でき、集計件数・認可・運行日境界・CSP・禁止色トークンを遵守すること
     */
    public function test_can_update_logistics_plan_status_via_json_and_renders_cycle_button(): void
    {
        $this->actingAs($this->operator);

        $equipment = Equipment::factory()->committee()->create([
            'name' => 'ワンタップ検証機材',
        ]);
        $plan1 = $equipment->plans()->create([
            'timetable_id' => $this->timetable1->id,
            'title' => '本部前搬入',
            'day_phase' => 'day1_morning',
            'action_type' => 'committee_set',
            'status' => 'planned',
        ]);
        $plan2 = $equipment->plans()->create([
            'timetable_id' => $this->timetable1->id,
            'title' => 'ステージ横設置',
            'day_phase' => 'day1_morning',
            'action_type' => 'committee_set',
            'status' => 'planned',
        ]);

        // 一覧画面に進捗サイクルボタンが描画され、CSP・禁止色トークンを遵守していること
        $indexResponse = $this->get(route('timetables.logistics.index', $this->timetable1));
        $indexResponse->assertOk();
        $indexResponse->assertSee('data-action="cycle-plan-status"', false);
        $indexResponse->assertDontSee('rose-');
        $html = $indexResponse->getContent();
        $this->assertStringNotContainsString('style="', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*src=)[^>]*>/i', $html);

        // planned -> in_progress
        $inProgressResponse = $this->patchJson(route('timetables.logistics.plans.update-status', [
            'timetable' => $this->timetable1,
            'plan' => $plan1,
        ]), [
            'status' => 'in_progress',
        ]);

        $inProgressResponse->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'in_progress',
                'status_label' => '進行中',
                'status_counts' => [
                    'planned' => 1,
                    'in_progress' => 1,
                    'completed' => 0,
                    'cancelled' => 0,
                ],
            ]);
        $this->assertDatabaseHas('equipment_logistics_plans', [
            'id' => $plan1->id,
            'status' => 'in_progress',
        ]);

        // in_progress -> completed
        $completedResponse = $this->patchJson(route('timetables.logistics.plans.update-status', [
            'timetable' => $this->timetable1,
            'plan' => $plan1,
        ]), [
            'status' => 'completed',
        ]);

        $completedResponse->assertOk()
            ->assertJson([
                'success' => true,
                'status' => 'completed',
                'status_label' => '完了',
                'status_counts' => [
                    'planned' => 1,
                    'in_progress' => 0,
                    'completed' => 1,
                    'cancelled' => 0,
                ],
            ]);

        // 別運行日のURL経由で更新しようとした場合は 404
        $this->patchJson(route('timetables.logistics.plans.update-status', [
            'timetable' => $this->timetable2,
            'plan' => $plan2,
        ]), [
            'status' => 'in_progress',
        ])->assertNotFound();

        // viewer は 403
        $viewer = User::factory()->create([
            'role' => 'viewer',
            'is_active' => true,
        ]);
        $this->actingAs($viewer)
            ->patchJson(route('timetables.logistics.plans.update-status', [
                'timetable' => $this->timetable1,
                'plan' => $plan2,
            ]), [
                'status' => 'in_progress',
            ])
            ->assertForbidden();
    }
}
