<?php

namespace Tests\Feature;

use App\Enums\LaneType;
use App\Enums\TimetableTaskType;
use App\Models\Lane;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommonTimetableTaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_bulk_create_common_tasks_for_all_lanes_keeping_is_at_least(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $timetable = Timetable::factory()->create(['created_by' => $admin->id]);
        $leadStaff1 = Staff::factory()->create();
        $fixedStaff1 = Staff::factory()->create();
        $leadStaff2 = Staff::factory()->create();

        $m1 = Lane::factory()->create(['name' => 'カラーコーン班']);
        $lane1 = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $m1->id,
            'lead_staff_id' => $leadStaff1->id,
            'display_order' => 10,
        ]);
        $lane1->fixedStaff()->attach($fixedStaff1->id);

        $m2 = Lane::factory()->create(['name' => '給水・トイレ班']);
        $lane2 = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $m2->id,
            'lead_staff_id' => $leadStaff2->id,
            'display_order' => 20,
        ]);

        $m3 = Lane::factory()->create(['name' => '総務班', 'lane_type' => LaneType::TimeSlot->value]);
        $lane3 = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $m3->id,
            'lead_staff_id' => null,
            'display_order' => 30,
        ]);

        $response = $this->actingAs($admin)->post(route('timetable-tasks.common.store'), [
            '_form' => 'common_task',
            'timetable_id' => $timetable->id,
            'timetable_lane_ids' => [$lane1->id, $lane2->id, $lane3->id],
            'task_type' => TimetableTaskType::Routine->value,
            'title' => '全体ミーティング',
            'start_time' => '08:00',
            'end_time' => '08:30',
            'required_people_count' => 2,
            'is_at_least' => '1',
            'is_critical' => '1',
            'location' => '本部テント前',
            'content' => '当日の安全確認とスケジュール共有を行います。',
        ]);

        $response->assertRedirect(route('timetables.tasks.index', $timetable));
        $response->assertSessionHas('success');

        $this->assertDatabaseCount('timetable_tasks', 3);

        // 終日班は routine、時間割班は spot に正規化され、is_at_least が保持されること
        $this->assertDatabaseHas('timetable_tasks', [
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane1->id,
            'task_type' => TimetableTaskType::Routine->value,
            'title' => '全体ミーティング',
            'required_people_count' => 2,
            'is_at_least' => true,
            'is_critical' => true,
        ]);
        $this->assertDatabaseHas('timetable_tasks', [
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane3->id,
            'task_type' => TimetableTaskType::Spot->value,
            'title' => '全体ミーティング',
            'required_people_count' => 2,
            'is_at_least' => true,
        ]);
    }

    public function test_operator_can_bulk_create_common_tasks_for_selected_lanes(): void
    {
        $operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        $timetable = Timetable::factory()->create(['created_by' => $operator->id]);

        $lane1 = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'display_order' => 10,
        ]);
        $lane2 = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'display_order' => 20,
        ]);
        $unselectedLane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'display_order' => 30,
        ]);

        $response = $this->actingAs($operator)->post(route('timetable-tasks.common.store'), [
            '_form' => 'common_task',
            'timetable_id' => $timetable->id,
            'timetable_lane_ids' => [$lane1->id, $lane2->id],
            'title' => '合同設営ブリーフィング',
            'start_time' => '09:00',
            'end_time' => '09:30',
            'required_people_count' => 2,
            'is_at_least' => '1',
            'is_critical' => '0',
        ]);

        $response->assertRedirect(route('timetables.tasks.index', $timetable));
        $response->assertSessionHas('success');

        $this->assertDatabaseCount('timetable_tasks', 2);
        $this->assertDatabaseHas('timetable_tasks', [
            'timetable_lane_id' => $lane1->id,
            'title' => '合同設営ブリーフィング',
            'is_at_least' => true,
        ]);
        $this->assertDatabaseHas('timetable_tasks', [
            'timetable_lane_id' => $lane2->id,
            'title' => '合同設営ブリーフィング',
        ]);
        $this->assertDatabaseMissing('timetable_tasks', [
            'timetable_lane_id' => $unselectedLane->id,
        ]);
    }

    public function test_allows_registration_when_selected_lanes_have_time_overlap(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $timetable = Timetable::factory()->create(['created_by' => $admin->id]);
        $lane1 = TimetableLane::factory()->create(['timetable_id' => $timetable->id, 'display_order' => 10]);
        $lane2 = TimetableLane::factory()->create(['timetable_id' => $timetable->id, 'display_order' => 20]);

        TimetableTask::factory()->create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane2->id,
            'title' => '資材事前準備',
            'start_time' => '08:15:00',
            'end_time' => '09:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->from(route('timetables.tasks.index', $timetable))
            ->post(route('timetable-tasks.common.store'), [
                '_form' => 'common_task',
                'timetable_id' => $timetable->id,
                'timetable_lane_ids' => [$lane1->id, $lane2->id],
                'title' => '全体ミーティング',
                'start_time' => '08:00',
                'end_time' => '08:30',
                'required_people_count' => 0,
            ]);

        $response->assertRedirect(route('timetables.tasks.index', $timetable));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('timetable_tasks', ['timetable_lane_id' => $lane1->id, 'title' => '全体ミーティング']);
        $this->assertDatabaseHas('timetable_tasks', ['timetable_lane_id' => $lane2->id, 'title' => '全体ミーティング']);
    }

    public function test_rejects_lanes_belonging_to_different_timetable(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $timetable = Timetable::factory()->create(['created_by' => $admin->id]);
        $otherTimetable = Timetable::factory()->create(['created_by' => $admin->id]);

        $ownLane = TimetableLane::factory()->create(['timetable_id' => $timetable->id]);
        $otherLane = TimetableLane::factory()->create(['timetable_id' => $otherTimetable->id]);

        $response = $this->actingAs($admin)
            ->from(route('timetables.tasks.index', $timetable))
            ->post(route('timetable-tasks.common.store'), [
                '_form' => 'common_task',
                'timetable_id' => $timetable->id,
                'timetable_lane_ids' => [$ownLane->id, $otherLane->id],
                'title' => '不正横断テスト',
                'start_time' => '08:00',
                'end_time' => '08:30',
                'required_people_count' => 0,
            ]);

        $response->assertRedirect(route('timetables.tasks.index', $timetable));
        $response->assertSessionHasErrors('timetable_lane_ids.1');
        $this->assertDatabaseCount('timetable_tasks', 0);
    }

    public function test_unauthorized_user_cannot_store_common_tasks(): void
    {
        $viewer = User::factory()->create([
            'role' => 'viewer',
            'is_active' => true,
        ]);

        $timetable = Timetable::factory()->create();
        $lane = TimetableLane::factory()->create(['timetable_id' => $timetable->id]);

        $response = $this->actingAs($viewer)->post(route('timetable-tasks.common.store'), [
            'timetable_id' => $timetable->id,
            'timetable_lane_ids' => [$lane->id],
            'title' => '全体ミーティング',
            'start_time' => '08:00',
            'end_time' => '08:30',
            'required_people_count' => 0,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('timetable_tasks', 0);
    }

    public function test_tasks_index_renders_common_task_modal_cleanly_without_inline_styles_or_handlers(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $viewer = User::factory()->create([
            'role' => 'viewer',
            'is_active' => true,
        ]);

        $timetable = Timetable::factory()->create(['created_by' => $admin->id]);
        $staff = Staff::factory()->create();

        $m1 = Lane::factory()->create(['name' => 'カラーコーン班']);
        $lane1 = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $m1->id,
            'lead_staff_id' => $staff->id,
            'display_order' => 10,
        ]);
        $m2 = Lane::factory()->create(['name' => '給水・トイレ班']);
        $lane2 = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $m2->id,
            'display_order' => 20,
        ]);

        TimetableTask::factory()->create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane1->id,
            'title' => '初期設営タスク',
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'required_people_count' => 3,
            'is_at_least' => true,
        ]);

        // 管理者: 一括登録ボタン・モーダル・担当班・既存タスクがレンダリングされ、厳格CSP違反がないこと
        $adminResponse = $this->actingAs($admin)->get(route('timetables.tasks.index', $timetable));
        $adminResponse->assertOk();
        $adminResponse->assertSee('共通タスク一括');
        $adminResponse->assertSee('id="common-create-modal"', false);
        $adminResponse->assertSee('カラーコーン班');
        $adminResponse->assertSee('給水・トイレ班');
        $adminResponse->assertSee('初期設営タスク');
        $adminResponse->assertSee('3名以上');

        $html = $adminResponse->getContent();
        $this->assertIsString($html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);

        // 閲覧ユーザー: 作成ボタンおよび一括登録モーダルが出力されないこと
        $viewerResponse = $this->actingAs($viewer)->get(route('timetables.tasks.index', $timetable));
        $viewerResponse->assertOk();
        $viewerResponse->assertDontSee('id="open-common-create-modal-btn"', false);
        $viewerResponse->assertDontSee('id="common-create-modal"', false);
    }

    public function test_validation_error_reopens_common_modal_with_old_input_and_error_banner(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $timetable = Timetable::factory()->create(['created_by' => $admin->id]);
        $m = Lane::factory()->create(['name' => '誘導班']);
        $lane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $m->id,
        ]);

        TimetableTask::factory()->create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '事前点検',
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->from(route('timetables.tasks.index', $timetable))
            ->followingRedirects()
            ->post(route('timetable-tasks.common.store'), [
                '_form' => 'common_task',
                'timetable_id' => $timetable->id,
                'timetable_lane_ids' => [$lane->id],
                'title' => '入力保持テストミーティング',
                'start_time' => '09:30',
                'end_time' => '08:30',
                'required_people_count' => 0,
            ]);

        $response->assertOk();
        $response->assertSee('data-reopen-on-error="1"', false);
        $response->assertSee('id="common-modal-server-errors"', false);
        $response->assertSee('入力保持テストミーティング');
        $response->assertSee('誘導班');
    }
}
