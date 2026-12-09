<?php

namespace Tests\Feature;

use App\Models\Schedule;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);
    }

    /**
     * 未ログインユーザーはカレンダーにアクセスできずログイン画面へリダイレクトされること
     */
    public function test_calendar_requires_authentication(): void
    {
        $response = $this->get(route('calendar.index'));
        $response->assertRedirect(route('login'));
    }

    /**
     * カレンダー画面が表示され、予定・会議・本番運行日が表示されること
     */
    public function test_calendar_displays_monthly_grid_and_events(): void
    {
        $this->actingAs($this->user);

        // 1. 協議予定（告知なし）
        Schedule::factory()->withoutAnnouncement()->create([
            'title' => '警察署協議（4月）',
            'category' => 'permit',
            'start_date' => '2026-04-15',
        ]);

        // 2. 会議（主催未定・告知あり）
        Schedule::factory()->asMeeting()->create([
            'title' => '第1回幹事会（4月）',
            'category' => 'committee',
            'start_date' => '2026-04-20',
            'start_time' => '18:00',
            'staff_id' => null,
        ]);

        // 2b. カテゴリ（新聞・ござ市・イベント・キッズ村）
        Schedule::factory()->withoutAnnouncement()->create([
            'title' => '宿場新聞原稿締切',
            'category' => 'newspaper',
            'start_date' => '2026-04-21',
        ]);
        Schedule::factory()->withoutAnnouncement()->create([
            'title' => 'ござ市会場割振打合せ',
            'category' => 'goza',
            'start_date' => '2026-04-22',
        ]);
        Schedule::factory()->withoutAnnouncement()->create([
            'title' => 'ステージ企画顔合わせ',
            'category' => 'event',
            'start_date' => '2026-04-23',
        ]);
        Schedule::factory()->withoutAnnouncement()->create([
            'title' => 'キッズ村遊具設営計画',
            'category' => 'kids_village',
            'start_date' => '2026-04-24',
        ]);

        // 3. 運行日予定（通常スケジュールとしてカレンダーへ登録）
        Schedule::factory()->withoutAnnouncement()->create([
            'title' => '本祭1日目 運行',
            'category' => 'operation',
            'start_date' => '2026-04-25',
            'end_date' => '2026-04-25',
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
        ]);

        // 未結合の Timetable レコード自体はカレンダーへ二重表示されないこと
        Timetable::factory()->create([
            'name' => '未登録タイムテーブル直接表示テスト',
            'target_date' => '2026-04-26',
        ]);

        $response = $this->get(route('calendar.index', [
            'year' => 2026,
            'month' => 4,
        ]));

        $response->assertStatus(200);

        // カテゴリ表示（7区分・新名称のみ表示され、廃止区分は表示されない）
        $response->assertSee('行政');
        $response->assertSee('運行');
        $response->assertSee('ござ市');
        $response->assertSee('新聞');
        $response->assertSee('イベント');
        $response->assertSee('キッズ村');
        $response->assertSee('定例会議');
        $response->assertDontSee('>準備作業<', false);
        $response->assertDontSee('>その他<', false);
        $response->assertDontSee('value="other"', false);
        $response->assertDontSee('>募集<', false);
        $response->assertDontSee('value="briefing"', false);
        $response->assertDontSee('会議・打ち合わせ');
        $response->assertDontSee('会議・打合せ');
        $response->assertDontSee('申請・協議');
        $response->assertDontSee('募集・説明会');
        $response->assertDontSee('運行・設営');

        // カレンダーグリッド内に予定・会議・運行日がタイトルのみで表示されること
        $response->assertSee('警察署協議（4月）');
        $response->assertSee('第1回幹事会（4月）');
        $response->assertSee('宿場新聞原稿締切');
        $response->assertSee('ござ市会場割振打合せ');
        $response->assertSee('ステージ企画顔合わせ');
        $response->assertSee('キッズ村遊具設営計画');
        $response->assertSee('本祭1日目 運行');
        $response->assertDontSee('data-event-source="timetable"', false);
        $response->assertSee('全体LINE招集用テキスト');
        $response->assertDontSee('全体LINE告知用テキスト');
        // セル上に「主催未定」ピル等は表示せず、詳細モーダル用JSONのみ保持すること
        $response->assertDontSee('>主催未定<', false);
        $response->assertSee('id="modal-schedule-form"', false);
        $response->assertSee('data-action="edit-calendar-schedule"', false);
        $response->assertSee('"has_announcement":true');
        $response->assertSee('"has_announcement":false,"share_text":null');
        $response->assertSee('"has_unassigned_host":true');
    }

    /**
     * カテゴリやキーワードでカレンダー内イベントを絞り込めること
     */
    public function test_calendar_filters_by_category_and_search(): void
    {
        $this->actingAs($this->user);

        Schedule::factory()->create([
            'title' => 'ござ市出店者説明会',
            'category' => 'goza',
            'start_date' => '2026-04-10',
        ]);

        Schedule::factory()->create([
            'title' => '交通管理者現地視察',
            'category' => 'permit',
            'start_date' => '2026-04-12',
        ]);

        Schedule::factory()->create([
            'title' => '本祭1日目 運行',
            'category' => 'operation',
            'start_date' => '2026-04-25',
            'end_date' => '2026-04-25',
        ]);

        // カテゴリ絞り込み（gozaのみ：operation予定は非表示）
        $catResponse = $this->get(route('calendar.index', [
            'year' => 2026,
            'month' => 4,
            'category' => 'goza',
        ]));
        $catResponse->assertStatus(200);
        $catResponse->assertSee('ござ市出店者説明会');
        $catResponse->assertDontSee('交通管理者現地視察');
        $catResponse->assertDontSee('本祭1日目 運行');

        // カテゴリ絞り込み（operation：カレンダー登録済みの運行日予定のみ表示）
        $opResponse = $this->get(route('calendar.index', [
            'year' => 2026,
            'month' => 4,
            'category' => 'operation',
        ]));
        $opResponse->assertStatus(200);
        $opResponse->assertSee('data-event-source="schedule"', false);
        $opResponse->assertSee('本祭1日目 運行');
        $opResponse->assertDontSee('ござ市出店者説明会');

        // キーワード検索（「視察」のみ）
        $searchResponse = $this->get(route('calendar.index', [
            'year' => 2026,
            'month' => 4,
            'search' => '視察',
        ]));
        $searchResponse->assertStatus(200);
        $searchResponse->assertDontSee('ござ市出店者説明会');
        $searchResponse->assertSee('交通管理者現地視察');
    }

    /**
     * 複数日期間スケジュールが日付を貫くスパンバー（タイトルのみ表示）として描画され、厳格なCSPに準拠すること
     */
    public function test_calendar_renders_multi_day_period_as_spanning_bars_with_title_only_and_strict_csp(): void
    {
        $this->actingAs($this->user);

        // 1. 週内完結の期間（2026-04-06 月 〜 2026-04-08 水 → 第2週 col-start-2 col-span-3）
        Schedule::factory()->create([
            'title' => '週内期間イベントA',
            'category' => 'newspaper',
            'start_date' => '2026-04-06',
            'end_date' => '2026-04-08',
            'location' => 'テスト会場非表示',
        ]);

        // 2. 週またぎの期間（2026-04-09 木 〜 2026-04-14 火 → 第2週 col-start-5 col-span-3, 第3週 col-start-1 col-span-3）
        Schedule::factory()->create([
            'title' => '週またぎ期間イベントB',
            'category' => 'goza',
            'start_date' => '2026-04-09',
            'end_date' => '2026-04-14',
        ]);

        // 3. 第2週で上記1・2と重なる期間（2026-04-07 火 〜 2026-04-10 金 → 別レーンに配置されること）
        Schedule::factory()->create([
            'title' => '重複レーンイベントC',
            'category' => 'event',
            'start_date' => '2026-04-07',
            'end_date' => '2026-04-10',
        ]);

        $response = $this->get(route('calendar.index', [
            'year' => 2026,
            'month' => 4,
        ]));
        $response->assertStatus(200);

        $html = (string) $response->getContent();

        // 1. 週内期間イベントAは第2週のバー1本のみ描画され、3日分重複出力されないこと
        $this->assertSame(1, preg_match_all('/>\s*週内期間イベントA\s*</u', $html));
        $response->assertSee('calendar-span-bar event-pill row-start-1 col-start-2 col-span-3 rounded-l-md ml-1 border-l rounded-r-md mr-1 border-r', false);

        // 2. 週またぎ期間イベントBは第2週（右端継続 rounded-r-none）と第3週（左端継続 rounded-l-none）に描画されること
        $this->assertSame(2, preg_match_all('/>\s*週またぎ期間イベントB\s*</u', $html));
        $response->assertSee('calendar-span-bar event-pill row-start-1 col-start-5 col-span-3 rounded-l-md ml-1 border-l rounded-r-none mr-0 border-r-0', false);
        $response->assertSee('calendar-span-bar event-pill row-start-1 col-start-1 col-span-3 rounded-l-none ml-0 border-l-0 rounded-r-md mr-1 border-r', false);

        // 3. 重複する期間イベントCが別レーン（col-start-3 col-span-4）として描画されること
        $response->assertSee('calendar-span-bar event-pill row-start-1 col-start-3 col-span-4 rounded-l-md ml-1 border-l rounded-r-md mr-1 border-r', false);
        $this->assertGreaterThanOrEqual(3, substr_count($html, 'class="calendar-span-lane grid grid-cols-7 items-center"'));

        // 4. セル上に場所ラベル（📍 テスト会場非表示）等が出力されずタイトルのみ表示であること
        $response->assertDontSee('📍 テスト会場非表示');

        // 5. 厳格なCSP検証（インライン style= および nonce/src のない <script> 不在）
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);
    }

    /**
     * 月送りリンクが正しく生成されていること
     */
    public function test_calendar_month_navigation_links(): void
    {
        $this->actingAs($this->user);

        $response = $this->get(route('calendar.index', [
            'year' => 2026,
            'month' => 5,
        ]));

        $response->assertStatus(200);
        $response->assertSee('2026年 5月');
        $response->assertSee('4月');
        $response->assertSee('6月');
    }
}
