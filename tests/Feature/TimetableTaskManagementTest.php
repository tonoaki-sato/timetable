<?php

namespace Tests\Feature;

use App\Models\Lane;
use App\Models\Staff;
use App\Models\TaskStaffAssignment;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TimetableTaskManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private Timetable $timetable;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        $this->timetable = Timetable::factory()->create([
            'target_date' => '2026-10-17',
            'name' => '1日目 本祭運行',
        ]);

        foreach (['カラーコーン', '給水設備', '衛生', '巡回', 'キッズ村'] as $i => $name) {
            $master = Lane::factory()->create([
                'name' => $name,
                'display_order' => ($i + 1) * 10,
            ]);
            TimetableLane::factory()->create([
                'timetable_id' => $this->timetable->id,
                'lane_id' => $master->id,
                'display_order' => ($i + 1) * 10,
            ]);
        }
    }

    /**
     * 未認証ユーザーはタスク操作不可
     */
    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $task = TimetableTask::factory()->create(['timetable_id' => $this->timetable->id]);

        $this->get(route('timetables.tasks.index', $this->timetable))
            ->assertRedirect(route('login'));
        $this->delete(route('timetable-tasks.destroy', $task))
            ->assertRedirect(route('login'));
    }

    /**
     * 作業タスクを新規登録できること（〇〇名以上フラグ・作業内容 content 対応）
     */
    public function test_can_create_task_with_at_least_flag_and_content(): void
    {
        $this->actingAs($this->operator);

        $lane = $this->timetable->timetableLanes()->whereHas('lane', fn ($q) => $q->where('name', 'カラーコーン'))->firstOrFail();

        $response = $this->post(route('timetable-tasks.store'), [
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '西口ゲート カラーコーン設置',
            'content' => '西口ゲートから交差点までコーンバーを2m間隔で配置すること。',
            'location' => '西口交差点',
            'start_time' => '07:30',
            'end_time' => '09:00',
            'required_people_count' => 3,
            'is_at_least' => '1',
            'is_critical' => '1',
            'status' => 'not_started',
        ]);

        $response->assertRedirect(route('timetables.tasks.index', $this->timetable->id));

        $this->assertDatabaseHas('timetable_tasks', [
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '西口ゲート カラーコーン設置',
            'content' => '西口ゲートから交差点までコーンバーを2m間隔で配置すること。',
            'required_people_count' => 3,
            'is_at_least' => true,
            'is_critical' => true,
            'status' => 'not_started',
        ]);
    }

    /**
     * 終了時刻が開始時刻以前の場合はバリデーションエラーとなること
     */
    public function test_end_time_must_be_after_start_time(): void
    {
        $this->actingAs($this->operator);

        $lane = $this->timetable->timetableLanes()->whereHas('lane', fn ($q) => $q->where('name', 'カラーコーン'))->firstOrFail();

        $response = $this->post(route('timetable-tasks.store'), [
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '不正時刻タスク',
            'start_time' => '10:00',
            'end_time' => '09:00',
            'required_people_count' => 2,
            'status' => 'not_started',
        ]);

        $response->assertSessionHasErrors('end_time');
    }

    /**
     * 作業タスクを単一更新（モーダル編集）できること
     */
    public function test_can_update_task(): void
    {
        $this->actingAs($this->operator);

        $waterLane = $this->timetable->timetableLanes()->whereHas('lane', fn ($q) => $q->where('name', '給水設備'))->firstOrFail();

        $task = TimetableTask::factory()->create([
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $waterLane->id,
            'title' => '更新前タスク',
            'start_time' => '09:00',
            'end_time' => '10:00',
            'required_people_count' => 2,
            'status' => 'not_started',
        ]);

        $response = $this->put(route('timetable-tasks.update', $task), [
            'timetable_lane_id' => $waterLane->id,
            'title' => '更新後タスク名称',
            'start_time' => '09:30',
            'end_time' => '10:30',
            'required_people_count' => 3,
            'is_at_least' => '1',
            'is_critical' => '1',
            'location' => '給水所A',
            'status' => 'in_progress',
            'content' => '指示事項メモ',
        ]);

        $response->assertRedirect(route('timetables.tasks.index', $this->timetable->id));

        $this->assertDatabaseHas('timetable_tasks', [
            'id' => $task->id,
            'title' => '更新後タスク名称',
            'required_people_count' => 3,
            'is_at_least' => true,
            'is_critical' => true,
            'location' => '給水所A',
            'status' => 'in_progress',
            'content' => '指示事項メモ',
        ]);
    }

    /**
     * 作業タスクを削除できること
     */
    public function test_can_delete_task(): void
    {
        $this->actingAs($this->operator);

        $task = TimetableTask::factory()->create(['timetable_id' => $this->timetable->id]);

        $response = $this->delete(route('timetable-tasks.destroy', $task));
        $response->assertRedirect(route('timetables.tasks.index', $this->timetable->id));

        $this->assertDatabaseMissing('timetable_tasks', ['id' => $task->id]);
    }

    /**
     * スタッフをタスクに割り当て（アサイン）できること
     */
    public function test_can_assign_staff_to_task(): void
    {
        $this->actingAs($this->operator);

        $task = TimetableTask::factory()->create(['timetable_id' => $this->timetable->id]);
        $staff = Staff::factory()->create(['name' => 'アサイン被験者']);

        $response = $this->postJson(route('timetable-tasks.assign', $task), [
            'staff_id' => $staff->id,
            'role_description' => '誘導リーダー',
        ]);

        $response->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('task_staff_assignments', [
            'timetable_task_id' => $task->id,
            'staff_id' => $staff->id,
            'role_description' => '誘導リーダー',
            'attendance_status' => 'assigned',
        ]);
    }

    /**
     * 出欠ステータスを更新できること
     */
    public function test_can_update_attendance_status(): void
    {
        $this->actingAs($this->operator);

        $task = TimetableTask::factory()->create(['timetable_id' => $this->timetable->id]);
        $staff = Staff::factory()->create();
        $assignment = TaskStaffAssignment::factory()->create([
            'timetable_task_id' => $task->id,
            'staff_id' => $staff->id,
            'attendance_status' => 'assigned',
        ]);

        $response = $this->patchJson(route('timetable-tasks.update-attendance', [
            'task' => $task,
            'assignment' => $assignment,
        ]), [
            'attendance_status' => 'checked_in',
        ]);

        $response->assertOk()->assertJson([
            'success' => true,
            'assignment' => [
                'id' => $assignment->id,
                'staff_id' => $staff->id,
                'attendance_status' => 'checked_in',
            ],
            'task' => [
                'id' => $task->id,
                'assigned_count' => 1,
            ],
        ]);
        $this->assertDatabaseHas('task_staff_assignments', [
            'id' => $assignment->id,
            'attendance_status' => 'checked_in',
        ]);

        $viewer = User::factory()->create([
            'role' => 'viewer',
            'is_active' => true,
        ]);
        $this->actingAs($viewer)
            ->patchJson(route('timetable-tasks.update-attendance', [
                'task' => $task,
                'assignment' => $assignment,
            ]), [
                'attendance_status' => 'absent',
            ])
            ->assertForbidden();
    }

    /**
     * スタッフのアサインを解除できること
     */
    public function test_can_remove_staff_assignment(): void
    {
        $this->actingAs($this->operator);

        $task = TimetableTask::factory()->create(['timetable_id' => $this->timetable->id]);
        $staff = Staff::factory()->create();
        TaskStaffAssignment::factory()->create([
            'timetable_task_id' => $task->id,
            'staff_id' => $staff->id,
        ]);

        $response = $this->deleteJson(route('timetable-tasks.remove-staff', [
            'task' => $task,
            'staff' => $staff,
        ]));

        $response->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseMissing('task_staff_assignments', [
            'timetable_task_id' => $task->id,
            'staff_id' => $staff->id,
        ]);
    }

    /**
     * 「〇〇名以上」設定時の人員充足ステータス判定の検証
     */
    public function test_at_least_satisfaction_logic(): void
    {
        $task = TimetableTask::factory()->create([
            'timetable_id' => $this->timetable->id,
            'required_people_count' => 2,
            'is_at_least' => true,
        ]);

        $staff1 = Staff::factory()->create();
        $staff2 = Staff::factory()->create();
        $staff3 = Staff::factory()->create();

        // 0名配置: 不足2名
        $this->assertFalse($task->is_satisfied);
        $this->assertSame(2, $task->shortage_count);
        $this->assertSame('2名以上', $task->presenter()->requiredPeopleLabel());

        // 1名配置: 不足1名
        TaskStaffAssignment::factory()->create(['timetable_task_id' => $task->id, 'staff_id' => $staff1->id]);
        $task->unsetRelation('assignments');
        $this->assertFalse($task->is_satisfied);
        $this->assertSame(1, $task->shortage_count);

        // 2名配置: 充足（ジャスト）
        TaskStaffAssignment::factory()->create(['timetable_task_id' => $task->id, 'staff_id' => $staff2->id]);
        $task->unsetRelation('assignments');
        $this->assertTrue($task->is_satisfied);
        $this->assertSame(0, $task->shortage_count);

        // 3名配置: 「2名以上」なので充足（過剰でもOK）
        TaskStaffAssignment::factory()->create(['timetable_task_id' => $task->id, 'staff_id' => $staff3->id]);
        $task->unsetRelation('assignments');
        $this->assertTrue($task->is_satisfied);
        $this->assertSame(0, $task->shortage_count);
        $this->assertSame(3, $task->assigned_count);
    }

    /**
     * 旧詳細・作成・編集画面へのルートが削除されていること
     */
    public function test_legacy_task_routes_are_removed(): void
    {
        $this->actingAs($this->operator);

        $master = Lane::factory()->create([
            'name' => '警備班',
        ]);
        $lane = TimetableLane::factory()->create([
            'timetable_id' => $this->timetable->id,
            'lane_id' => $master->id,
        ]);

        $task = TimetableTask::factory()->create([
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '安全パトロール',
        ]);

        $this->assertFalse(Route::has('timetable-tasks.create'));
        $this->assertFalse(Route::has('timetable-tasks.show'));
        $this->assertFalse(Route::has('timetable-tasks.edit'));

        $this->get('/timetable-tasks/create')->assertStatus(405);
        $this->get('/timetable-tasks/'.$task->id.'/edit')->assertStatus(404);
        $this->get('/timetable-tasks/'.$task->id)->assertStatus(405);
    }
}
