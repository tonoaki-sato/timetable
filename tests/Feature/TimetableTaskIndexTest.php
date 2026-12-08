<?php

namespace Tests\Feature;

use App\Enums\LaneType;
use App\Models\Lane;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableTaskIndexTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private Timetable $timetable;

    private TimetableLane $lane;

    private TimetableTask $task;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        $this->timetable = Timetable::factory()->create([
            'name' => '1日目 本祭運行',
            'target_date' => '2026-10-17',
            'start_time' => '08:00:00',
            'end_time' => '18:00:00',
            'status' => 'active',
            'description' => 'パレード及びメインステージ周辺の運行計画',
        ]);

        $masterLane = Lane::factory()->create([
            'name' => '警備班',
        ]);
        $this->lane = TimetableLane::factory()->create([
            'timetable_id' => $this->timetable->id,
            'lane_id' => $masterLane->id,
        ]);

        $this->task = TimetableTask::factory()->create([
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $this->lane->id,
            'title' => '交差点誘導',
            'location' => '北側交差点',
            'content' => '北側交差点での歩行者誘導および迂回案内',
            'start_time' => '08:30:00',
            'end_time' => '12:00:00',
            'required_people_count' => 2,
            'is_at_least' => true,
            'is_critical' => true,
        ]);
    }

    /**
     * タスク管理画面が単一5列テーブル・サマリーバー・フィルタバー・モーダル・Viteスクリプトで正常に描画されること
     */
    public function test_tasks_index_view_renders_single_table_filters_and_modals(): void
    {
        $childMaster = Lane::factory()->create(['name' => '北交差点担当', 'lane_type' => LaneType::TimeSlot->value]);
        $childLane = TimetableLane::factory()->create([
            'timetable_id' => $this->timetable->id,
            'lane_id' => $childMaster->id,
            'parent_timetable_lane_id' => $this->lane->id,
        ]);
        TimetableTask::factory()->create([
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $childLane->id,
            'title' => '看板設置',
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'required_people_count' => 1,
            'is_at_least' => false,
        ]);

        $this->actingAs($this->operator);

        $response = $this->get(route('timetables.tasks.index', $this->timetable));

        $response->assertStatus(200);

        // ヘッダー・サマリー・フィルタ
        $response->assertSee('タスク管理');
        $response->assertSee('共通タスク一括');
        $response->assertSee('タスク追加');
        $response->assertSee(route('timetables.assignments', $this->timetable));
        $response->assertSee('id="task-filter-search"', false);
        $response->assertSee('id="task-filter-lane"', false);
        $response->assertSee('id="task-sort-toggle"', false);

        // 5列テーブルヘッダー
        $response->assertSee('時間帯');
        $response->assertSee('担当班');
        $response->assertSee('タスク名・場所・作業内容');
        $response->assertSee('必要人員');
        $response->assertSee('操作');

        // 削除済み概念（人員充足/不足/状態/アサイン管理）が含まれないこと
        $response->assertDontSee('(充足)');
        $response->assertDontSee('(不足');
        $response->assertDontSee('人員管理');

        // タスク行・アンカーID・必要人員（〇〇名以上含む）・編集/削除ボタン
        $response->assertSee('id="task-'.$this->task->id.'"', false);
        $response->assertSee('交差点誘導');
        $response->assertSee('北側交差点での歩行者誘導および迂回案内');
        $response->assertSee('2名以上');
        $response->assertSee('看板設置');
        $response->assertSee('1名');
        $response->assertSee('js-open-task-detail', false);
        $response->assertSee('js-open-task-edit', false);
        $response->assertSee('編集');
        $response->assertSee('削除');

        // 3モーダルDOM + @vite スクリプト + Strict CSP
        $response->assertSee('id="task-form-modal"', false);
        $response->assertSee('id="task-detail-modal"', false);
        $response->assertSee('id="common-create-modal"', false);
        $response->assertSee('timetable-task-modal', false);

        $html = (string) $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);
    }

    /**
     * デフォルトで全タスクが時系列順に表示されること
     */
    public function test_tasks_are_ordered_chronologically(): void
    {
        $this->actingAs($this->operator);

        $masterA = Lane::factory()->create(['name' => '衛生班', 'display_order' => 1]);
        $laneA = TimetableLane::factory()->create([
            'timetable_id' => $this->timetable->id,
            'lane_id' => $masterA->id,
            'display_order' => 1,
        ]);

        TimetableTask::factory()->create([
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $laneA->id,
            'title' => '午後ゴミ回収',
            'start_time' => '14:00:00',
            'end_time' => '15:00:00',
        ]);

        TimetableTask::factory()->create([
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $laneA->id,
            'title' => '午前トイレ点検',
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
        ]);

        $response = $this->get(route('timetables.tasks.index', $this->timetable));

        $response->assertStatus(200);
        $response->assertSee('衛生班');
        $response->assertSee('午前トイレ点検');
        $response->assertSee('午後ゴミ回収');

        $content = $response->getContent();
        $this->assertLessThan(strpos($content, '午後ゴミ回収'), strpos($content, '午前トイレ点検'));
    }

    /**
     * 2階層親班名・アイコン・必要人員ラベルなどがモーダル用ペイロードへ含まれること
     */
    public function test_task_payload_contains_lane_hierarchy_and_lead_staff(): void
    {
        $this->actingAs($this->operator);

        $leadStaff = Staff::factory()->create(['name' => '山田 太郎']);
        $this->lane->update(['lead_staff_id' => $leadStaff->id]);

        $response = $this->get(route('timetables.tasks.index', $this->timetable));

        $response->assertStatus(200);
        $response->assertSee('山田 太郎', false);
        $response->assertSee('2名以上', false);
    }

    /**
     * timetable-tasks.index ルートへのリクエストが適切に処理されること
     */
    public function test_timetable_tasks_resource_index_redirects_or_shows(): void
    {
        $this->actingAs($this->operator);

        $responseWithId = $this->get(route('timetable-tasks.index', ['timetable_id' => $this->timetable->id]));
        $responseWithId->assertStatus(200);
        $responseWithId->assertSee('交差点誘導');

        $responseWithoutId = $this->get(route('timetable-tasks.index'));
        $responseWithoutId->assertRedirect(route('timetables.tasks.index', $this->timetable));
    }
}
