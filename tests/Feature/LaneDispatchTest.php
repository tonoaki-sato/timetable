<?php

namespace Tests\Feature;

use App\Enums\LaneDispatchStatus;
use App\Enums\LaneRequestStatus;
use App\Enums\LaneRequestType;
use App\Enums\LaneType;
use App\Models\EditionLane;
use App\Models\FestivalEdition;
use App\Models\Lane;
use App\Models\LaneDispatch;
use App\Models\LaneRequest;
use App\Models\Staff;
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

    public function test_admin_can_attach_and_detach_fixed_staff_on_edition_lane(): void
    {
        $staff = Staff::factory()->create(['name' => '固定 メンバー', 'is_active' => true]);

        $attachRes = $this->actingAs($this->admin)->post(
            route('assignments.fixed-staff.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'edition_lane_id' => $this->targetLane->id,
                'staff_id' => $staff->id,
            ]
        );

        $attachRes->assertRedirect(route('assignments.index', [
            'festival_edition_id' => $this->edition->id,
            'tab' => 'fixed',
        ]));
        $this->assertDatabaseHas('edition_lane_fixed_staff', [
            'edition_lane_id' => $this->targetLane->id,
            'staff_id' => $staff->id,
        ]);

        $detachRes = $this->actingAs($this->admin)->delete(
            route('assignments.fixed-staff.destroy', [$this->targetLane, $staff])
        );

        $detachRes->assertRedirect(route('assignments.index', [
            'festival_edition_id' => $this->edition->id,
            'tab' => 'fixed',
        ]));
        $this->assertDatabaseMissing('edition_lane_fixed_staff', [
            'edition_lane_id' => $this->targetLane->id,
            'staff_id' => $staff->id,
        ]);
    }

    public function test_viewer_cannot_modify_fixed_staff_or_dispatches(): void
    {
        $staff = Staff::factory()->create(['is_active' => true]);
        $this->hqLane->fixedStaff()->attach($staff->id);

        $this->actingAs($this->viewer)->post(
            route('assignments.fixed-staff.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'edition_lane_id' => $this->targetLane->id,
                'staff_id' => $staff->id,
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

        $this->hqLane->fixedStaff()->attach([$hqMemberA->id, $hqMemberB->id]);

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

        // 複数スタッフの一括応援派遣（増員要請に紐づけ）
        $dispatchRes = $this->actingAs($this->admin)->post(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_lane_id' => $this->hqMaster->id,
                'target_lane_id' => $this->targetMaster->id,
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
            'staff_id' => $hqMemberA->id,
            'lane_request_id' => $laneRequest->id,
            'status' => LaneDispatchStatus::Dispatched->value,
            'notes' => '北ゲートへ応援',
        ]);
        $this->assertDatabaseHas('lane_dispatches', [
            'staff_id' => $hqMemberB->id,
            'status' => LaneDispatchStatus::Dispatched->value,
        ]);
        $this->assertDatabaseHas('lane_requests', [
            'id' => $laneRequest->id,
            'status' => LaneRequestStatus::Approved->value,
        ]);

        // 応援中のスタッフを固定メンバーから外そうとすると拒否されること
        $this->actingAs($this->admin)
            ->from(route('assignments.index', ['festival_edition_id' => $this->edition->id]))
            ->delete(route('assignments.fixed-staff.destroy', [$this->hqLane, $hqMemberA]))
            ->assertRedirect()
            ->assertSessionHas('error');

        // 返却操作
        $dispatchA = LaneDispatch::where('staff_id', $hqMemberA->id)->firstOrFail();

        $returnRes = $this->actingAs($this->admin)->patch(
            route('assignments.dispatches.return', $dispatchA)
        );

        $returnRes->assertRedirect(route('assignments.index', [
            'festival_edition_id' => $this->edition->id,
            'date' => $this->targetDate,
            'tab' => 'dispatch',
        ]));

        $dispatchA->refresh();
        $this->assertSame(LaneDispatchStatus::Returned->value, $dispatchA->status);
        $this->assertNotNull($dispatchA->returned_at);

        // 返却後は再度同じメンバーを別の派遣先へ応援派遣可能になること
        $reDispatchRes = $this->actingAs($this->admin)->post(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_lane_id' => $this->hqMaster->id,
                'target_lane_id' => $this->timeSlotMaster->id,
                'staff_ids' => [$hqMemberA->id],
            ]
        );
        $reDispatchRes->assertRedirect(route('assignments.index', [
            'festival_edition_id' => $this->edition->id,
            'date' => $this->targetDate,
            'tab' => 'dispatch',
        ]));
        $this->assertSame(2, LaneDispatch::where('staff_id', $hqMemberA->id)->count());
    }

    public function test_dispatch_rejects_non_hq_source_non_hq_member_or_double_dispatch(): void
    {
        $hqMember = Staff::factory()->create(['is_active' => true]);
        $guardMember = Staff::factory()->create(['is_active' => true]);

        $this->hqLane->fixedStaff()->attach($hqMember->id);
        $this->targetLane->fixedStaff()->attach($guardMember->id);

        // 非本部班からの派遣は不可
        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_lane_id' => $this->targetMaster->id,
                'target_lane_id' => $this->timeSlotMaster->id,
                'staff_ids' => [$guardMember->id],
            ]
        )->assertStatus(422);

        // 本部固定メンバー以外の派遣は不可
        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_lane_id' => $this->hqMaster->id,
                'target_lane_id' => $this->targetMaster->id,
                'staff_ids' => [$guardMember->id],
            ]
        )->assertStatus(422);

        // 同日の二重応援派遣は不可
        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_lane_id' => $this->hqMaster->id,
                'target_lane_id' => $this->targetMaster->id,
                'staff_ids' => [$hqMember->id],
            ]
        )->assertCreated();

        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_lane_id' => $this->hqMaster->id,
                'target_lane_id' => $this->timeSlotMaster->id,
                'staff_ids' => [$hqMember->id],
            ]
        )->assertStatus(422);
    }
}
