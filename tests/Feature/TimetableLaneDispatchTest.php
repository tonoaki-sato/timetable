<?php

namespace Tests\Feature;

use App\Enums\LaneDispatchStatus;
use App\Enums\LaneRequestStatus;
use App\Enums\LaneRequestType;
use App\Enums\LaneType;
use App\Models\Lane;
use App\Models\LaneRequest;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableLaneDispatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableLaneDispatchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $viewer;

    private Timetable $timetable;

    private TimetableLane $hqLane;

    private TimetableLane $targetLane;

    private TimetableLane $timeSlotLane;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $this->timetable = Timetable::factory()->create([
            'target_date' => '2026-10-18',
            'status' => 'active',
        ]);

        $hqMaster = Lane::factory()->headquarters()->create(['name' => '本部']);
        $targetMaster = Lane::factory()->create(['name' => '警備班']);
        $slotMaster = Lane::factory()->create([
            'name' => '朝設営班',
            'lane_type' => LaneType::TimeSlot->value,
        ]);

        $this->hqLane = TimetableLane::factory()->create([
            'timetable_id' => $this->timetable->id,
            'lane_id' => $hqMaster->id,
        ]);

        $this->targetLane = TimetableLane::factory()->create([
            'timetable_id' => $this->timetable->id,
            'lane_id' => $targetMaster->id,
        ]);

        $this->timeSlotLane = TimetableLane::factory()->create([
            'timetable_id' => $this->timetable->id,
            'lane_id' => $slotMaster->id,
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

    public function test_admin_can_attach_and_detach_fixed_staff_on_lane(): void
    {
        $staff = Staff::factory()->create(['name' => '固定 メンバー', 'is_active' => true]);

        $attachRes = $this->actingAs($this->admin)->post(
            route('timetables.assignments.fixed-staff.store', $this->timetable),
            [
                'timetable_lane_id' => $this->targetLane->id,
                'staff_id' => $staff->id,
            ]
        );

        $attachRes->assertRedirect(route('timetables.assignments', ['timetable' => $this->timetable, 'tab' => 'fixed']));
        $this->assertDatabaseHas('timetable_lane_fixed_staff', [
            'timetable_lane_id' => $this->targetLane->id,
            'staff_id' => $staff->id,
        ]);

        $detachRes = $this->actingAs($this->admin)->delete(
            route('timetables.assignments.fixed-staff.destroy', [$this->timetable, $this->targetLane, $staff])
        );

        $detachRes->assertRedirect(route('timetables.assignments', ['timetable' => $this->timetable, 'tab' => 'fixed']));
        $this->assertDatabaseMissing('timetable_lane_fixed_staff', [
            'timetable_lane_id' => $this->targetLane->id,
            'staff_id' => $staff->id,
        ]);
    }

    public function test_viewer_cannot_modify_fixed_staff_or_dispatches(): void
    {
        $staff = Staff::factory()->create(['is_active' => true]);
        $this->hqLane->fixedStaff()->attach($staff->id);

        $this->actingAs($this->viewer)->post(
            route('timetables.assignments.fixed-staff.store', $this->timetable),
            [
                'timetable_lane_id' => $this->targetLane->id,
                'staff_id' => $staff->id,
            ]
        )->assertForbidden();

        $this->actingAs($this->viewer)->post(
            route('timetables.assignments.dispatches.store', $this->timetable),
            [
                'source_timetable_lane_id' => $this->hqLane->id,
                'target_timetable_lane_id' => $this->targetLane->id,
                'staff_ids' => [$staff->id],
            ]
        )->assertForbidden();
    }

    public function test_admin_can_dispatch_multiple_hq_staff_link_request_and_return(): void
    {
        $hqMemberA = Staff::factory()->create(['name' => '本部 要員A', 'is_active' => true]);
        $hqMemberB = Staff::factory()->create(['name' => '本部 要員B', 'is_active' => true]);
        $requester = Staff::factory()->create(['name' => '警備班長', 'is_active' => true]);

        $this->hqLane->fixedStaff()->attach([$hqMemberA->id, $hqMemberB->id]);

        $laneRequest = LaneRequest::create([
            'timetable_id' => $this->timetable->id,
            'timetable_lane_id' => $this->targetLane->id,
            'requested_by_staff_id' => $requester->id,
            'request_type' => LaneRequestType::Staffing->value,
            'requested_count' => 2,
            'reason' => '混雑対応応援',
            'status' => LaneRequestStatus::Pending->value,
        ]);

        // 複数スタッフの一括応援派遣（増員要請に紐づけ）
        $dispatchRes = $this->actingAs($this->admin)->post(
            route('timetables.assignments.dispatches.store', $this->timetable),
            [
                'source_timetable_lane_id' => $this->hqLane->id,
                'target_timetable_lane_id' => $this->targetLane->id,
                'staff_ids' => [$hqMemberA->id, $hqMemberB->id],
                'lane_request_id' => $laneRequest->id,
                'notes' => '北ゲートへ応援',
            ]
        );

        $dispatchRes->assertRedirect(route('timetables.assignments', ['timetable' => $this->timetable, 'tab' => 'dispatch']));

        $this->assertDatabaseHas('timetable_lane_dispatches', [
            'timetable_id' => $this->timetable->id,
            'source_timetable_lane_id' => $this->hqLane->id,
            'target_timetable_lane_id' => $this->targetLane->id,
            'staff_id' => $hqMemberA->id,
            'lane_request_id' => $laneRequest->id,
            'status' => LaneDispatchStatus::Dispatched->value,
            'notes' => '北ゲートへ応援',
        ]);
        $this->assertDatabaseHas('timetable_lane_dispatches', [
            'staff_id' => $hqMemberB->id,
            'status' => LaneDispatchStatus::Dispatched->value,
        ]);
        $this->assertDatabaseHas('lane_requests', [
            'id' => $laneRequest->id,
            'status' => LaneRequestStatus::Approved->value,
        ]);

        // 応援中のスタッフを固定メンバーから外そうとすると拒否されること
        $this->actingAs($this->admin)
            ->from(route('timetables.assignments', $this->timetable))
            ->delete(route('timetables.assignments.fixed-staff.destroy', [$this->timetable, $this->hqLane, $hqMemberA]))
            ->assertRedirect()
            ->assertSessionHas('error');

        // 返却操作
        $dispatchA = TimetableLaneDispatch::where('staff_id', $hqMemberA->id)->firstOrFail();

        $returnRes = $this->actingAs($this->admin)->patch(
            route('timetables.assignments.dispatches.return', [$this->timetable, $dispatchA])
        );

        $returnRes->assertRedirect(route('timetables.assignments', ['timetable' => $this->timetable, 'tab' => 'dispatch']));

        $dispatchA->refresh();
        $this->assertSame(LaneDispatchStatus::Returned->value, $dispatchA->status);
        $this->assertNotNull($dispatchA->returned_at);

        // 返却後は再度同じメンバーを別の派遣先へ応援派遣可能になること
        $reDispatchRes = $this->actingAs($this->admin)->post(
            route('timetables.assignments.dispatches.store', $this->timetable),
            [
                'source_timetable_lane_id' => $this->hqLane->id,
                'target_timetable_lane_id' => $this->timeSlotLane->id,
                'staff_id' => $hqMemberA->id,
            ]
        );
        $reDispatchRes->assertRedirect(route('timetables.assignments', ['timetable' => $this->timetable, 'tab' => 'dispatch']));
        $this->assertSame(2, TimetableLaneDispatch::where('staff_id', $hqMemberA->id)->count());
    }

    public function test_dispatch_rejects_non_hq_source_non_hq_member_or_double_dispatch(): void
    {
        $hqMember = Staff::factory()->create(['is_active' => true]);
        $guardMember = Staff::factory()->create(['is_active' => true]);

        $this->hqLane->fixedStaff()->attach($hqMember->id);
        $this->targetLane->fixedStaff()->attach($guardMember->id);

        // 非本部レーンからの派遣は不可
        $this->actingAs($this->admin)->postJson(
            route('timetables.assignments.dispatches.store', $this->timetable),
            [
                'source_timetable_lane_id' => $this->targetLane->id,
                'target_timetable_lane_id' => $this->timeSlotLane->id,
                'staff_ids' => [$guardMember->id],
            ]
        )->assertStatus(422);

        // 本部固定メンバー以外の派遣は不可
        $this->actingAs($this->admin)->postJson(
            route('timetables.assignments.dispatches.store', $this->timetable),
            [
                'source_timetable_lane_id' => $this->hqLane->id,
                'target_timetable_lane_id' => $this->targetLane->id,
                'staff_ids' => [$guardMember->id],
            ]
        )->assertStatus(422);

        // 二重応援派遣は不可
        $this->actingAs($this->admin)->postJson(
            route('timetables.assignments.dispatches.store', $this->timetable),
            [
                'source_timetable_lane_id' => $this->hqLane->id,
                'target_timetable_lane_id' => $this->targetLane->id,
                'staff_ids' => [$hqMember->id],
            ]
        )->assertCreated();

        $this->actingAs($this->admin)->postJson(
            route('timetables.assignments.dispatches.store', $this->timetable),
            [
                'source_timetable_lane_id' => $this->hqLane->id,
                'target_timetable_lane_id' => $this->timeSlotLane->id,
                'staff_ids' => [$hqMember->id],
            ]
        )->assertStatus(422);
    }
}
