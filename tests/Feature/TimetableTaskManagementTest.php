<?php

namespace Tests\Feature;

use App\Enums\TimetableTaskType;
use App\Models\Lane;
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
            'task_type' => TimetableTaskType::Spot->value,
            'title' => '西口ゲート カラーコーン設置',
            'content' => '西口ゲートから交差点までコーンバーを2m間隔で配置すること。',
            'location' => '西口交差点',
            'start_time' => '07:30',
            'end_time' => '09:00',
            'required_people_count' => 3,
            'is_at_least' => '1',
            'is_critical' => '1',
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
            'is_at_least' => false,
        ]);

        $response = $this->put(route('timetable-tasks.update', $task), [
            'timetable_lane_id' => $waterLane->id,
            'task_type' => TimetableTaskType::Routine->value,
            'title' => '更新後タスク名称',
            'start_time' => '09:30',
            'end_time' => '10:30',
            'required_people_count' => 3,
            'is_at_least' => '1',
            'is_critical' => '1',
            'location' => '給水所A',
            'content' => '指示事項メモ',
        ]);

        $response->assertRedirect(route('timetables.tasks.index', $this->timetable->id));

        $this->assertDatabaseHas('timetable_tasks', [
            'id' => $task->id,
            'task_type' => TimetableTaskType::Routine->value,
            'title' => '更新後タスク名称',
            'required_people_count' => 3,
            'is_at_least' => true,
            'is_critical' => true,
            'location' => '給水所A',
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
     * 旧詳細・作成・編集画面およびタスク単位人員配置ルートが削除されていること
     */
    public function test_legacy_task_and_assignment_routes_are_removed(): void
    {
        $this->actingAs($this->operator);

        $master = Lane::factory()->create(['name' => '警備班']);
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
        $this->assertFalse(Route::has('timetable-tasks.assign'));
        $this->assertFalse(Route::has('timetables.lane-timeline'));
        $this->assertFalse(Route::has('timetables.staff-timeline'));

        $this->get('/timetable-tasks/create')->assertStatus(405);
        $this->get('/timetable-tasks/'.$task->id.'/edit')->assertStatus(404);
        $this->get('/timetable-tasks/'.$task->id)->assertStatus(405);
    }
}
