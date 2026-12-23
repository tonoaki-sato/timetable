<?php

namespace Tests\Feature;

use App\Enums\AssignmentPhase;
use App\Enums\LaneDispatchStatus;
use App\Enums\LaneRequestStatus;
use App\Enums\LaneRequestType;
use App\Enums\LaneType;
use App\Enums\StaffMobilityType;
use App\Models\EditionLane;
use App\Models\EditionLaneStaff;
use App\Models\FestivalEdition;
use App\Models\Lane;
use App\Models\LaneDispatch;
use App\Models\LaneRequest;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaneDispatchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $viewer;

    private FestivalEdition $edition;

    private string $targetDate = '2026-10-18';

    private Lane $hqMaster;

    private Lane $targetMaster;

    private Lane $timeSlotMaster;

    private EditionLane $hqLane;

    private EditionLane $targetLane;

    private EditionLane $timeSlotLane;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $this->edition = FestivalEdition::factory()->create(['year' => 2026]);
        Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
        ]);

        $this->hqMaster = Lane::factory()->headquarters()->create(['name' => '本部']);
        $this->targetMaster = Lane::factory()->create(['name' => '警備班']);
        $this->timeSlotMaster = Lane::factory()->create([
            'name' => '朝設営班',
            'lane_type' => LaneType::TimeSlot->value,
        ]);

        $this->hqLane = EditionLane::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'lane_id' => $this->hqMaster->id,
        ]);

        $this->targetLane = EditionLane::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'lane_id' => $this->targetMaster->id,
        ]);

        $this->timeSlotLane = EditionLane::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'lane_id' => $this->timeSlotMaster->id,
        ]);
    }

    public function test_lane_master_crud_persists_is_headquarters_flag_and_renders_badge(): void
    {
        $this->actingAs($this->admin);

        $storeRes = $this->post(route('lanes.store'), [
            'name' => '予備本部班',
            'lane_type' => LaneType::FullDay->value,
            'color' => 'indigo',
            'icon' => '🏛️',
            'is_headquarters' => '1',
            'is_active' => '1',
        ]);

        $storeRes->assertRedirect();
        $this->assertDatabaseHas('lanes', [
            'name' => '予備本部班',
            'is_headquarters' => true,
        ]);

        $created = Lane::where('name', '予備本部班')->firstOrFail();

        $this->get(route('lanes.index'))
            ->assertOk()
            ->assertSee('予備本部班')
            ->assertSee('🏛️ 本部')
            ->assertSee('id="lane-form-is-headquarters"', false);

        $updateRes = $this->put(route('lanes.update', $created), [
            'name' => '予備本部班',
            'lane_type' => LaneType::FullDay->value,
            'color' => 'indigo',
            'icon' => '🏛️',
            'is_headquarters' => '0',
            'is_active' => '1',
        ]);

        $updateRes->assertRedirect();
        $this->assertDatabaseHas('lanes', [
            'id' => $created->id,
            'is_headquarters' => false,
        ]);
    }

    public function test_admin_can_attach_update_mobility_and_detach_lane_staff(): void
    {
        $staff = Staff::factory()->create(['name' => '当日 飛び込み', 'is_active' => true]);

        $attachRes = $this->actingAs($this->admin)->post(
            route('assignments.lane-staff.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'edition_lane_id' => $this->targetLane->id,
                'staff_id' => $staff->id,
                'assignment_phase' => AssignmentPhase::DayOf->value,
                'mobility_type' => StaffMobilityType::Flexible->value,
                'target_date' => $this->targetDate,
            ]
        );

        $attachRes->assertRedirect();
        $this->assertDatabaseHas('edition_lane_staff', [
            'edition_lane_id' => $this->targetLane->id,
            'staff_id' => $staff->id,
            'assignment_phase' => AssignmentPhase::DayOf->value,
            'mobility_type' => StaffMobilityType::Flexible->value,
        ]);

        $assignment = EditionLaneStaff::where('edition_lane_id', $this->targetLane->id)
            ->where('staff_id', $staff->id)
            ->firstOrFail();

        $this->actingAs($this->admin)->patch(
            route('assignments.lane-staff.update', $assignment),
            ['mobility_type' => StaffMobilityType::Fixed->value]
        )->assertRedirect();

        $this->assertDatabaseHas('edition_lane_staff', [
            'id' => $assignment->id,
            'mobility_type' => StaffMobilityType::Fixed->value,
        ]);

        $this->actingAs($this->admin)->delete(
            route('assignments.lane-staff.destroy', $assignment)
        )->assertRedirect();

        $this->assertDatabaseMissing('edition_lane_staff', [
            'id' => $assignment->id,
        ]);
    }

    public function test_hq_membership_forces_flexible_mobility(): void
    {
        $staff = Staff::factory()->create(['is_active' => true]);

        $this->actingAs($this->admin)->post(
            route('assignments.lane-staff.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'edition_lane_id' => $this->hqLane->id,
                'staff_id' => $staff->id,
                'assignment_phase' => AssignmentPhase::Planned->value,
                'mobility_type' => StaffMobilityType::Fixed->value,
            ]
        )->assertRedirect();

        $this->assertDatabaseHas('edition_lane_staff', [
            'edition_lane_id' => $this->hqLane->id,
            'staff_id' => $staff->id,
            'mobility_type' => StaffMobilityType::Flexible->value,
        ]);
    }

    public function test_viewer_cannot_modify_lane_staff_or_dispatches(): void
    {
        $staff = Staff::factory()->create(['is_active' => true]);
        $this->hqLane->staffAssignments()->create([
            'staff_id' => $staff->id,
            'assignment_phase' => AssignmentPhase::Planned->value,
            'mobility_type' => StaffMobilityType::Flexible->value,
        ]);

        $this->actingAs($this->viewer)->post(
            route('assignments.lane-staff.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'edition_lane_id' => $this->targetLane->id,
                'staff_id' => $staff->id,
                'assignment_phase' => AssignmentPhase::Planned->value,
                'mobility_type' => StaffMobilityType::Flexible->value,
            ]
        )->assertForbidden();

        $this->actingAs($this->viewer)->post(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_lane_id' => $this->hqMaster->id,
                'target_lane_id' => $this->targetMaster->id,
                'staff_ids' => [$staff->id],
            ]
        )->assertForbidden();
    }

    public function test_admin_can_dispatch_multiple_hq_staff_link_request_and_return(): void
    {
        $hqMemberA = Staff::factory()->create(['name' => '本部 要員A', 'is_active' => true]);
        $hqMemberB = Staff::factory()->create(['name' => '本部 要員B', 'is_active' => true]);
        $requester = Staff::factory()->create(['name' => '警備班長', 'is_active' => true]);
        $targetGroup = TaskGroup::factory()->create(['lane_id' => $this->targetMaster->id, 'name' => '北ゲート誘導']);

        $assignmentA = $this->hqLane->staffAssignments()->create([
            'staff_id' => $hqMemberA->id,
            'assignment_phase' => AssignmentPhase::Planned->value,
            'mobility_type' => StaffMobilityType::Flexible->value,
        ]);
        $this->hqLane->staffAssignments()->create([
            'staff_id' => $hqMemberB->id,
            'assignment_phase' => AssignmentPhase::Planned->value,
            'mobility_type' => StaffMobilityType::Flexible->value,
        ]);

        $laneRequest = LaneRequest::create([
            'festival_edition_id' => $this->edition->id,
            'lane_id' => $this->targetMaster->id,
            'target_date' => $this->targetDate,
            'requested_by_staff_id' => $requester->id,
            'request_type' => LaneRequestType::Staffing->value,
            'requested_count' => 2,
            'reason' => '混雑対応応援',
            'status' => LaneRequestStatus::Pending->value,
        ]);

        $dispatchRes = $this->actingAs($this->admin)->post(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_lane_id' => $this->hqMaster->id,
                'target_lane_id' => $this->targetMaster->id,
                'target_task_group_id' => $targetGroup->id,
                'staff_ids' => [$hqMemberA->id, $hqMemberB->id],
                'lane_request_id' => $laneRequest->id,
                'notes' => '北ゲートへ応援',
            ]
        );

        $dispatchRes->assertRedirect(route('assignments.index', [
            'festival_edition_id' => $this->edition->id,
            'date' => $this->targetDate,
            'tab' => 'dispatch',
        ]));

        $this->assertDatabaseHas('lane_dispatches', [
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
            'source_lane_id' => $this->hqMaster->id,
            'target_lane_id' => $this->targetMaster->id,
            'target_task_group_id' => $targetGroup->id,
            'staff_id' => $hqMemberA->id,
            'lane_request_id' => $laneRequest->id,
            'status' => LaneDispatchStatus::Dispatched->value,
            'notes' => '北ゲートへ応援',
        ]);
        $this->assertDatabaseHas('lane_requests', [
            'id' => $laneRequest->id,
            'status' => LaneRequestStatus::Approved->value,
        ]);

        // 応援中のスタッフを解除しようとすると拒否されること
        $this->actingAs($this->admin)
            ->from(route('assignments.index', ['festival_edition_id' => $this->edition->id]))
            ->delete(route('assignments.lane-staff.destroy', $assignmentA))
            ->assertRedirect()
            ->assertSessionHas('error');

        $dispatchA = LaneDispatch::where('staff_id', $hqMemberA->id)->firstOrFail();

        $this->actingAs($this->admin)->patch(
            route('assignments.dispatches.return', $dispatchA)
        )->assertRedirect(route('assignments.index', [
            'festival_edition_id' => $this->edition->id,
            'date' => $this->targetDate,
            'tab' => 'dispatch',
        ]));

        $dispatchA->refresh();
        $this->assertSame(LaneDispatchStatus::Returned->value, $dispatchA->status);
        $this->assertNotNull($dispatchA->returned_at);

        // 返却後は再度派遣可能
        $this->actingAs($this->admin)->post(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_lane_id' => $this->hqMaster->id,
                'target_lane_id' => $this->timeSlotMaster->id,
                'staff_ids' => [$hqMemberA->id],
            ]
        )->assertRedirect();
        $this->assertSame(2, LaneDispatch::where('staff_id', $hqMemberA->id)->count());
    }

    public function test_flexible_other_lane_member_can_be_dispatched_while_fixed_member_and_wrong_lane_are_rejected(): void
    {
        $flexMember = Staff::factory()->create(['name' => '流動メンバー', 'is_active' => true]);
        $fixedMember = Staff::factory()->create(['name' => '専任固定メンバー', 'is_active' => true]);

        $this->timeSlotLane->staffAssignments()->create([
            'staff_id' => $flexMember->id,
            'assignment_phase' => AssignmentPhase::Planned->value,
            'mobility_type' => StaffMobilityType::Flexible->value,
        ]);
        $this->targetLane->staffAssignments()->create([
            'staff_id' => $fixedMember->id,
            'assignment_phase' => AssignmentPhase::Planned->value,
            'mobility_type' => StaffMobilityType::Fixed->value,
        ]);

        // 他班の流動可メンバーは一時応援派遣可能
        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_lane_id' => $this->timeSlotMaster->id,
                'target_lane_id' => $this->targetMaster->id,
                'staff_ids' => [$flexMember->id],
            ]
        )->assertCreated();

        // 専任固定メンバーの派遣は不可
        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_lane_id' => $this->targetMaster->id,
                'target_lane_id' => $this->timeSlotMaster->id,
                'staff_ids' => [$fixedMember->id],
            ]
        )->assertStatus(422);

        // 別班メンバーの派遣元詐称は不可
        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_lane_id' => $this->hqMaster->id,
                'target_lane_id' => $this->targetMaster->id,
                'staff_ids' => [$fixedMember->id],
            ]
        )->assertStatus(422);

        // 同日の二重応援派遣は不可
        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_lane_id' => $this->timeSlotMaster->id,
                'target_lane_id' => $this->hqMaster->id,
                'staff_ids' => [$flexMember->id],
            ]
        )->assertStatus(422);
    }

    public function test_dispatch_rejects_member_currently_busy_on_assigned_task_group(): void
    {
        $busyMember = Staff::factory()->create(['name' => '稼働中メンバー', 'is_active' => true]);
        $this->timeSlotLane->staffAssignments()->create([
            'staff_id' => $busyMember->id,
            'assignment_phase' => AssignmentPhase::Planned->value,
            'mobility_type' => StaffMobilityType::Flexible->value,
        ]);

        $group = TaskGroup::factory()->create(['lane_id' => $this->timeSlotMaster->id]);
        $group->editionStaffAssignments()->create([
            'festival_edition_id' => $this->edition->id,
            'staff_id' => $busyMember->id,
            'role' => 'member',
        ]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '終日受付対応',
            'start_at' => "{$this->targetDate} 00:00:00",
            'end_at' => "{$this->targetDate} 23:59:00",
        ]);

        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_lane_id' => $this->timeSlotMaster->id,
                'target_lane_id' => $this->targetMaster->id,
                'staff_ids' => [$busyMember->id],
            ]
        )->assertStatus(422);
    }
}
