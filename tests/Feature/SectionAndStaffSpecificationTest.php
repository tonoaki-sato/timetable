<?php

namespace Tests\Feature;

use App\Enums\SectionDispatchStatus;
use App\Enums\SectionStaffRole;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\SectionRequest;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SectionAndStaffSpecificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_section_leader_and_fixed_staff_persist_without_task_level_assignments(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create();
        $timetable = Timetable::factory()->active()->create([
            'festival_edition_id' => $edition->id,
            'created_by' => $admin->id,
        ]);

        $leader = Staff::factory()->create(['name' => '班長 太郎']);
        $fixedStaff1 = Staff::factory()->create(['name' => '固定 一郎']);
        $fixedStaff2 = Staff::factory()->create(['name' => '固定 二郎']);

        $masterSection = Section::factory()->create([
            'name' => 'カラーコーン',
            'color' => 'amber',
            'icon' => '🔺',
        ]);
        $section = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
        ]);

        $group = TaskGroup::factory()->create(['section_id' => $masterSection->id]);
        $dateStr = $timetable->target_date->format('Y-m-d');
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => 'コーン搬入',
            'start_at' => "{$dateStr} 08:00:00",
            'end_at' => "{$dateStr} 09:00:00",
        ]);

        $response = $this->actingAs($admin)->put(route('assignments.sections.update', $section), [
            'leader_staff_ids' => [$leader->id],
            'member_staff_ids' => [$fixedStaff1->id, $fixedStaff2->id],
            'sync_assignments' => '1',
        ]);

        $response->assertRedirect(route('assignments.index', ['festival_edition_id' => $edition->id, 'tab' => 'planning']));

        $section->refresh();
        $this->assertTrue($section->isLedBy($leader->id));
        $this->assertEqualsCanonicalizing(
            [$leader->id, $fixedStaff1->id, $fixedStaff2->id],
            $section->staffAssignments()->pluck('staff_id')->all()
        );
    }

    public function test_hq_temporary_dispatch_supports_other_section_without_removing_fixed_membership(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create();
        $timetable = Timetable::factory()->active()->create([
            'festival_edition_id' => $edition->id,
            'created_by' => $admin->id,
        ]);
        $dateStr = $timetable->target_date->format('Y-m-d');

        $hqLeader = Staff::factory()->create(['name' => '本部班長']);
        $hqMember = Staff::factory()->create(['name' => '本部待機員']);
        $hqMaster = Section::factory()->headquarters()->create(['name' => '本部']);
        $hqSection = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $hqMaster->id,
        ]);
        $hqSection->staffAssignments()->create([
            'staff_id' => $hqLeader->id,
            'role' => SectionStaffRole::Leader->value,
        ]);
        $hqSection->staffAssignments()->create([
            'staff_id' => $hqMember->id,
            'role' => SectionStaffRole::Member->value,
            'is_fixed' => false,
        ]);

        $targetMaster = Section::factory()->create(['name' => '巡回']);
        EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $targetMaster->id,
        ]);

        $response = $this->actingAs($admin)->postJson(
            route('assignments.dispatches.store'),
            [
                'festival_edition_id' => $edition->id,
                'target_date' => $dateStr,
                'source_section_id' => $hqMaster->id,
                'target_section_id' => $targetMaster->id,
                'staff_ids' => [$hqMember->id],
                'notes' => '巡回応援',
            ]
        );

        $response->assertCreated()->assertJson(['success' => true]);

        $this->assertDatabaseHas('section_dispatches', [
            'festival_edition_id' => $edition->id,
            'target_date' => $dateStr,
            'source_section_id' => $hqMaster->id,
            'target_section_id' => $targetMaster->id,
            'staff_id' => $hqMember->id,
            'status' => SectionDispatchStatus::Dispatched->value,
        ]);
        // 本部所属メンバーは維持されたままであること
        $this->assertTrue($hqSection->staffAssignments()->where('staff_id', $hqMember->id)->exists());
    }

    public function test_section_leader_can_submit_section_staffing_and_equipment_requests_and_admin_resolves(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create();
        $timetable = Timetable::factory()->active()->create([
            'festival_edition_id' => $edition->id,
            'created_by' => $admin->id,
        ]);
        $dateStr = $timetable->target_date->format('Y-m-d');
        $leader = Staff::factory()->create(['name' => '班長 佐藤', 'is_active' => true]);

        $master = Section::factory()->create(['name' => '給水設備']);
        $section = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $master->id,
        ]);
        $section->staffAssignments()->create([
            'staff_id' => $leader->id,
            'role' => SectionStaffRole::Leader->value,
        ]);

        // 1. 班長が人員不足のため管理者へ班単位の応援要請を送信
        $staffingResponse = $this->postJson(route('staff.myshift.section-requests.store', [
            'token' => $leader->access_token,
            'editionSection' => $section->id,
        ]), [
            'target_date' => $dateStr,
            'request_type' => 'staffing',
            'requested_count' => 2,
            'reason' => '重機搬入のため2名増員をお願いします',
        ]);

        $staffingResponse->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('section_requests', [
            'festival_edition_id' => $edition->id,
            'section_id' => $master->id,
            'target_date' => $dateStr,
            'requested_by_staff_id' => $leader->id,
            'request_type' => 'staffing',
            'requested_count' => 2,
            'status' => 'pending',
        ]);

        // 2. 班長が必要機材を申請
        $equipmentResponse = $this->postJson(route('staff.myshift.section-requests.store', [
            'token' => $leader->access_token,
            'editionSection' => $section->id,
        ]), [
            'target_date' => $dateStr,
            'request_type' => 'equipment',
            'requested_count' => 4,
            'equipment_name' => '大型台車',
            'reason' => '本陣裏で受け取り希望',
        ]);

        $equipmentResponse->assertOk()->assertJson(['success' => true]);
        $equipmentRequest = SectionRequest::where('request_type', 'equipment')->firstOrFail();
        $this->assertSame('大型台車', $equipmentRequest->equipment_name);

        // 3. 管理者が要請・申請を承認し、完了まで遷移させて件数同期も検証
        $approveResponse = $this->actingAs($admin)->patchJson(route('section-requests.update-status', $equipmentRequest), [
            'status' => 'approved',
        ]);

        $approveResponse->assertOk()->assertJson([
            'success' => true,
            'id' => $equipmentRequest->id,
            'status' => 'approved',
            'pending_count' => 2,
            'timetable_pending_count' => 2,
        ]);

        $resolveResponse = $this->actingAs($admin)->patchJson(route('section-requests.update-status', $equipmentRequest), [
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

    public function test_manual_page_displays_section_leader_and_fixed_hq_dispatch_specification(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $response = $this->actingAs($admin)->get(route('manual.index'));

        $response->assertOk()
            ->assertSee('班（レーン）・班長・固定スタッフ／本部応援メンバー運用仕様')
            ->assertSee('固定スタッフ（Fixed Staff）')
            ->assertSee('本部応援メンバー（Temporary HQ Dispatch）');
    }
}
