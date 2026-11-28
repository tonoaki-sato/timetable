<?php

namespace Tests\Feature;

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
     * セレクタの選択肢が「開催予定・運行中（昇順）」と「運行完了（アーカイブ・降順）」のoptgroupに分離され、グローバルヘッダーには運行完了が混入しないこと
     */
    public function test_selector_groups_draft_and_active_timetables_chronologically_and_separates_completed_as_archive(): void
    {
        $this->actingAs($this->operator);

        $d1 = Timetable::factory()->create([
            'name' => '事前準備日',
            'target_date' => '2026-10-10',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'status' => 'draft',
        ]);

        $d2 = Timetable::factory()->create([
            'name' => '本祭1日目',
            'target_date' => '2026-10-11',
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
            'status' => 'active',
        ]);

        $d3 = Timetable::factory()->create([
            'name' => '本祭2日目',
            'target_date' => '2026-10-12',
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
            'status' => 'draft',
        ]);

        Timetable::factory()->create([
            'name' => '前月プレイベント',
            'target_date' => '2026-09-15',
            'start_time' => '10:00:00',
            'end_time' => '16:00:00',
            'status' => 'completed',
        ]);

        $response = $this->get(route('timetables.staff-timeline', $d2));
        $response->assertOk();

        $content = $response->getContent();

        // 左サイドバーナビゲーション内には運行完了が含まれないこと
        $sidebarStart = strpos($content, '<aside id="app-sidebar"');
        $sidebarEnd = strpos($content, '</aside>');
        $this->assertNotFalse($sidebarStart);
        $this->assertNotFalse($sidebarEnd);
        $sidebarHtml = substr($content, $sidebarStart, $sidebarEnd - $sidebarStart);
        $this->assertStringNotContainsString('前月プレイベント', $sidebarHtml);

        // 上部コンテキストバーの運行日セレクタ内は optgroup で分離され、未完了は昇順、完了はアーカイブグループに並ぶこと
        $selectStart = strpos($content, '<select id="global-timetable-select"');
        $this->assertNotFalse($selectStart);
        $selectEnd = strpos($content, '</select>', $selectStart);
        $this->assertNotFalse($selectEnd);
        $selectHtml = substr($content, $selectStart, $selectEnd - $selectStart);

        $posActiveGroup = strpos($selectHtml, '<optgroup label="開催予定・運行中">');
        $posArchiveGroup = strpos($selectHtml, '<optgroup label="運行完了（アーカイブ）">');
        $this->assertNotFalse($posActiveGroup);
        $this->assertNotFalse($posArchiveGroup);
        $this->assertTrue($posActiveGroup < $posArchiveGroup);

        $posD1 = strpos($selectHtml, '事前準備日');
        $posD2 = strpos($selectHtml, '本祭1日目');
        $posD3 = strpos($selectHtml, '本祭2日目');
        $posCompleted = strpos($selectHtml, '2026/09/15 前月プレイベント (運行完了)');

        $this->assertNotFalse($posD1);
        $this->assertNotFalse($posD2);
        $this->assertNotFalse($posD3);
        $this->assertNotFalse($posCompleted);
        $this->assertTrue($posD1 < $posD2, '事前準備日は本祭1日目より前に表示されること');
        $this->assertTrue($posD2 < $posD3, '本祭1日目は本祭2日目より前に表示されること');
        $this->assertTrue($posArchiveGroup < $posCompleted, '運行完了はアーカイブoptgroup内に表示されること');

        // 厳格なCSP検証
        $this->assertStringNotContainsString('style="', $content);
        $this->assertStringNotContainsString('onclick="', $content);
    }

    /**
     * 未指定アクセス時（マトリクスや各種リダイレクト）は現在日時に最も近い運行情報がデフォルト選択されること
     */
    public function test_default_resolution_picks_closest_timetable_when_no_id_specified(): void
    {
        $this->actingAs($this->operator);

        $d1 = Timetable::factory()->create([
            'name' => '事前準備日',
            'target_date' => '2026-10-10',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'status' => 'draft',
        ]);

        $d2 = Timetable::factory()->create([
            'name' => '本祭1日目',
            'target_date' => '2026-10-11',
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
            'status' => 'active',
        ]);

        $d3 = Timetable::factory()->create([
            'name' => '本祭2日目',
            'target_date' => '2026-10-12',
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
            'status' => 'draft',
        ]);

        TimetableLane::factory()->create(['timetable_id' => $d2->id]);

        // 現在日時を本祭1日目（2026-10-11 11:00:00）に固定
        Carbon::setTestNow('2026-10-11 11:00:00');

        // 1. /timetable （マトリクス）: 指定なしでアクセスすると本祭1日目がデフォルト表示される
        $matrixResponse = $this->get(route('timetable.index'));
        $matrixResponse->assertOk();
        $matrixResponse->assertSee('本祭1日目 進行表');

        // 2. /logistics-timeline
        $logisticsTimelineResponse = $this->get(route('logistics-timeline.index'));
        $logisticsTimelineResponse->assertRedirect(route('timetables.logistics-timeline', $d2));

        // 3. /timetable-lanes
        $lanesResponse = $this->get(route('timetable-lanes.index'));
        $lanesResponse->assertRedirect(route('timetables.lanes.index', $d2));

        // 4. /timetable-tasks
        $tasksResponse = $this->get(route('timetable-tasks.index'));
        $tasksResponse->assertRedirect(route('timetables.tasks.index', $d2));

        // 5. /assignments
        $assignmentsResponse = $this->get(route('assignments.index'));
        $assignmentsResponse->assertRedirect(route('timetables.assignments', $d2));

        // 6. /logistics
        $logisticsResponse = $this->get(route('logistics.index'));
        $logisticsResponse->assertRedirect(route('timetables.logistics.index', $d2));
    }

    /**
     * 運行中（active）がない場合でも、準備中（draft）の中で現在日時に最も近い運行情報が解決されること
     */
    public function test_default_resolution_picks_closest_draft_when_no_active_timetable_exists(): void
    {
        $d1 = Timetable::factory()->create([
            'name' => '昨日実施の準備日',
            'target_date' => '2026-10-10',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'status' => 'draft',
        ]);

        $d2 = Timetable::factory()->create([
            'name' => '4日後実施の本祭',
            'target_date' => '2026-10-15',
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
            'status' => 'draft',
        ]);

        Timetable::factory()->create([
            'name' => '前月完了イベント',
            'target_date' => '2026-09-01',
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
            'status' => 'completed',
        ]);

        /** @var TimetableRepositoryInterface $repo */
        $repo = app(TimetableRepositoryInterface::class);

        // 2026-10-11 12:00（昨日終わったd1までの距離は19時間、4日後のd2までは約92時間）
        Carbon::setTestNow('2026-10-11 12:00:00');
        $resolved = $repo->findFirstActiveOrEarliest();
        $this->assertNotNull($resolved);
        $this->assertSame($d1->id, $resolved->id);

        // 2026-10-14 12:00（明日のd2までの距離は20時間、4日前のd1までは約91時間）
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
        $this->actingAs($this->operator);

        Timetable::factory()->create([
            'name' => '近未来運行日',
            'target_date' => '2026-10-15',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'status' => 'draft',
        ]);

        $completed = Timetable::factory()->create([
            'name' => '完了した過去まつり',
            'target_date' => '2026-08-01',
            'start_time' => '10:00:00',
            'end_time' => '16:00:00',
            'status' => 'completed',
        ]);

        $response = $this->get(route('timetables.show', $completed));
        $response->assertOk();

        $response->assertSee('運行完了済みの記録（アーカイブ）を表示中');
        $response->assertSee('2026/08/01 完了した過去まつり (運行完了)');
        $response->assertSee('近未来運行日');

        $content = $response->getContent();
        $selectStart = strpos($content, '<select id="global-timetable-select"');
        $this->assertNotFalse($selectStart);
        $selectEnd = strpos($content, '</select>', $selectStart);
        $this->assertNotFalse($selectEnd);
        $selectHtml = substr($content, $selectStart, $selectEnd - $selectStart);

        $this->assertStringContainsString('selected', $selectHtml);
        $this->assertStringNotContainsString('disabled', $selectHtml);
    }
}
