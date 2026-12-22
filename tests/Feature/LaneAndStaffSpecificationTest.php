<?php

namespace Tests\Feature;

use App\Enums\LaneDispatchStatus;
use App\Models\Lane;
use App\Models\LaneRequest;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaneAndStaffSpecificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_lane_leader_and_fixed_staff_persist_without_task_level_assignments(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $timetable = Timetable::factory()->active()->create(['created_by' => $admin->id]);

        $leader = Staff::factory()->create(['name' => '班長 太郎']);
        $fixedStaff1 = Staff::factory()->create(['name' => '固定 一郎']);
        $fixedStaff2 = Staff::factory()->create(['name' => '固定 二郎']);

        $masterLane = Lane::factory()->create([
            'name' => 'カラーコーン',
            'color' => 'amber',
            'icon' => '🔺',
        ]);
        $lane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $masterLane->id,
            'lead_staff_id' => null,
        ]);

        $group = TaskGroup::factory()->create(['lane_id' => $masterLane->id]);
        $dateStr = $timetable->target_date->format('Y-m-d');
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => 'コーン搬入',
            'start_at' => "{$dateStr} 08:00:00",
            'end_at' => "{$dateStr} 09:00:00",
        ]);

        $response = $this->actingAs($admin)->put(route('timetables.lanes.update', [$timetable, $lane]), [
            'lead_staff_id' => $leader->id,
            'fixed_staff_ids' => [$fixedStaff1->id, $fixedStaff2->id],
            'sync_fixed_staff' => '1',
        ]);

        $response->assertRedirect(route('timetables.lanes.index', $timetable));

        $lane->refresh();
        $this->assertSame($leader->id, $lane->lead_staff_id);
        $this->assertEqualsCanonicalizing(
            [$leader->id, $fixedStaff1->id, $fixedStaff2->id],
            $lane->fixedStaff()->pluck('staff.id')->all()
        );
    }

    public function test_hq_temporary_dispatch_supports_other_lane_without_removing_fixed_membership(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $timetable = Timetable::factory()->active()->create(['created_by' => $admin->id]);

        $hqLeader = Staff::factory()->create(['name' => '本部班長']);
        $hqMember = Staff::factory()->create(['name' => '本部待機員']);
        $hqMaster = Lane::factory()->headquarters()->create(['name' => '本部']);
        $hqLane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $hqMaster->id,
            'lead_staff_id' => $hqLeader->id,
        ]);
        $hqLane->fixedStaff()->attach($hqMember->id);

        $targetMaster = Lane::factory()->create(['name' => '巡回']);
        $targetLane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $targetMaster->id,
        ]);

        $response = $this->actingAs($admin)->postJson(
            route('timetables.assignments.dispatches.store', $timetable),
            [
                'source_timetable_lane_id' => $hqLane->id,
                'target_timetable_lane_id' => $targetLane->id,
                'staff_ids' => [$hqMember->id],
                'notes' => '巡回応援',
            ]
        );

        $response->assertCreated()->assertJson(['success' => true]);

        $this->assertDatabaseHas('timetable_lane_dispatches', [
            'timetable_id' => $timetable->id,
            'source_timetable_lane_id' => $hqLane->id,
            'target_timetable_lane_id' => $targetLane->id,
            'staff_id' => $hqMember->id,
            'status' => LaneDispatchStatus::Dispatched->value,
        ]);
        // 本部固定メンバー所属は維持されたままであること
        $this->assertTrue($hqLane->fixedStaff()->where('staff_id', $hqMember->id)->exists());
    }

    public function test_lane_leader_can_submit_lane_staffing_and_equipment_requests_and_admin_resolves(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $timetable = Timetable::factory()->active()->create(['created_by' => $admin->id]);
        $leader = Staff::factory()->create(['name' => '班長 佐藤', 'is_active' => true]);

        $master = Lane::factory()->create(['name' => '給水設備']);
        $lane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $master->id,
            'lead_staff_id' => $leader->id,
        ]);

        // 1. 班長が人員不足のため管理者へ班単位の応援要請を送信
        $staffingResponse = $this->postJson(route('staff.myshift.lane-requests.store', [
            'token' => $leader->access_token,
            'timetableLane' => $lane->id,
        ]), [
            'request_type' => 'staffing',
            'requested_count' => 2,
            'reason' => '重機搬入のため2名増員をお願いします',
        ]);

        $staffingResponse->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('lane_requests', [
            'timetable_lane_id' => $lane->id,
            'requested_by_staff_id' => $leader->id,
            'request_type' => 'staffing',
            'requested_count' => 2,
            'status' => 'pending',
        ]);

        // 2. 班長が必要機材を申請
        $equipmentResponse = $this->postJson(route('staff.myshift.lane-requests.store', [
            'token' => $leader->access_token,
            'timetableLane' => $lane->id,
        ]), [
            'request_type' => 'equipment',
            'requested_count' => 4,
            'equipment_name' => '大型台車',
            'reason' => '本陣裏で受け取り希望',
        ]);

        $equipmentResponse->assertOk()->assertJson(['success' => true]);
        $equipmentRequest = LaneRequest::where('request_type', 'equipment')->firstOrFail();
        $this->assertSame('大型台車', $equipmentRequest->equipment_name);

        // 3. 管理者が要請・申請を承認し、完了まで遷移させて件数同期も検証
        $approveResponse = $this->actingAs($admin)->patchJson(route('lane-requests.update-status', $equipmentRequest), [
            'status' => 'approved',
        ]);

        $approveResponse->assertOk()->assertJson([
            'success' => true,
            'id' => $equipmentRequest->id,
            'status' => 'approved',
            'pending_count' => 2,
            'timetable_pending_count' => 2,
        ]);

        $resolveResponse = $this->actingAs($admin)->patchJson(route('lane-requests.update-status', $equipmentRequest), [
            'status' => 'resolved',
        ]);

        $resolveResponse->assertOk()->assertJson([
            'success' => true,
            'id' => $equipmentRequest->id,
            'status' => 'resolved',
            'pending_count' => 1,
            'timetable_pending_count' => 1,
        ]);
    }

    public function test_manual_page_displays_lane_leader_and_fixed_hq_dispatch_specification(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $response = $this->actingAs($admin)->get(route('manual.index'));

        $response->assertOk()
            ->assertSee('班（レーン）・班長・固定スタッフ／本部応援メンバー運用仕様')
            ->assertSee('固定スタッフ（Fixed Staff）')
            ->assertSee('本部応援メンバー（Temporary HQ Dispatch）');
    }
}
