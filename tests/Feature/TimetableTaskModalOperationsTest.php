<?php

namespace Tests\Feature;

use App\Enums\TimetableTaskType;
use App\Models\Lane;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableTaskModalOperationsTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private User $viewer;

    private Timetable $timetable;

    private TimetableLane $lane;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        $this->viewer = User::factory()->create([
            'role' => 'viewer',
            'is_active' => true,
        ]);

        $this->timetable = Timetable::factory()->create([
            'name' => '2026年本祭運行',
            'target_date' => '2026-10-18',
            'start_time' => '08:00:00',
            'end_time' => '19:00:00',
            'status' => 'active',
        ]);

        $masterLane = Lane::factory()->create([
            'name' => '警備・誘導班',
            'display_order' => 1,
        ]);

        $this->lane = TimetableLane::factory()->create([
            'timetable_id' => $this->timetable->id,
            'lane_id' => $masterLane->id,
            'display_order' => 1,
        ]);
    }

    /**
     * 一覧画面で統合フォームモーダル・詳細モーダル・一括作成モーダルおよびトリガー属性が描画されること
     */
    public function test_tasks_index_renders_all_modals_and_trigger_attributes(): void
    {
        $task = TimetableTask::factory()->create([
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $this->lane->id,
            'title' => '交差点誘導',
            'start_time' => '08:30:00',
            'end_time' => '10:00:00',
            'location' => '北交差点',
            'content' => '迂回路案内とカラーコーン設置',
            'required_people_count' => 2,
            'is_at_least' => true,
            'is_critical' => true,
        ]);

        $response = $this->actingAs($this->operator)
            ->get(route('timetables.tasks.index', $this->timetable));

        $response->assertOk();

        // 3つのモーダル要素が存在すること
        $response->assertSee('id="task-form-modal"', false);
        $response->assertSee('id="task-detail-modal"', false);
        $response->assertSee('id="common-create-modal"', false);

        // 各トリガーボタン・リンクが存在すること
        $response->assertSee('id="open-task-create-modal-btn"', false);
        $response->assertSee('id="open-common-create-modal-btn"', false);
        $response->assertSee('js-open-task-detail', false);
        $response->assertSee('js-open-task-edit', false);

        // 行データ属性にタスク情報・必要人員（〇〇名以上）が含まれること
        $response->assertSee('data-task-id="'.$task->id.'"', false);
        $response->assertSee('data-task-payload=', false);
        $response->assertSee('2名以上', false);

        // 詳細モーダルは読み取り専用であり、編集切り替えボタンが存在しないこと
        $response->assertDontSee('id="btn-detail-switch-edit"', false);
        $response->assertDontSee('このタスクを編集');

        // 統合フォームモーダルの必須項目（status や auto_assign_lead なし）
        $response->assertSee('id="task-form-lane-id"', false);
        $response->assertSee('id="task-form-title"', false);
        $response->assertSee('id="task-form-start-time"', false);
        $response->assertSee('id="task-form-end-time"', false);
        $response->assertSee('id="task-form-required-people"', false);
        $response->assertSee('id="task-form-is-at-least"', false);
        $response->assertSee('id="task-form-is-routine"', false);
        $response->assertSee('id="task-form-is-critical"', false);
        $response->assertSee('id="task-form-location"', false);
        $response->assertSee('id="task-form-content"', false);
        $response->assertDontSee('name="status"', false);
        $response->assertDontSee('auto_assign_lead', false);
    }

    /**
     * 統合フォームモーダルから単一タスクを正常に登録できること（is_at_least 保持）
     */
    public function test_can_create_task_via_modal_submission(): void
    {
        $payload = [
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $this->lane->id,
            'task_type' => TimetableTaskType::Spot->value,
            'title' => '正面ゲート案内',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'required_people_count' => 3,
            'is_critical' => '1',
            'is_at_least' => '1',
            'location' => '正面ゲート前',
            'content' => '入場整理券の確認と検温',
        ];

        $response = $this->actingAs($this->operator)
            ->post(route('timetable-tasks.store'), $payload);

        $response->assertRedirect(route('timetables.tasks.index', $this->timetable->id));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('timetable_tasks', [
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $this->lane->id,
            'title' => '正面ゲート案内',
            'required_people_count' => 3,
            'is_critical' => true,
            'is_at_least' => true,
            'location' => '正面ゲート前',
            'content' => '入場整理券の確認と検温',
        ]);
    }

    /**
     * 同一レーン内で時間帯が重複しても複数タスクを並行登録できること
     */
    public function test_can_create_parallel_tasks_with_time_overlap_in_same_lane(): void
    {
        TimetableTask::factory()->create([
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $this->lane->id,
            'title' => '既存誘導タスク',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
        ]);

        $responseA = $this->actingAs($this->operator)
            ->post(route('timetable-tasks.store'), [
                'timetable_id' => $this->timetable->id,
                'timetable_lane_id' => $this->lane->id,
                'title' => '新規並行タスクA',
                'start_time' => '10:00',
                'end_time' => '12:00',
                'required_people_count' => 2,
            ]);
        $responseA->assertRedirect(route('timetables.tasks.index', $this->timetable->id));
        $responseA->assertSessionHasNoErrors();

        $responseB = $this->actingAs($this->operator)
            ->post(route('timetable-tasks.store'), [
                'timetable_id' => $this->timetable->id,
                'timetable_lane_id' => $this->lane->id,
                'title' => '新規並行タスクB',
                'start_time' => '10:30',
                'end_time' => '11:30',
                'required_people_count' => 1,
            ]);
        $responseB->assertRedirect(route('timetables.tasks.index', $this->timetable->id));
        $responseB->assertSessionHasNoErrors();

        $this->assertDatabaseHas('timetable_tasks', ['title' => '新規並行タスクA']);
        $this->assertDatabaseHas('timetable_tasks', ['title' => '新規並行タスクB']);
    }

    /**
     * 統合フォームモーダルからタスクを正常に更新できること
     */
    public function test_can_update_task_via_modal_submission(): void
    {
        $task = TimetableTask::factory()->create([
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $this->lane->id,
            'title' => '旧タスク名',
            'start_time' => '08:30:00',
            'end_time' => '10:00:00',
            'required_people_count' => 1,
        ]);

        $response = $this->actingAs($this->operator)
            ->put(route('timetable-tasks.update', $task), [
                'timetable_lane_id' => $this->lane->id,
                'title' => '新タスク名（更新後）',
                'start_time' => '09:00',
                'end_time' => '10:30',
                'required_people_count' => 4,
                'is_critical' => '1',
                'is_at_least' => '1',
                'location' => '第2ゲート横',
                'content' => '更新後の指示内容',
            ]);

        $response->assertRedirect(route('timetables.tasks.index', $this->timetable->id));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('timetable_tasks', [
            'id' => $task->id,
            'title' => '新タスク名（更新後）',
            'required_people_count' => 4,
            'is_critical' => true,
            'is_at_least' => true,
            'location' => '第2ゲート横',
            'content' => '更新後の指示内容',
        ]);
    }

    /**
     * 編集モーダルでの更新時、自身以外の同一レーン内タスクと時間帯の一部が重複する時刻へ変更しても正常に更新できること
     */
    public function test_update_task_succeeds_when_overlapping_with_another_task_in_same_lane(): void
    {
        TimetableTask::factory()->create([
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $this->lane->id,
            'title' => '既存他タスク',
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
        ]);

        $taskToUpdate = TimetableTask::factory()->create([
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $this->lane->id,
            'title' => '更新対象タスク',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
        ]);

        $response = $this->actingAs($this->operator)
            ->put(route('timetable-tasks.update', $taskToUpdate), [
                'timetable_lane_id' => $this->lane->id,
                'title' => '更新対象タスク（並行時刻）',
                'start_time' => '11:30',
                'end_time' => '13:30',
                'required_people_count' => 2,
            ]);

        $response->assertRedirect(route('timetables.tasks.index', $this->timetable->id));
        $response->assertSessionHasNoErrors();

        $taskToUpdate->refresh();
        $this->assertSame('更新対象タスク（並行時刻）', $taskToUpdate->title);
        $this->assertSame('11:30', substr($taskToUpdate->start_time, 0, 5));
        $this->assertSame('13:30', substr($taskToUpdate->end_time, 0, 5));
    }

    /**
     * 別レーンであれば同一時間帯であっても重複とならず登録・更新できること
     */
    public function test_tasks_in_different_lanes_can_have_overlapping_times(): void
    {
        $otherMasterLane = Lane::factory()->create(['name' => '衛生・救護班', 'display_order' => 2]);
        $otherLane = TimetableLane::factory()->create([
            'timetable_id' => $this->timetable->id,
            'lane_id' => $otherMasterLane->id,
            'display_order' => 2,
        ]);

        TimetableTask::factory()->create([
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $this->lane->id,
            'title' => '警備タスク',
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
        ]);

        $response = $this->actingAs($this->operator)
            ->post(route('timetable-tasks.store'), [
                'timetable_id' => $this->timetable->id,
                'timetable_lane_id' => $otherLane->id,
                'title' => '救護待機タスク',
                'start_time' => '10:00',
                'end_time' => '12:00',
                'required_people_count' => 2,
            ]);

        $response->assertRedirect(route('timetables.tasks.index', $this->timetable->id));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('timetable_tasks', [
            'timetable_lane_id' => $otherLane->id,
            'title' => '救護待機タスク',
        ]);
    }

    /**
     * 閲覧者（viewer）はモーダル操作トリガーが表示されず、更新・削除権限を持たないこと
     */
    public function test_viewer_cannot_view_triggers_or_mutate_tasks(): void
    {
        $task = TimetableTask::factory()->create([
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $this->lane->id,
            'title' => '閲覧専用タスク',
        ]);

        $response = $this->actingAs($this->viewer)
            ->get(route('timetables.tasks.index', $this->timetable));

        $response->assertOk();
        $response->assertDontSee('id="open-task-create-modal-btn"', false);
        $response->assertDontSee('js-open-task-edit', false);
        $response->assertSee('js-open-task-detail', false);

        $this->actingAs($this->viewer)
            ->put(route('timetable-tasks.update', $task), [
                'timetable_lane_id' => $this->lane->id,
                'title' => '改変試行',
                'start_time' => '09:00',
                'end_time' => '10:00',
                'required_people_count' => 1,
            ])->assertForbidden();

        $this->actingAs($this->viewer)
            ->delete(route('timetable-tasks.destroy', $task))
            ->assertForbidden();
    }
}
