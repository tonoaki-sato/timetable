<?php

namespace Tests\Feature;

use App\Enums\LaneType;
use App\Models\Lane;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskManagementAndIndexTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    public function test_can_view_and_manage_tasks_without_any_timetable_records(): void
    {
        $group = TaskGroup::factory()->unassigned()->create(['name' => 'ちょうちん']);
        $task = Task::factory()->forGroup($group)->forDate('2026-10-10', '22:00', '23:30')->create([
            'title' => '前日ちょうちん準備',
        ]);

        // 運行日ゼロ件でも /tasks が正常表示され、専用JS・モーダルDOMが含まれること
        $res = $this->actingAs($this->admin)->get(route('tasks.index', ['scope' => 'all']));
        $res->assertOk();
        $res->assertSee('タスク管理');
        $res->assertSee('ちょうちん');
        $res->assertSee('前日ちょうちん準備');
        $res->assertSee('tasks-');
        $res->assertSee('id="group-form-modal"', false);
        $res->assertSee('id="assign-lane-modal"', false);
        $res->assertSee('id="task-form-modal"', false);
        $res->assertSee('id="common-create-modal"', false);
        $res->assertDontSee('必要人員');

        // 時系列一覧モード
        $timelineRes = $this->actingAs($this->admin)->get(route('tasks.index', ['scope' => 'all', 'view' => 'timeline']));
        $timelineRes->assertOk();
        $timelineRes->assertSee('id="tasks-timeline-table"', false);
        $timelineRes->assertSee('担当班未設定');

        // 日跨ぎタスク作成
        $this->actingAs($this->admin)->post(route('tasks.store'), [
            'task_group_id' => $group->id,
            'task_type' => 'spot',
            'title' => '夜間警備シフト',
            'start_date' => '2026-10-10',
            'start_time' => '22:00',
            'end_date' => '2026-10-11',
            'end_time' => '02:00',
            'is_critical' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'task_group_id' => $group->id,
            'title' => '夜間警備シフト',
            'start_at' => '2026-10-10 22:00:00',
            'end_at' => '2026-10-11 02:00:00',
            'is_critical' => true,
        ]);

        // 終了日時 <= 開始日時 はバリデーションエラー
        $this->actingAs($this->admin)->post(route('tasks.store'), [
            'task_group_id' => $group->id,
            'task_type' => 'spot',
            'title' => '不正日時タスク',
            'start_date' => '2026-10-11',
            'start_time' => '10:00',
            'end_date' => '2026-10-11',
            'end_time' => '09:00',
        ])->assertSessionHasErrors('end_time');

        // 更新・削除
        $this->actingAs($this->admin)->put(route('tasks.update', $task), [
            'task_group_id' => $group->id,
            'task_type' => 'routine',
            'title' => '前日ちょうちん準備（更新）',
            'start_date' => '2026-10-10',
            'start_time' => '20:00',
            'end_date' => '2026-10-10',
            'end_time' => '22:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => '前日ちょうちん準備（更新）',
        ]);

        $this->actingAs($this->admin)->delete(route('tasks.destroy', $task))->assertRedirect();
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_can_create_common_tasks_across_multiple_groups_with_lane_type_normalization(): void
    {
        $fullDayLane = Lane::factory()->create(['lane_type' => LaneType::FullDay->value]);
        $timeSlotLane = Lane::factory()->create(['lane_type' => LaneType::TimeSlot->value]);

        $groupFullDay = TaskGroup::factory()->forLane($fullDayLane)->create(['name' => '終日グループ']);
        $groupTimeSlot = TaskGroup::factory()->forLane($timeSlotLane)->create(['name' => '時間割グループ']);
        $groupUnassigned = TaskGroup::factory()->unassigned()->create(['name' => '未割当グループ']);

        $this->actingAs($this->admin)->post(route('tasks.common.store'), [
            'task_group_ids' => [$groupFullDay->id, $groupTimeSlot->id, $groupUnassigned->id],
            'task_type' => 'routine',
            'title' => '全体ミーティング',
            'start_date' => '2026-10-11',
            'start_time' => '07:00',
            'end_date' => '2026-10-11',
            'end_time' => '07:30',
            'location' => '本陣',
        ])->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'task_group_id' => $groupFullDay->id,
            'title' => '全体ミーティング',
            'task_type' => 'routine',
        ]);
        $this->assertDatabaseHas('tasks', [
            'task_group_id' => $groupTimeSlot->id,
            'title' => '全体ミーティング',
            'task_type' => 'spot',
        ]);
        $this->assertDatabaseHas('tasks', [
            'task_group_id' => $groupUnassigned->id,
            'title' => '全体ミーティング',
            'task_type' => 'routine',
        ]);
    }
}
