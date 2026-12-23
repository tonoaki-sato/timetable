<?php

namespace Tests\Feature;

use App\Enums\SectionDispatchStatus;
use App\Enums\SectionRequestStatus;
use App\Enums\SectionRequestType;
use App\Enums\SectionStaffRole;
use App\Enums\SectionType;
use App\Enums\StaffAttendanceStatus;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\SectionDispatch;
use App\Models\SectionRequest;
use App\Models\Staff;
use App\Models\StaffDayCheckin;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SectionDispatchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $viewer;

    private FestivalEdition $edition;

    private string $targetDate = '2026-10-18';

    private Section $hqMaster;

    private Section $targetMaster;

    private Section $timeSlotMaster;

    private EditionSection $hqSection;

    private EditionSection $targetSection;

    private EditionSection $timeSlotSection;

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

        $this->hqMaster = Section::factory()->headquarters()->create(['name' => '本部']);
        $this->targetMaster = Section::factory()->create(['name' => '警備班']);
        $this->timeSlotMaster = Section::factory()->create([
            'name' => '朝設営班',
            'section_type' => SectionType::TimeSlot->value,
        ]);

        $this->hqSection = EditionSection::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $this->hqMaster->id,
        ]);

        $this->targetSection = EditionSection::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $this->targetMaster->id,
        ]);

        $this->timeSlotSection = EditionSection::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $this->timeSlotMaster->id,
        ]);
    }

    public function test_section_master_crud_persists_is_headquarters_flag_and_renders_badge(): void
    {
        $this->actingAs($this->admin);

        $storeRes = $this->post(route('sections.store'), [
            'name' => '予備本部班',
            'section_type' => SectionType::FullDay->value,
            'color' => 'indigo',
            'icon' => '🏛️',
            'is_headquarters' => '1',
            'is_active' => '1',
        ]);

        $storeRes->assertRedirect();
        $this->assertDatabaseHas('sections', [
            'name' => '予備本部班',
            'is_headquarters' => true,
        ]);

        $created = Section::where('name', '予備本部班')->firstOrFail();

        $this->get(route('sections.index'))
            ->assertOk()
            ->assertSee('予備本部班')
            ->assertSee('🏛️ 本部')
            ->assertSee('id="section-form-is-headquarters"', false);

        $updateRes = $this->put(route('sections.update', $created), [
            'name' => '予備本部班',
            'section_type' => SectionType::FullDay->value,
            'color' => 'indigo',
            'icon' => '🏛️',
            'is_headquarters' => '0',
            'is_active' => '1',
        ]);

        $updateRes->assertRedirect();
        $this->assertDatabaseHas('sections', [
            'id' => $created->id,
            'is_headquarters' => false,
        ]);
    }

    public function test_admin_can_attach_update_fixed_flag_and_detach_section_staff(): void
    {
        $staff = Staff::factory()->create(['name' => '当日 飛び込み', 'is_active' => true]);

        $attachRes = $this->actingAs($this->admin)->post(
            route('assignments.section-staff.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'edition_section_id' => $this->targetSection->id,
                'staff_id' => $staff->id,
                'role' => SectionStaffRole::Member->value,
                'is_day_of' => true,
                'is_fixed' => false,
                'target_date' => $this->targetDate,
            ]
        );

        $attachRes->assertRedirect();
        $this->assertDatabaseHas('edition_section_staff', [
            'edition_section_id' => $this->targetSection->id,
            'staff_id' => $staff->id,
            'role' => SectionStaffRole::Member->value,
            'is_day_of' => true,
            'is_fixed' => false,
        ]);

        $assignment = EditionSectionStaff::where('edition_section_id', $this->targetSection->id)
            ->where('staff_id', $staff->id)
            ->firstOrFail();

        $this->actingAs($this->admin)->patch(
            route('assignments.section-staff.update', $assignment),
            ['is_fixed' => true]
        )->assertRedirect();

        $this->assertDatabaseHas('edition_section_staff', [
            'id' => $assignment->id,
            'is_fixed' => true,
        ]);

        $this->actingAs($this->admin)->delete(
            route('assignments.section-staff.destroy', $assignment)
        )->assertRedirect();

        $this->assertDatabaseMissing('edition_section_staff', [
            'id' => $assignment->id,
        ]);
    }

    public function test_hq_membership_forces_flexible_mobility(): void
    {
        $staff = Staff::factory()->create(['is_active' => true]);

        $this->actingAs($this->admin)->post(
            route('assignments.section-staff.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'edition_section_id' => $this->hqSection->id,
                'staff_id' => $staff->id,
                'role' => SectionStaffRole::Member->value,
                'is_day_of' => false,
                'is_fixed' => true,
            ]
        )->assertRedirect();

        $this->assertDatabaseHas('edition_section_staff', [
            'edition_section_id' => $this->hqSection->id,
            'staff_id' => $staff->id,
            'is_fixed' => false,
        ]);
    }

    public function test_viewer_cannot_modify_section_staff_or_dispatches(): void
    {
        $staff = Staff::factory()->create(['is_active' => true]);
        $this->hqSection->staffAssignments()->create([
            'staff_id' => $staff->id,
            'role' => SectionStaffRole::Member->value,
            'is_day_of' => false,
            'is_fixed' => false,
        ]);

        $this->actingAs($this->viewer)->post(
            route('assignments.section-staff.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'edition_section_id' => $this->targetSection->id,
                'staff_id' => $staff->id,
                'role' => SectionStaffRole::Member->value,
            ]
        )->assertForbidden();

        $this->actingAs($this->viewer)->post(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_section_id' => $this->hqMaster->id,
                'target_section_id' => $this->targetMaster->id,
                'staff_ids' => [$staff->id],
            ]
        )->assertForbidden();
    }

    public function test_admin_can_dispatch_multiple_hq_staff_link_request_and_return(): void
    {
        $hqMemberA = Staff::factory()->create(['name' => '本部 要員A', 'is_active' => true]);
        $hqMemberB = Staff::factory()->create(['name' => '本部 要員B', 'is_active' => true]);
        $requester = Staff::factory()->create(['name' => '警備班長', 'is_active' => true]);

        $assignmentA = $this->hqSection->staffAssignments()->create([
            'staff_id' => $hqMemberA->id,
            'role' => SectionStaffRole::Member->value,
            'is_day_of' => false,
            'is_fixed' => false,
        ]);
        $this->hqSection->staffAssignments()->create([
            'staff_id' => $hqMemberB->id,
            'role' => SectionStaffRole::Member->value,
            'is_day_of' => false,
            'is_fixed' => false,
        ]);

        $sectionRequest = SectionRequest::create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $this->targetMaster->id,
            'target_date' => $this->targetDate,
            'requested_by_staff_id' => $requester->id,
            'request_type' => SectionRequestType::Staffing->value,
            'requested_count' => 2,
            'reason' => '混雑対応応援',
            'status' => SectionRequestStatus::Pending->value,
        ]);

        $dispatchRes = $this->actingAs($this->admin)->post(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_section_id' => $this->hqMaster->id,
                'target_section_id' => $this->targetMaster->id,
                'staff_ids' => [$hqMemberA->id, $hqMemberB->id],
                'section_request_id' => $sectionRequest->id,
                'notes' => '北ゲートへ応援',
            ]
        );

        $dispatchRes->assertRedirect(route('assignments.index', [
            'festival_edition_id' => $this->edition->id,
            'date' => $this->targetDate,
            'tab' => 'dispatch',
        ]));

        $this->assertDatabaseHas('section_dispatches', [
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
            'source_section_id' => $this->hqMaster->id,
            'target_section_id' => $this->targetMaster->id,
            'staff_id' => $hqMemberA->id,
            'section_request_id' => $sectionRequest->id,
            'status' => SectionDispatchStatus::Dispatched->value,
            'notes' => '北ゲートへ応援',
        ]);
        $this->assertDatabaseHas('section_requests', [
            'id' => $sectionRequest->id,
            'status' => SectionRequestStatus::Approved->value,
        ]);

        // 応援中のスタッフを解除しようとすると拒否されること
        $this->actingAs($this->admin)
            ->from(route('assignments.index', ['festival_edition_id' => $this->edition->id]))
            ->delete(route('assignments.section-staff.destroy', $assignmentA))
            ->assertRedirect()
            ->assertSessionHas('error');

        $dispatchA = SectionDispatch::where('staff_id', $hqMemberA->id)->firstOrFail();

        $this->actingAs($this->admin)->patch(
            route('assignments.dispatches.return', $dispatchA)
        )->assertRedirect(route('assignments.index', [
            'festival_edition_id' => $this->edition->id,
            'date' => $this->targetDate,
            'tab' => 'dispatch',
        ]));

        $dispatchA->refresh();
        $this->assertSame(SectionDispatchStatus::Returned->value, $dispatchA->status);
        $this->assertNotNull($dispatchA->returned_at);

        // 返却後は再度派遣可能
        $this->actingAs($this->admin)->post(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_section_id' => $this->hqMaster->id,
                'target_section_id' => $this->timeSlotMaster->id,
                'staff_ids' => [$hqMemberA->id],
            ]
        )->assertRedirect();
        $this->assertSame(2, SectionDispatch::where('staff_id', $hqMemberA->id)->count());
    }

    public function test_flexible_other_section_member_can_be_dispatched_while_fixed_leader_absent_and_wrong_section_are_rejected(): void
    {
        $flexMember = Staff::factory()->create(['name' => '流動メンバー', 'is_active' => true]);
        $fixedMember = Staff::factory()->create(['name' => '専任固定メンバー', 'is_active' => true]);
        $leader = Staff::factory()->create(['name' => '班長さん', 'is_active' => true]);
        $absentMember = Staff::factory()->create(['name' => '欠席メンバー', 'is_active' => true]);

        $this->timeSlotSection->staffAssignments()->create([
            'staff_id' => $flexMember->id,
            'role' => SectionStaffRole::Member->value,
            'is_fixed' => false,
        ]);
        $this->targetSection->staffAssignments()->create([
            'staff_id' => $fixedMember->id,
            'role' => SectionStaffRole::Member->value,
            'is_fixed' => true,
        ]);
        $this->targetSection->staffAssignments()->create([
            'staff_id' => $leader->id,
            'role' => SectionStaffRole::Leader->value,
            'is_fixed' => false,
        ]);
        $this->hqSection->staffAssignments()->create([
            'staff_id' => $absentMember->id,
            'role' => SectionStaffRole::Member->value,
            'is_fixed' => false,
        ]);
        StaffDayCheckin::factory()->absent()->create([
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
            'staff_id' => $absentMember->id,
            'attendance_status' => StaffAttendanceStatus::Absent->value,
        ]);

        // 他班の流動可メンバーは一時応援派遣可能
        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_section_id' => $this->timeSlotMaster->id,
                'target_section_id' => $this->targetMaster->id,
                'staff_ids' => [$flexMember->id],
            ]
        )->assertCreated();

        // 専任固定メンバーの派遣は不可
        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_section_id' => $this->targetMaster->id,
                'target_section_id' => $this->timeSlotMaster->id,
                'staff_ids' => [$fixedMember->id],
            ]
        )->assertStatus(422);

        // 班長の派遣は不可
        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_section_id' => $this->targetMaster->id,
                'target_section_id' => $this->timeSlotMaster->id,
                'staff_ids' => [$leader->id],
            ]
        )->assertStatus(422);

        // 当日欠席メンバーの派遣は不可
        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_section_id' => $this->hqMaster->id,
                'target_section_id' => $this->targetMaster->id,
                'staff_ids' => [$absentMember->id],
            ]
        )->assertStatus(422);

        // 別班メンバーの派遣元詐称は不可
        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_section_id' => $this->hqMaster->id,
                'target_section_id' => $this->targetMaster->id,
                'staff_ids' => [$fixedMember->id],
            ]
        )->assertStatus(422);

        // 同日の二重応援派遣は不可
        $this->actingAs($this->admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $this->edition->id,
                'target_date' => $this->targetDate,
                'source_section_id' => $this->timeSlotMaster->id,
                'target_section_id' => $this->hqMaster->id,
                'staff_ids' => [$flexMember->id],
            ]
        )->assertStatus(422);
    }

    public function test_dispatch_rejects_member_currently_busy_on_section_task(): void
    {
        $busyMember = Staff::factory()->create(['name' => '稼働中メンバー', 'is_active' => true]);
        $this->timeSlotSection->staffAssignments()->create([
            'staff_id' => $busyMember->id,
            'role' => SectionStaffRole::Member->value,
            'is_fixed' => false,
        ]);

        $group = TaskGroup::factory()->create(['section_id' => $this->timeSlotMaster->id]);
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
                'source_section_id' => $this->timeSlotMaster->id,
                'target_section_id' => $this->targetMaster->id,
                'staff_ids' => [$busyMember->id],
            ]
        )->assertStatus(422);
    }
}
