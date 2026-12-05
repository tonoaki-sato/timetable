<?php

namespace Tests\Feature;

use App\Models\Schedule;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Staff $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        $this->staff = Staff::factory()->create([
            'name' => '漆原 拓也',
            'affiliation' => 'まつり運行本部 幹事',
        ]);
    }

    /**
     * スケジュール一覧が表示され、カテゴリ・ステータス等で絞り込みできること
     */
    public function test_index_displays_schedules_and_filters(): void
    {
        $this->actingAs($this->user);

        $schedule1 = Schedule::factory()->create([
            'title' => '本祭パレード設営',
            'category' => 'operation',
            'status' => 'planned',
            'start_date' => '2027-10-10',
        ]);

        $schedule2 = Schedule::factory()->create([
            'title' => '定例幹事会ミーティング',
            'category' => 'committee',
            'status' => 'completed',
            'start_date' => '2027-02-15',
        ]);

        $response = $this->get(route('schedules.index'));
        $response->assertStatus(200);
        $response->assertSee('本祭パレード設営');
        $response->assertSee('定例幹事会ミーティング');
        $response->assertSee('🔍 表示区分:');
        $response->assertSee('data-action="select-all-categories"', false);
        $response->assertSee('data-action="deselect-all-categories"', false);
        $response->assertSeeInOrder([
            'data-category-name="行政"',
            'data-category-name="運行"',
            'data-category-name="ござ市"',
            'data-category-name="新聞"',
            'data-category-name="イベント"',
            'data-category-name="キッズ村"',
            'data-category-name="定例会議"',
        ], false);
        $response->assertDontSee('data-category-name="準備作業"', false);
        $response->assertDontSee('data-category-name="会議"', false);
        $response->assertDontSee('data-category-name="申請"', false);
        $response->assertDontSee('data-category-name="その他"', false);
        $response->assertDontSee('data-category-name="運行スケジュール"', false);
        $response->assertDontSee('data-category-id="timetable"', false);
        $response->assertDontSee('data-category-id="other"', false);
        $response->assertDontSee('data-category-name="募集"', false);
        $response->assertDontSee('会議・打ち合わせ');
        $response->assertDontSee('申請・協議');
        $response->assertDontSee('募集・説明会');
        $response->assertDontSee('運行・設営');

        // カテゴリ絞り込み（トグル方式: 指定カテゴリ行が表示、非指定カテゴリ行に hidden が付与されること）
        $catResponse = $this->get(route('schedules.index', ['category' => 'committee']));
        $catResponse->assertStatus(200);
        $catResponse->assertSee('定例幹事会ミーティング');
        $catResponse->assertSee('schedule-category-committee border-l-4 border-l-emerald-500 bg-slate-50/40 text-slate-500 hover:bg-slate-50/70 transition ', false);
        $catResponse->assertSee('schedule-category-operation border-l-4 border-l-blue-400 hover:bg-slate-50/70 transition hidden', false);

        // 運行スケジュール（タイムテーブル連動）が「運行」(operation) 区分に包含されて表示切り替えされること
        $timetable = Timetable::factory()->create([
            'name' => '宵宮運行タイムテーブル',
            'target_date' => '2027-10-11',
        ]);
        $timetableSchedule = Schedule::factory()->create([
            'title' => '宵宮運行タイムテーブル',
            'category' => 'operation',
            'status' => 'planned',
            'timetable_id' => $timetable->id,
            'start_date' => '2027-10-11',
        ]);
        $operationCatResponse = $this->get(route('schedules.index', ['category' => 'operation']));
        $operationCatResponse->assertStatus(200);
        $operationCatResponse->assertSee('本祭パレード設営');
        $operationCatResponse->assertSee('宵宮運行タイムテーブル');
        $operationCatResponse->assertDontSee('schedule-category-timetable', false);
        $operationCatResponse->assertSee('schedule-category-operation border-l-4 border-l-blue-400 hover:bg-slate-50/70 transition ', false);
        $operationCatResponse->assertSee('schedule-category-committee border-l-4 border-l-emerald-500 bg-slate-50/40 text-slate-500 hover:bg-slate-50/70 transition hidden', false);

        // 新規登録文言・操作列文言（編集・削除）・列名「担当」の表示確認、告知文言・状態列・旧文言の不在確認
        $indexResponse = $this->get(route('schedules.index'));
        $indexResponse->assertSee('新規スケジュールを登録');
        $indexResponse->assertDontSee('btn-share-schedule', false);
        $indexResponse->assertSee('編集');
        $indexResponse->assertSee('削除');
        $indexResponse->assertSee('>担当</th>', false);
        $indexResponse->assertDontSee('担当・主催</th>', false);
        $indexResponse->assertDontSee('>状態<', false);
        $indexResponse->assertDontSee('総登録件数');
        $indexResponse->assertSee('招集なし');
        $indexResponse->assertSee('招集あり');
        $indexResponse->assertSee('招集テキスト');
        $indexResponse->assertDontSee('告知なし');
        $indexResponse->assertDontSee('告知あり');
        $indexResponse->assertDontSee('共有告知テキスト');

        // キーワード検索
        $searchResponse = $this->get(route('schedules.index', ['search' => 'パレード']));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('本祭パレード設営');
        $searchResponse->assertDontSee('定例幹事会ミーティング');
    }

    /**
     * タブ切り替え（今後の予定 / 過去ログ / すべての期間）ができること
     */
    public function test_index_can_switch_tabs(): void
    {
        $this->actingAs($this->user);

        $upcoming = Schedule::factory()->create([
            'title' => '来月の定例会',
            'start_date' => now()->addDays(10)->toDateString(),
        ]);

        $past = Schedule::factory()->create([
            'title' => '先月の反省会',
            'start_date' => now()->subDays(10)->toDateString(),
        ]);

        // デフォルト（tab未指定）は「今後の予定」
        $resDefault = $this->get(route('schedules.index'));
        $resDefault->assertStatus(200);
        $resDefault->assertSee('来月の定例会');
        $resDefault->assertDontSee('先月の反省会');

        // 今後の予定タブ
        $resUpcoming = $this->get(route('schedules.index', ['tab' => 'upcoming']));
        $resUpcoming->assertStatus(200);
        $resUpcoming->assertSee('来月の定例会');
        $resUpcoming->assertDontSee('先月の反省会');

        // 過去タブ
        $resPast = $this->get(route('schedules.index', ['tab' => 'past']));
        $resPast->assertStatus(200);
        $resPast->assertSee('先月の反省会');
        $resPast->assertDontSee('来月の定例会');

        // すべての期間タブ
        $resAll = $this->get(route('schedules.index', ['tab' => 'all']));
        $resAll->assertStatus(200);
        $resAll->assertSee('来月の定例会');
        $resAll->assertSee('先月の反省会');
    }

    /**
     * 正しいデータで新規登録できること（時刻・メモ含む）
     */
    public function test_can_create_schedule(): void
    {
        $this->actingAs($this->user);

        $response = $this->post(route('schedules.store'), [
            'title' => '資機材一斉点検・整備',
            'category' => 'operation',
            'start_date' => '2027-10-18',
            'end_date' => '2027-10-18',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'location' => '第1倉庫',
            'status' => 'planned',
            'has_announcement' => '1',
            'description' => '関係者一同参列のこと。',
            'staff_id' => $this->staff->id,
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => '資機材一斉点検・整備',
            'category' => 'operation',
            'location' => '第1倉庫',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'has_announcement' => 1,
            'staff_id' => $this->staff->id,
            'created_by' => $this->user->id,
        ]);

        // 未指定・0送信の場合は招集なし (false) で保存されること
        $this->post(route('schedules.store'), [
            'title' => '招集なし内部作業',
            'category' => 'kids_village',
            'start_date' => '2027-10-19',
            'status' => 'planned',
            'has_announcement' => '0',
        ]);

        $this->assertDatabaseHas('schedules', [
            'title' => '招集なし内部作業',
            'category' => 'kids_village',
            'has_announcement' => 0,
        ]);

        $schedule = Schedule::where('title', '資機材一斉点検・整備')->first();
        $this->assertNotNull($schedule);
        $response->assertRedirect(route('schedules.index'));
    }

    /**
     * バリデーションエラーが正しく機能すること（target_yearは不要）
     */
    public function test_validation_rules_for_creating_schedule(): void
    {
        $this->actingAs($this->user);

        $response = $this->from(route('schedules.index'))->post(route('schedules.store'), []);

        $response->assertRedirect(route('schedules.index'));
        $response->assertSessionHasErrors(['title', 'category', 'start_date', 'status']);
        $this->assertFalse(session('errors')->has('target_year'));
    }

    /**
     * 一覧に状態代替表現・場所省略・共有告知テキストのモーダルペイロードが含まれること
     */
    public function test_index_displays_status_indicators_truncated_location_and_share_payload(): void
    {
        $this->actingAs($this->user);

        Schedule::factory()->withAnnouncement()->create([
            'title' => '第1回 幹事会',
            'category' => 'committee',
            'status' => 'in_progress',
            'start_date' => now()->addDays(5)->toDateString(),
            'start_time' => '18:00',
            'end_time' => '20:00',
            'location' => '保土ケ谷宿場町コミュニティセンター3階大会議室',
            'staff_id' => $this->staff->id,
            'description' => '年間スケジュール案の策定',
        ]);

        Schedule::factory()->withoutAnnouncement()->create([
            'title' => '中止になった説明会',
            'category' => 'event',
            'status' => 'cancelled',
            'start_date' => now()->addDays(6)->toDateString(),
            'location' => '第一公園',
        ]);

        $response = $this->get(route('schedules.index'));
        $response->assertStatus(200);

        // 状態凡例とアイコン・行スタイルが出力されること
        $response->assertSee('状態表示:');
        $response->assertSee('🔵');
        $response->assertSee('🟠');
        $response->assertSee('✅');
        $response->assertSee('⛔');
        $response->assertSee('border-l-amber-400 bg-amber-50/40', false);
        $response->assertSee('line-through text-slate-400', false);

        // 場所は15文字超過時に「...」で省略され、title属性に全文が出力されること
        $response->assertSee('保土ケ谷宿場町コミュニティセン...', false);
        $response->assertSee('title="保土ケ谷宿場町コミュニティセンター3階大会議室"', false);
        $response->assertSee('第一公園');

        // 招集ありの予定は招集テキストを含み、招集なしの予定は share_text が null になること
        $response->assertSee('【定例会議開催のお知らせ】');
        $response->assertSee('年間スケジュール案の策定');
        $response->assertSee('"has_announcement":true');
        $response->assertSee('"has_announcement":false,"share_text":null');

        // 一覧テーブル各行の担当列には担当者名のみ表示され、役職の括弧書きは非表示であること
        $html = (string) $response->getContent();
        $this->assertSame(1, preg_match('/<tbody\b[^>]*>(.*?)<\/tbody>/s', $html, $tbodyMatch));
        $tbodyHtml = $tbodyMatch[1];
        $this->assertStringContainsString($this->staff->name, $tbodyHtml);
        $this->assertStringNotContainsString('('.$this->staff->affiliation.')', $tbodyHtml);
    }

    /**
     * スケジュールを更新できること（通常送信およびJSON応答）
     */
    public function test_can_update_schedule(): void
    {
        $this->actingAs($this->user);

        $schedule = Schedule::factory()->create([
            'title' => '変更前タイトル',
            'category' => 'operation',
            'start_date' => '2027-05-01',
            'status' => 'planned',
        ]);

        $response = $this->put(route('schedules.update', $schedule), [
            'title' => '変更後タイトル',
            'category' => 'event',
            'start_date' => '2027-05-05',
            'status' => 'in_progress',
            'has_announcement' => '1',
        ]);

        $response->assertRedirect(route('schedules.index'));

        $this->assertDatabaseHas('schedules', [
            'id' => $schedule->id,
            'title' => '変更後タイトル',
            'category' => 'event',
            'status' => 'in_progress',
            'has_announcement' => 1,
        ]);

        $jsonResponse = $this->putJson(route('schedules.update', $schedule), [
            'title' => 'JSON更新後タイトル',
            'category' => 'committee',
            'start_date' => '2027-05-06',
            'status' => 'completed',
            'has_announcement' => false,
        ]);

        $jsonResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('schedules', [
            'id' => $schedule->id,
            'title' => 'JSON更新後タイトル',
            'category' => 'committee',
            'status' => 'completed',
            'has_announcement' => 0,
        ]);
    }

    /**
     * スケジュールを削除できること
     */
    public function test_can_delete_schedule(): void
    {
        $this->actingAs($this->user);

        $schedule = Schedule::factory()->create([
            'title' => '削除対象予定',
        ]);

        $response = $this->delete(route('schedules.destroy', $schedule));

        $response->assertRedirect(route('schedules.index'));
        $this->assertDatabaseMissing('schedules', [
            'id' => $schedule->id,
        ]);
    }

    /**
     * 運行スケジュール（タイムテーブル連動）はスケジュール管理画面から削除できないこと
     */
    public function test_cannot_delete_linked_timetable_schedule_from_schedules_screen(): void
    {
        $this->actingAs($this->user);

        $timetable = Timetable::factory()->create([
            'name' => '本宮本番運行',
        ]);

        $schedule = Schedule::factory()->create([
            'title' => '本宮本番運行',
            'category' => 'operation',
            'timetable_id' => $timetable->id,
            'start_date' => now()->addDays(7)->toDateString(),
        ]);

        // 一覧画面で削除ボタンではなく「連動中」バッジが表示されていること（削除フォームが存在しないこと）
        $listResponse = $this->get(route('schedules.index'));
        $listResponse->assertStatus(200);
        $listResponse->assertSee('連動中');
        $listResponse->assertDontSee('予定「本宮本番運行」を削除しますか？');

        // DELETE リクエストを送信しても削除が拒否され、エラーメッセージでリダイレクトされること
        $deleteResponse = $this->delete(route('schedules.destroy', $schedule));
        $deleteResponse->assertRedirect(route('schedules.index'));
        $deleteResponse->assertSessionHas('error');

        // DB 上で schedule も timetable も削除されずに残っていること
        $this->assertDatabaseHas('schedules', [
            'id' => $schedule->id,
        ]);
        $this->assertDatabaseHas('timetables', [
            'id' => $timetable->id,
        ]);
    }

    /**
     * スケジュール一覧に3種モーダルDOMとスケジュール用JSが厳格なCSPの下で描画されること（子レコードあり）
     */
    public function test_index_renders_modals_and_vite_script_with_strict_csp(): void
    {
        Schedule::factory()->create([
            'title' => 'CSP検証用スケジュール',
            'category' => 'committee',
            'status' => 'planned',
            'start_date' => now()->addDays(3)->toDateString(),
            'location' => 'コミュニティルーム',
            'staff_id' => $this->staff->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('schedules.index'));
        $response->assertStatus(200);

        $response->assertSee('id="modal-schedule-form"', false);
        $response->assertSee('id="modal-schedule-detail"', false);
        $response->assertSee('id="modal-schedule-share"', false);
        $response->assertSee('data-action="open-new-event-modal"', false);
        $response->assertSee('btn-view-schedule', false);
        $response->assertDontSee('btn-share-schedule', false);
        $response->assertSee('btn-edit-schedule', false);
        $response->assertSee('name="has_announcement"', false);
        $response->assertSee('id="detailOpenShareBtn"', false);
        $response->assertSee(route('schedules.store'), false);

        $html = (string) $response->getContent();
        $this->assertMatchesRegularExpression('/schedules(?:-[a-zA-Z0-9_-]+)?\.js/', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);
    }

    /**
     * 追加カテゴリ（新聞・ござ市・イベント）の登録・更新・絞り込みとモーダルレイアウト（折り返し防止）を検証する
     */
    public function test_new_categories_crud_filter_and_modal_nowrap_layouts(): void
    {
        $this->actingAs($this->user);

        foreach ([
            ['category' => 'newspaper', 'title' => '宿場まつり新聞入稿', 'start_date' => '2027-08-18'],
            ['category' => 'goza', 'title' => 'ござ市出店者受付開始', 'start_date' => '2027-08-20'],
            ['category' => 'event', 'title' => 'ステージ企画リハーサル', 'start_date' => '2027-09-10'],
            ['category' => 'kids_village', 'title' => 'キッズ村遊具事前点検', 'start_date' => '2027-09-12'],
        ] as $item) {
            $storeResponse = $this->post(route('schedules.store'), [
                'title' => $item['title'],
                'category' => $item['category'],
                'start_date' => $item['start_date'],
                'status' => 'planned',
                'has_announcement' => '0',
            ]);
            $storeResponse->assertRedirect(route('schedules.index'));
            $this->assertDatabaseHas('schedules', [
                'title' => $item['title'],
                'category' => $item['category'],
            ]);
        }

        $newspaperSchedule = Schedule::where('category', 'newspaper')->firstOrFail();
        $updateResponse = $this->putJson(route('schedules.update', $newspaperSchedule), [
            'title' => '宿場まつり新聞校正完了',
            'category' => 'goza',
            'start_date' => '2027-08-19',
            'status' => 'in_progress',
            'has_announcement' => true,
        ]);
        $updateResponse->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseHas('schedules', [
            'id' => $newspaperSchedule->id,
            'title' => '宿場まつり新聞校正完了',
            'category' => 'goza',
        ]);

        // 区分フィルタ（event のみ表示、他は hidden）
        $filterResponse = $this->get(route('schedules.index', ['category' => 'event']));
        $filterResponse->assertStatus(200);
        $filterResponse->assertSee('ステージ企画リハーサル');
        $filterResponse->assertSee('schedule-category-event border-l-4 border-l-blue-400 hover:bg-slate-50/70 transition ', false);
        $filterResponse->assertSee('schedule-category-goza border-l-4 border-l-amber-400 bg-amber-50/40 hover:bg-slate-50/70 transition hidden', false);

        // 登録・編集モーダル & 詳細モーダルのレイアウト要件確認
        $pageResponse = $this->get(route('schedules.index'));
        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('max-w-2xl', false);
        $pageResponse->assertSee('grid-cols-2 sm:grid-cols-4 gap-2', false);
        $pageResponse->assertSee('value="newspaper" data-icon="📰"', false);
        $pageResponse->assertSee('value="goza" data-icon="⛺"', false);
        $pageResponse->assertSee('value="event" data-icon="🎉"', false);
        $pageResponse->assertSee('value="kids_village" data-icon="🎈"', false);
        $pageResponse->assertDontSee('value="other"', false);
        $pageResponse->assertSee('<dl class="bg-slate-50 rounded-xl border border-slate-200/80 divide-y divide-slate-200/70">', false);
        $pageResponse->assertSee('id="detailFormattedDatetime" class="text-xs font-bold text-slate-900 font-mono sm:whitespace-nowrap"', false);
        $pageResponse->assertSee('id="detailAssigneeName" class="text-xs font-bold text-slate-900 whitespace-nowrap"', false);

        // 削除された「募集」(briefing) および「その他」(other) はバリデーションエラーになること
        foreach (['briefing', 'other'] as $invalidCat) {
            $invalidCategoryResponse = $this->from(route('schedules.index'))->post(route('schedules.store'), [
                'title' => '無効カテゴリ予定',
                'category' => $invalidCat,
                'start_date' => '2027-08-25',
                'status' => 'planned',
            ]);
            $invalidCategoryResponse->assertRedirect(route('schedules.index'));
            $invalidCategoryResponse->assertSessionHasErrors(['category']);
        }
    }
}
