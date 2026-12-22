<?php

namespace Tests\Feature;

use App\Models\Lane;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TimetableMatrixTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);
    }

    /**
     * 未認証ユーザーはログイン画面へリダイレクトされること
     */
    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $this->get(route('timetable.index'))->assertRedirect(route('login'));
    }

    /**
     * タイムテーブル画面（PDF帳票グリッド形式）が正常に表示されること
     */
    public function test_matrix_displays_selected_timetable_and_lanes(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '1日目 本祭運行',
            'target_date' => '2026-10-17',
            'start_time' => '07:00:00',
            'end_time' => '19:30:00',
        ]);

        $masterLane = Lane::factory()->create([
            'name' => 'カラーコーン',
        ]);

        $lane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $masterLane->id,
            'display_order' => 10,
        ]);

        $group = TaskGroup::factory()->create([
            'name' => 'コーン設置',
            'lane_id' => $masterLane->id,
        ]);

        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '中央通りコーン設置',
            'start_at' => '2026-10-17 10:00:00',
            'end_at' => '2026-10-17 11:00:00',
        ]);

        $response = $this->get(route('timetable.index'));
        $response->assertStatus(200);
        $response->assertSee('タイムテーブル');
        $response->assertSee('1日目 本祭運行');
        $response->assertSee('カラーコーン');
        $response->assertSee('中央通りコーン設置');
        $response->assertDontSee('【2名以上】');
        // 30分刻みスロットと道路・まつり判定
        $response->assertSee('07:00');
        $response->assertSee('10:00');
        $response->assertSee('通行止め');
        $response->assertSee('開催中');

        // ヘッダー1行化・リアルタイム時計・赤ボーダーライン・PDFダウンロードボタン
        $response->assertSee('matrix-live-clock');
        $response->assertSee('matrix-current-time-line');
        $response->assertSee('A4横 人員配置表PDF');
        $response->assertDontSee('<span>担当班管理</span>', false);

        // クイックアサインモーダルは撤去済み、担当班追加モーダルおよびViteスクリプトのみ出力されること
        $response->assertSee('timetable-matrix', false);
        $response->assertSee('id="laneModal"', false);
        $response->assertDontSee('id="quickAssignModal"', false);
        $response->assertDontSee('quickAssignHeaderStatus');
        $response->assertDontSee('quickAssignHeaderPoolBtn');

        // ステップガイド、人員配置状況サマリー、表示班プリセットボタンが削除されていること
        $response->assertDontSee('まつり運行準備ステップガイド');
        $response->assertDontSee('人員配置状況サマリー');
        $response->assertDontSee('全表示');
        $response->assertDontSee('主要5班（PDF準拠）');
        $response->assertDontSee('マイ担当班');
        $this->assertFalse(Route::has('timetable-tasks.assign-modal-data'));
    }

    /**
     * タスク未登録でも運行日作成時点で開始〜終了時刻の30分刻みスケルトンが即座に表示されること
     */
    public function test_matrix_renders_skeleton_grid_immediately_when_no_tasks_exist(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '新規作成運行日',
            'target_date' => '2026-10-20',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
        ]);

        // タスクは0件
        $response = $this->get(route('timetable.index', ['timetable_id' => $timetable->id]));
        $response->assertStatus(200);
        $response->assertSee('新規作成運行日');
        // スロットが08:00〜12:00で即時生成されていること
        $response->assertSee('08:00');
        $response->assertSee('08:30');
        $response->assertSee('11:30');
        $response->assertSee('12:00');
        // 空枠ハイフンが表示されていること
        $response->assertSee('-');
    }

    /**
     * 随時追加された新しい担当班がグリッドに動的に反映されること
     */
    public function test_matrix_supports_dynamically_added_lanes(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '随時追加テスト運行日',
            'start_time' => '09:00:00',
            'end_time' => '15:00:00',
        ]);

        // 新規レーンを随時追加
        $newMaster = Lane::factory()->create([
            'name' => 'ドローン空撮班',
        ]);
        $newLane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $newMaster->id,
            'display_order' => 999,
        ]);

        $response = $this->get(route('timetable.index', ['timetable_id' => $timetable->id]));
        $response->assertStatus(200);
        $response->assertSee('ドローン空撮班');
        $response->assertSee('グループ切替:');
        $response->assertDontSee('全表示');
    }

    /**
     * タイムテーブルID指定による運行日の切り替えができること
     */
    public function test_matrix_allows_switching_timetables(): void
    {
        $this->actingAs($this->operator);

        $timetable1 = Timetable::factory()->create([
            'name' => '1日目 本祭',
            'target_date' => '2026-10-17',
        ]);
        $timetable2 = Timetable::factory()->create([
            'name' => '2日目 撤収',
            'target_date' => '2026-10-18',
        ]);

        $master1 = Lane::factory()->create(['name' => 'パレード班']);
        $master2 = Lane::factory()->create(['name' => '撤収班']);
        TimetableLane::factory()->create(['timetable_id' => $timetable1->id, 'lane_id' => $master1->id]);
        TimetableLane::factory()->create(['timetable_id' => $timetable2->id, 'lane_id' => $master2->id]);
        $group1 = TaskGroup::factory()->create(['lane_id' => $master1->id]);
        $group2 = TaskGroup::factory()->create(['lane_id' => $master2->id]);

        Task::factory()->create([
            'task_group_id' => $group1->id,
            'title' => 'パレード誘導',
            'start_at' => '2026-10-17 09:00:00',
            'end_at' => '2026-10-17 10:00:00',
        ]);
        Task::factory()->create([
            'task_group_id' => $group2->id,
            'title' => 'パイプ椅子撤収',
            'start_at' => '2026-10-18 09:00:00',
            'end_at' => '2026-10-18 10:00:00',
        ]);

        $response1 = $this->get(route('timetable.index', ['timetable_id' => $timetable1->id]));
        $response1->assertStatus(200);
        $response1->assertSee('パレード誘導');
        $response1->assertDontSee('パイプ椅子撤収');

        $response2 = $this->get(route('timetable.index', ['timetable_id' => $timetable2->id]));
        $response2->assertStatus(200);
        $response2->assertSee('パイプ椅子撤収');
        $response2->assertDontSee('パレード誘導');
    }

    /**
     * 運行詳細画面が実DBタスクと連携して正常表示され、ダッシュボードは運行日程ゲートウェイとして機能すること
     */
    public function test_dashboard_renders_with_real_database_tasks(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '本祭運行',
            'target_date' => now('Asia/Tokyo')->toDateString(),
        ]);

        $master = Lane::factory()->create(['name' => 'ゲート警備']);
        TimetableLane::factory()->create(['timetable_id' => $timetable->id, 'lane_id' => $master->id]);
        $group = TaskGroup::factory()->create(['lane_id' => $master->id]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '重要ゲート封鎖',
            'is_critical' => true,
            'start_at' => now('Asia/Tokyo')->format('Y-m-d').' 09:00:00',
            'end_at' => now('Asia/Tokyo')->format('Y-m-d').' 10:00:00',
        ]);

        // 準備モードのダッシュボード側: 運行計画のゲートウェイとして機能し、個別のタスク詳細は非表示
        $dashboardResponse = $this->withSession(['workspace.mode' => 'planning'])->get(route('dashboard'));
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('本祭運行');
        $dashboardResponse->assertDontSee('重要ゲート封鎖');

        // 運行詳細画面（timetables.show）側: 実際の運行タスク・重点タスクが表示される
        $showResponse = $this->get(route('timetables.show', $timetable));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('重要ゲート封鎖');
    }

    /**
     * 計画メニューが正常に描画されること
     */
    public function test_navigation_displays_redesigned_operation_menu_sections(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 17, 10, 0, 0, 'Asia/Tokyo'));
        try {
            $this->actingAs($this->operator);

            $activeTimetable = Timetable::factory()->create([
                'name' => '本祭1日目',
                'target_date' => '2026-10-17',
            ]);
            $draftTimetable = Timetable::factory()->create([
                'name' => '本祭2日目',
                'target_date' => '2026-10-18',
            ]);
            $completedTimetable = Timetable::factory()->create([
                'name' => '前日準備完了分',
                'target_date' => '2026-10-16',
            ]);

            $response = $this->get(route('dashboard'));
            $response->assertStatus(200);

            // コンテキスト・当日切替バーと運行・人員ワークスペース
            $response->assertSee('運行・人員');
            $response->assertSee('当日進行表・帳票');
            $response->assertSee('本祭1日目');
            $response->assertSee('当日モード稼働中');
            $response->assertSee('id="ops-timetable-day-switcher"', false);
            $response->assertSee(route('timetable.index', ['timetable_id' => $activeTimetable->id]));
            $response->assertSee('本祭2日目');

            // タスク管理 & 担当班編成 & 班別配置・応援 & 搬入出管理
            $response->assertSee('タスク管理');
            $response->assertSee('担当班編成');
            $response->assertSee('班別配置・応援');
            $response->assertSee('搬入出管理');
            $response->assertSee(route('timetables.assignments', $activeTimetable));
            $response->assertSee(route('logistics.index', ['festival_edition_id' => $activeTimetable->festival_edition_id]));

            // 全体日程・会議
            $response->assertSee('総合カレンダー・予定');
            $response->assertSee(route('calendar.index'));
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * マスター・設定ワークスペースおよびヘッダーヘルプメニューが正しく整理・表示され、帳票・印刷メニューが削除されていること
     */
    public function test_navigation_displays_resource_and_system_menu_sections(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);

        $response->assertDontSee('<span>本部状況</span>', false);
        $response->assertDontSee('その他');
        $response->assertDontSee('アカウント情報');
        $response->assertDontSee('帳票・印刷');

        // マスター・設定グループ (4統合項目)
        $response->assertSee('マスター・設定');
        $response->assertSee('スタッフ・組織・班');
        $response->assertSee(route('staff.index'));
        $response->assertSee('出店者・料金設定');
        $response->assertSee(route('vendors.index'));
        $response->assertSee('機材・拠点・会場');
        $response->assertSee(route('equipments.index'));
        $response->assertSee('開催回次・運行日程・権限');
        $response->assertSee(route('festival-editions.index'));

        // ヘッダーヘルプ・公開ページメニュー
        $response->assertSee('id="header-help-menu-trigger"', false);
        $response->assertSee('操作マニュアル');
        $response->assertSee(route('manual.index'));
        $response->assertSee('幹事会プレゼン');
        $response->assertSee(route('presentation.index'));
        $response->assertSee('セルフ登録フォーム');
        $response->assertSee(route('staff.join'));

        // 右上のプロフィールアイコンリンクは維持されていること
        $response->assertSee(route('profile'));
    }

    /**
     * 道路予定がない場合、道路列が非表示になり、まつり列のみが表示されること
     */
    public function test_matrix_hides_road_column_when_road_periods_is_empty(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '道路予定なし運行日',
            'road_periods' => null,
            'festival_periods' => [
                ['start_time' => '11:00', 'end_time' => '17:00', 'label' => '開催中', 'status' => 'active'],
            ],
        ]);

        $response = $this->get(route('timetable.index', ['timetable_id' => $timetable->id]));
        $response->assertStatus(200);

        // まつり列ヘッダーが表示され、道路列ヘッダーが表示されないこと
        $response->assertSee('まつり');
        $response->assertSee('開催中');
        $response->assertDontSee('<th scope="col" class="sticky left-[130px] z-40 bg-slate-200', false);
        $response->assertSee('sticky left-[130px] z-40 bg-slate-200 border-r-2 border-b-2 border-slate-800 p-2 text-center font-bold w-[75px]', false);
    }

    /**
     * まつり予定がない場合、まつり列が非表示になり、道路列のみが表示されること
     */
    public function test_matrix_hides_festival_column_when_festival_periods_is_empty(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => 'まつり予定なし運行日',
            'road_periods' => [
                ['start_time' => '10:00', 'end_time' => '18:00', 'label' => '通行止め', 'status' => 'closed'],
            ],
            'festival_periods' => null,
        ]);

        $response = $this->get(route('timetable.index', ['timetable_id' => $timetable->id]));
        $response->assertStatus(200);

        // 道路列ヘッダーが表示され、まつり列ヘッダーが表示されないこと
        $response->assertSee('道路');
        $response->assertSee('通行止め');
        $response->assertDontSee('<th scope="col" class="sticky left-[205px]', false);
        $response->assertDontSee('sticky left-[130px] z-40 bg-slate-200 border-r-2 border-b-2 border-slate-800 p-2 text-center font-bold w-[75px]', false);
        $response->assertSee('sticky left-[130px] z-40 bg-slate-200 border-r-2 border-b-2 border-slate-800 shadow-xs print:border-r-2 print:border-black p-2 text-center font-bold w-[75px]', false);
    }

    /**
     * 道路・まつり両方の予定がない場合、両方の列が非表示になること
     */
    public function test_matrix_hides_both_columns_when_neither_periods_exist(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '準備日（規制・まつり共になし）',
            'road_periods' => null,
            'festival_periods' => null,
        ]);

        $response = $this->get(route('timetable.index', ['timetable_id' => $timetable->id]));
        $response->assertStatus(200);

        // 道路列・まつり列ヘッダーが共に描画されないこと
        $response->assertDontSee('sticky left-[130px]', false);
        $response->assertDontSee('sticky left-[205px]', false);
        // 時間列の右境界線が太線（border-r-2）になっていること
        $response->assertSee('sticky left-[65px] z-40 bg-slate-200 border-r-2 border-b-2 border-slate-800 shadow-xs', false);
    }

    /**
     * 道路・まつり両方の予定がある場合、両方の列が表示されること
     */
    public function test_matrix_shows_both_columns_when_both_periods_exist(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '本祭運行日（両方あり）',
            'road_periods' => [
                ['start_time' => '10:00', 'end_time' => '18:00', 'label' => '通行止め', 'status' => 'closed'],
            ],
            'festival_periods' => [
                ['start_time' => '11:00', 'end_time' => '17:00', 'label' => '開催中', 'status' => 'active'],
            ],
        ]);

        $response = $this->get(route('timetable.index', ['timetable_id' => $timetable->id]));
        $response->assertStatus(200);

        // 道路列（left-[130px]）とまつり列（left-[205px]）が共に描画されること
        $response->assertSee('sticky left-[130px] z-40 bg-slate-200 border-r border-b-2 border-slate-800', false);
        $response->assertSee('sticky left-[205px] z-40 bg-slate-200 border-r-2 border-b-2 border-slate-800', false);
        $response->assertSee('通行止め');
        $response->assertSee('開催中');
    }

    /**
     * 同一班で時間帯の全部または一部が重なる並行タスクがある場合、Web進行表画面で横並びレイアウトとしてすべて表示されること
     */
    public function test_matrix_displays_overlapping_parallel_tasks_side_by_side_in_same_lane(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '並行タスク検証運行日',
            'target_date' => '2026-10-17',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
        ]);

        $masterLane = Lane::factory()->create([
            'name' => 'カラーコーン',
        ]);

        $lane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $masterLane->id,
            'display_order' => 10,
        ]);

        $group = TaskGroup::factory()->create(['lane_id' => $masterLane->id]);

        // 09:00〜10:00 と 09:30〜10:30（時間帯の一部が重なる）および 11:00〜12:00 の2タスク（完全重複）
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '東口コーン設置',
            'start_at' => '2026-10-17 09:00:00',
            'end_at' => '2026-10-17 10:00:00',
        ]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '西口コーン設置',
            'start_at' => '2026-10-17 09:30:00',
            'end_at' => '2026-10-17 10:30:00',
        ]);

        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '南側バリケード確認',
            'start_at' => '2026-10-17 11:00:00',
            'end_at' => '2026-10-17 12:00:00',
        ]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '北側バリケード確認',
            'start_at' => '2026-10-17 11:00:00',
            'end_at' => '2026-10-17 12:00:00',
        ]);

        $response = $this->get(route('timetable.index', ['timetable_id' => $timetable->id]));
        $response->assertStatus(200);

        // すべての並行タスクが欠落せず描画されること
        $response->assertSee('東口コーン設置');
        $response->assertSee('西口コーン設置');
        $response->assertSee('南側バリケード確認');
        $response->assertSee('北側バリケード確認');

        // 個別の時間帯ラベル・横並びflexコンテナが出力されていること
        $response->assertSee('09:00〜10:00');
        $response->assertSee('09:30〜10:30');
        $response->assertSee('11:00〜12:00');
        $response->assertSee('flex flex-row gap-2 divide-x divide-dashed divide-slate-300 h-full', false);
        // 09:00〜10:30 クラスタは3スロット分（rowspan="3"）結合されていること
        $response->assertSee('rowspan="3"', false);
    }

    /**
     * 2階層指揮系統と個別時間帯集約（grouped）および個別列展開（expanded）モードが正常に描画されること
     */
    public function test_matrix_renders_two_tier_group_headers_and_time_slot_aggregation_modes(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '集約展開テスト運行日',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
        ]);

        $hqMaster = Lane::factory()->fullDay()->create(['name' => '本部', 'icon' => '🏛️', 'display_order' => 10]);
        $honjinMaster = Lane::factory()->fullDay()->create(['name' => '本陣', 'icon' => '🏛️', 'display_order' => 20]);
        $chochinMaster = Lane::factory()->timeSlot()->create(['name' => 'ちょうちん', 'icon' => '🏮', 'display_order' => 30]);
        $coneMaster = Lane::factory()->timeSlot()->create(['name' => 'カラーコーン', 'icon' => '🔺', 'display_order' => 40]);
        $soloTsMaster = Lane::factory()->timeSlot()->create(['name' => '独立清掃', 'icon' => '🧹', 'display_order' => 50]);

        $hqLead = Staff::factory()->create(['name' => '山田 太郎']);
        $hqTl = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $hqMaster->id,
            'lead_staff_id' => $hqLead->id,
            'display_order' => 10,
        ]);
        $honjinTl = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $honjinMaster->id,
            'parent_timetable_lane_id' => $hqTl->id,
            'display_order' => 20,
        ]);
        $chochinTl = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $chochinMaster->id,
            'parent_timetable_lane_id' => $hqTl->id,
            'display_order' => 30,
        ]);
        $coneTl = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $coneMaster->id,
            'parent_timetable_lane_id' => $hqTl->id,
            'display_order' => 40,
        ]);
        $soloTsTl = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $soloTsMaster->id,
            'display_order' => 50,
        ]);

        $honjinGroup = TaskGroup::factory()->create(['lane_id' => $honjinMaster->id]);
        $chochinGroup = TaskGroup::factory()->create(['lane_id' => $chochinMaster->id]);
        $coneGroup = TaskGroup::factory()->create(['lane_id' => $coneMaster->id]);
        $soloGroup = TaskGroup::factory()->create(['lane_id' => $soloTsMaster->id]);
        $dateStr = $timetable->target_date->format('Y-m-d');

        Task::factory()->create([
            'task_group_id' => $honjinGroup->id,
            'title' => '本陣設営',
            'start_at' => "{$dateStr} 08:00:00",
            'end_at' => "{$dateStr} 09:00:00",
        ]);
        Task::factory()->create([
            'task_group_id' => $chochinGroup->id,
            'title' => '提灯掲揚',
            'start_at' => "{$dateStr} 09:00:00",
            'end_at' => "{$dateStr} 10:00:00",
        ]);
        Task::factory()->create([
            'task_group_id' => $coneGroup->id,
            'title' => 'コーン設置',
            'start_at' => "{$dateStr} 09:30:00",
            'end_at' => "{$dateStr} 10:30:00",
        ]);
        Task::factory()->create([
            'task_group_id' => $soloGroup->id,
            'title' => '路面清掃作業',
            'start_at' => "{$dateStr} 10:30:00",
            'end_at' => "{$dateStr} 11:30:00",
        ]);

        // 1. デフォルト（grouped）モード: 2段ヘッダー（本部 colspan=2: 本陣 + 本部（個別時間帯））+ 右端「個別時間帯作業」集約列
        $groupedRes = $this->get(route('timetable.index', ['timetable_id' => $timetable->id]));
        $groupedRes->assertStatus(200);
        $groupedRes->assertSee('data-time-slot-mode="grouped"', false);
        $groupedRes->assertSee('colspan="2"', false);
        $groupedRes->assertSee('（班長: 山田さん）');
        $groupedRes->assertSee('本部（個別時間帯）');
        $groupedRes->assertSee('個別時間帯作業');
        $groupedRes->assertSee('本陣設営');
        $groupedRes->assertSee('提灯掲揚');
        $groupedRes->assertSee('コーン設置');
        $groupedRes->assertSee('路面清掃作業');

        // 2. expandedモード: 親班（本部）にタスク0件なので 本陣 + ちょうちん + カラーコーン の3列が親グループ配下に展開される
        $expandedRes = $this->get(route('timetable.index', [
            'timetable_id' => $timetable->id,
            'time_slot_mode' => 'expanded',
        ]));
        $expandedRes->assertStatus(200);
        $expandedRes->assertSee('data-time-slot-mode="expanded"', false);
        $expandedRes->assertSee('colspan="3"', false);
        $expandedRes->assertDontSee('本部（個別時間帯）');
        $expandedRes->assertDontSee('個別時間帯作業');
        $expandedRes->assertSee('ちょうちん');
        $expandedRes->assertSee('カラーコーン');
        $expandedRes->assertSee('独立清掃');
    }

    /**
     * 当日のタスクに担当班未割当グループや当日編成外の班に属するタスクがある場合、警告バナーが表示されること
     */
    public function test_matrix_displays_warning_banner_for_unassigned_or_unscheduled_tasks(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '未反映警告検証運行日',
            'target_date' => '2026-10-17',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
        ]);

        // 1. 担当班未割当グループのタスク
        $unassignedGroup = TaskGroup::factory()->unassigned()->create(['name' => '未割当グループ']);
        Task::factory()->create([
            'task_group_id' => $unassignedGroup->id,
            'title' => '未割当作業A',
            'start_at' => '2026-10-17 09:00:00',
            'end_at' => '2026-10-17 10:00:00',
        ]);

        // 2. 当日編成に未追加の担当班に紐づくタスク
        $unscheduledLane = Lane::factory()->create(['name' => '編成外班']);
        $unscheduledGroup = TaskGroup::factory()->create(['lane_id' => $unscheduledLane->id, 'name' => '編成外グループ']);
        Task::factory()->create([
            'task_group_id' => $unscheduledGroup->id,
            'title' => '編成外作業B',
            'start_at' => '2026-10-17 10:00:00',
            'end_at' => '2026-10-17 11:00:00',
        ]);

        $response = $this->get(route('timetable.index', ['timetable_id' => $timetable->id]));
        $response->assertOk();
        $response->assertSee('id="matrix-unmapped-tasks-warning"', false);
        $response->assertSee('進行表に未反映のタスクがあります');
        $response->assertSee('担当班未割当グループのタスク:');
        $response->assertSee('当日編成に未追加の担当班のタスク:');
    }
}
