<?php

namespace Tests\Feature;

use App\Enums\Goza\FestivalEditionStatus;
use App\Models\FestivalEdition;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\User;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableSelectorDefaultTest extends TestCase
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

    protected function tearDown(): void
    {
        Carbon::setTestNow(null);
        parent::tearDown();
    }

    /**
     * ヘッダーから運行日プルダウンが廃止され、画面内スイッチャー（#timetable-day-switcher）に選択中回次の運行日のみが昇順表示されること
     */
    public function test_selector_groups_draft_and_active_timetables_chronologically_and_separates_completed_as_archive(): void
    {
        Carbon::setTestNow('2026-10-10 08:00:00');
        $this->actingAs($this->operator);

        $edition2026 = FestivalEdition::factory()->create([
            'year' => 2026,
            'edition_number' => 34,
            'name' => '第34回 2026',
            'status' => FestivalEditionStatus::Active->value,
        ]);
        $edition2027 = FestivalEdition::factory()->create([
            'year' => 2027,
            'edition_number' => 35,
            'name' => '第35回 2027',
            'status' => FestivalEditionStatus::Planning->value,
        ]);

        $d1 = Timetable::factory()->create([
            'festival_edition_id' => $edition2026->id,
            'name' => '事前準備日',
            'target_date' => '2026-10-10',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
        ]);

        $d2 = Timetable::factory()->create([
            'festival_edition_id' => $edition2026->id,
            'name' => '本祭1日目',
            'target_date' => '2026-10-11',
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
        ]);

        $d3 = Timetable::factory()->create([
            'festival_edition_id' => $edition2026->id,
            'name' => '本祭2日目',
            'target_date' => '2026-10-12',
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
        ]);

        Timetable::factory()->create([
            'festival_edition_id' => $edition2026->id,
            'name' => '前月プレイベント',
            'target_date' => '2026-09-15',
            'start_time' => '10:00:00',
            'end_time' => '16:00:00',
        ]);

        // 別回次の運行日（画面内スイッチャーに混入してはならない）
        Timetable::factory()->create([
            'festival_edition_id' => $edition2027->id,
            'name' => '他年度テスト運行日',
            'target_date' => '2027-10-10',
            'start_time' => '08:00:00',
            'end_time' => '18:00:00',
        ]);

        $response = $this->get(route('timetables.tasks.index', $d2));
        $response->assertOk();

        $content = $response->getContent();

        // ヘッダーに運行日プルダウンは存在せず、回次セレクトのみが存在すること
        $response->assertDontSee('id="global-timetable-select"', false);
        $response->assertSee('id="global-edition-select"', false);

        // 左サイドバーナビゲーション内には現在選択中の1件のみがリンクされ、他日・過去プレイベントは出ないこと
        $sidebarStart = strpos($content, '<aside id="app-sidebar"');
        $sidebarEnd = strpos($content, '</aside>');
        $this->assertNotFalse($sidebarStart);
        $this->assertNotFalse($sidebarEnd);
        $sidebarHtml = substr($content, $sidebarStart, $sidebarEnd - $sidebarStart);
        $this->assertStringNotContainsString('前月プレイベント', $sidebarHtml);
        $this->assertStringNotContainsString('他年度テスト運行日', $sidebarHtml);

        // 運行日コンテキストバーの #timetable-day-switcher 内に選択中回次の全日程が日付昇順で表示され、他年度は混入しないこと
        $switcherStart = strpos($content, 'id="timetable-day-switcher"');
        $this->assertNotFalse($switcherStart);
        $switcherEnd = strpos($content, '</nav>', $switcherStart);
        $this->assertNotFalse($switcherEnd);
        $switcherHtml = substr($content, $switcherStart, $switcherEnd - $switcherStart);

        $this->assertStringNotContainsString('他年度テスト運行日', $switcherHtml);

        $posCompleted = strpos($switcherHtml, '09/15 前月プレイベント');
        $posD1 = strpos($switcherHtml, '10/10 事前準備日');
        $posD2 = strpos($switcherHtml, '10/11 本祭1日目');
        $posD3 = strpos($switcherHtml, '10/12 本祭2日目');

        $this->assertNotFalse($posCompleted);
        $this->assertNotFalse($posD1);
        $this->assertNotFalse($posD2);
        $this->assertNotFalse($posD3);
        $this->assertTrue($posCompleted < $posD1);
        $this->assertTrue($posD1 < $posD2, '事前準備日は本祭1日目より前に表示されること');
        $this->assertTrue($posD2 < $posD3, '本祭1日目は本祭2日目より前に表示されること');

        // 5件以上の場合は select に自動フォールバックすること
        Timetable::factory()->create([
            'festival_edition_id' => $edition2026->id,
            'name' => '事後撤収日',
            'target_date' => '2026-10-13',
        ]);
        $fiveDaysRes = $this->get(route('timetables.tasks.index', $d2));
        $fiveDaysRes->assertOk()->assertSee('id="timetable-day-switcher-select"', false);

        // 厳格なCSP検証
        $this->assertStringNotContainsString('style="', $content);
        $this->assertStringNotContainsString('onclick="', $content);
    }

    /**
     * 未指定アクセス時（マトリクスや各種リダイレクト）は現在日時に最も近い運行情報がデフォルト選択されること
     */
    public function test_default_resolution_picks_closest_timetable_when_no_id_specified(): void
    {
        // 現在日時を本祭1日目（2026-10-11 11:00:00）に固定
        Carbon::setTestNow('2026-10-11 11:00:00');
        $this->actingAs($this->operator);

        $d1 = Timetable::factory()->create([
            'name' => '事前準備日',
            'target_date' => '2026-10-10',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
        ]);

        $d2 = Timetable::factory()->create([
            'name' => '本祭1日目',
            'target_date' => '2026-10-11',
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
        ]);

        $d3 = Timetable::factory()->create([
            'name' => '本祭2日目',
            'target_date' => '2026-10-12',
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
        ]);

        TimetableLane::factory()->create(['timetable_id' => $d2->id]);

        // 1. /timetable （マトリクス）: 指定なしでアクセスすると本祭1日目がデフォルト表示される
        $matrixResponse = $this->get(route('timetable.index'));
        $matrixResponse->assertOk();
        $matrixResponse->assertSee('本祭1日目 進行表');

        // 2. /timetable-lanes
        $lanesResponse = $this->get(route('timetable-lanes.index'));
        $lanesResponse->assertRedirect(route('timetables.lanes.index', $d2));

        // 3. /timetable-tasks
        $tasksResponse = $this->get(route('timetable-tasks.index'));
        $tasksResponse->assertRedirect(route('timetables.tasks.index', $d2));

        // 4. /assignments
        $assignmentsResponse = $this->get(route('assignments.index'));
        $assignmentsResponse->assertRedirect(route('timetables.assignments', $d2));

        // 5. /logistics & /logistics/timeline (開催回次スコープで 200 OK)
        $this->get(route('logistics.index'))->assertOk();
        $this->get(route('logistics.timeline'))->assertOk();
        $this->get(route('logistics.lookup'))->assertOk();
    }

    /**
     * 運行中（active）がない場合でも、準備中（draft）の中で現在日時に最も近い運行情報が解決されること
     */
    public function test_default_resolution_picks_closest_draft_when_no_active_timetable_exists(): void
    {
        Carbon::setTestNow('2026-10-11 12:00:00');

        $d1 = Timetable::factory()->create([
            'name' => '明日実施の準備日',
            'target_date' => '2026-10-12',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
        ]);

        $d2 = Timetable::factory()->create([
            'name' => '4日後実施の本祭',
            'target_date' => '2026-10-15',
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
        ]);

        Timetable::factory()->create([
            'name' => '前月完了イベント',
            'target_date' => '2026-09-01',
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
        ]);

        /** @var TimetableRepositoryInterface $repo */
        $repo = app(TimetableRepositoryInterface::class);

        // 2026-10-11 12:00（明日のd1までの距離は21時間、4日後のd2までは約92時間）
        $resolved = $repo->findFirstActiveOrEarliest();
        $this->assertNotNull($resolved);
        $this->assertSame($d1->id, $resolved->id);

        // 2026-10-14 12:00（d1は過去日＝完了となり、明日のd2が解決される）
        Carbon::setTestNow('2026-10-14 12:00:00');
        $resolved2 = $repo->findFirstActiveOrEarliest();
        $this->assertNotNull($resolved2);
        $this->assertSame($d2->id, $resolved2->id);
    }

    /**
     * 過去の運行完了の運行情報画面を閲覧している場合、アーカイブ閲覧バナーと切り替え可能なアーカイブ選択肢が表示されること
     */
    public function test_viewing_completed_timetable_displays_archive_banner_and_selectable_completed_option(): void
    {
        Carbon::setTestNow('2026-10-10 10:00:00');
        $this->actingAs($this->operator);

        $edition = FestivalEdition::factory()->create([
            'year' => 2026,
            'status' => FestivalEditionStatus::Active->value,
        ]);

        Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'name' => '近未来運行日',
            'target_date' => '2026-10-15',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
        ]);

        $completed = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'name' => '完了した過去まつり',
            'target_date' => '2026-08-01',
            'start_time' => '10:00:00',
            'end_time' => '16:00:00',
        ]);

        $response = $this->get(route('timetables.show', $completed));
        $response->assertOk();

        $response->assertSee('運行完了済みの記録（アーカイブ）を表示中');
        $response->assertSee('08/01 完了した過去まつり');
        $response->assertSee('10/15 近未来運行日');

        $content = $response->getContent();
        $switcherStart = strpos($content, 'id="timetable-day-switcher"');
        $this->assertNotFalse($switcherStart);
        $switcherEnd = strpos($content, '</nav>', $switcherStart);
        $this->assertNotFalse($switcherEnd);
        $switcherHtml = substr($content, $switcherStart, $switcherEnd - $switcherStart);

        $this->assertStringContainsString('aria-current="true"', $switcherHtml);
        $this->assertStringContainsString(route('timetables.show', $completed), $switcherHtml);
        $this->assertStringContainsString(route('timetables.show', Timetable::where('name', '近未来運行日')->firstOrFail()), $switcherHtml);
    }

    /**
     * クエリなし /timetable アクセス時にセッションコンテキストの運行日が反映されること
     */
    public function test_matrix_without_query_respects_workspace_context_session(): void
    {
        Carbon::setTestNow('2026-10-10 09:00:00');
        $this->actingAs($this->operator);

        $edition2026 = FestivalEdition::factory()->create([
            'year' => 2026,
            'status' => FestivalEditionStatus::Active->value,
        ]);
        $day1 = Timetable::factory()->create([
            'festival_edition_id' => $edition2026->id,
            'name' => '2026 1日目',
            'target_date' => '2026-10-10',
        ]);
        $day2 = Timetable::factory()->create([
            'festival_edition_id' => $edition2026->id,
            'name' => '2026 2日目',
            'target_date' => '2026-10-11',
        ]);

        $res = $this->withSession([
            'workspace.festival_edition_id' => $edition2026->id,
            'workspace.timetable_id' => $day2->id,
        ])->get(route('timetable.index'));

        $res->assertOk();
        $res->assertSee('2026 2日目 進行表');
        $res->assertDontSee('2026 1日目 進行表');
    }
}
