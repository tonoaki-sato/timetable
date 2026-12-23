<?php

namespace Tests\Feature;

use App\Enums\TaskGroupStaffRole;
use App\Models\EditionTaskGroupStaff;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\Staff;
use App\Models\TaskGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditionTaskGroupStaffTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private FestivalEdition $edition2026;

    private FestivalEdition $edition2027;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->edition2026 = FestivalEdition::factory()->create(['year' => 2026, 'name' => '第34回（2026）']);
        $this->edition2027 = FestivalEdition::factory()->create(['year' => 2027, 'name' => '第35回（2027）']);
    }

    public function test_unassigned_task_group_can_have_edition_staff_and_remains_intact_when_section_changes(): void
    {
        $staffA = Staff::factory()->create(['name' => '2026年担当', 'is_active' => true]);
        $staffB = Staff::factory()->create(['name' => '2027年担当', 'is_active' => true]);
        $group = TaskGroup::factory()->create(['name' => '新規企画グループ', 'section_id' => null]);

        // 班未割当のまま2026年担当者を割当（疎結合）
        $this->actingAs($this->admin)->post(route('assignments.task-group-staff.store'), [
            'festival_edition_id' => $this->edition2026->id,
            'task_group_id' => $group->id,
            'staff_id' => $staffA->id,
            'role' => TaskGroupStaffRole::Lead->value,
        ])->assertRedirect();

        // 2027年には別の担当者を割当
        $this->actingAs($this->admin)->post(route('assignments.task-group-staff.store'), [
            'festival_edition_id' => $this->edition2027->id,
            'task_group_id' => $group->id,
            'staff_id' => $staffB->id,
            'role' => TaskGroupStaffRole::Lead->value,
        ])->assertRedirect();

        // タスクグループの担当班を後から設定・変更しても年次担当は破損しない
        $section1 = Section::factory()->create(['name' => '班A']);
        $section2 = Section::factory()->create(['name' => '班B']);
        $group->update(['section_id' => $section1->id]);
        $group->update(['section_id' => $section2->id]);

        $this->assertDatabaseHas('edition_task_group_staff', [
            'festival_edition_id' => $this->edition2026->id,
            'task_group_id' => $group->id,
            'staff_id' => $staffA->id,
            'role' => TaskGroupStaffRole::Lead->value,
        ]);
        $this->assertDatabaseHas('edition_task_group_staff', [
            'festival_edition_id' => $this->edition2027->id,
            'task_group_id' => $group->id,
            'staff_id' => $staffB->id,
            'role' => TaskGroupStaffRole::Lead->value,
        ]);

        // 重複割当はエラー
        $this->actingAs($this->admin)->postJson(route('assignments.task-group-staff.store'), [
            'festival_edition_id' => $this->edition2026->id,
            'task_group_id' => $group->id,
            'staff_id' => $staffA->id,
            'role' => TaskGroupStaffRole::Member->value,
        ])->assertStatus(422);

        // 解除
        $assignment = EditionTaskGroupStaff::where('festival_edition_id', $this->edition2026->id)->firstOrFail();
        $this->actingAs($this->admin)->delete(route('assignments.task-group-staff.destroy', $assignment))
            ->assertRedirect();
        $this->assertDatabaseMissing('edition_task_group_staff', ['id' => $assignment->id]);
    }

    public function test_can_copy_common_task_group_staff_from_previous_edition(): void
    {
        $commonStaff = Staff::factory()->create(['is_active' => true]);
        $singleDayStaff = Staff::factory()->create(['is_active' => true]);
        $group = TaskGroup::factory()->create(['name' => 'ステージ進行']);

        EditionTaskGroupStaff::factory()->lead()->create([
            'festival_edition_id' => $this->edition2026->id,
            'task_group_id' => $group->id,
            'staff_id' => $commonStaff->id,
            'target_date' => null,
        ]);
        EditionTaskGroupStaff::factory()->create([
            'festival_edition_id' => $this->edition2026->id,
            'task_group_id' => $group->id,
            'staff_id' => $singleDayStaff->id,
            'target_date' => '2026-10-11',
        ]);

        $res = $this->actingAs($this->admin)->postJson(route('assignments.task-group-staff.copy-from'), [
            'source_edition_id' => $this->edition2026->id,
            'target_edition_id' => $this->edition2027->id,
        ]);

        $res->assertOk()
            ->assertJsonPath('copied_count', 1)
            ->assertJsonPath('skipped_count', 0);

        $this->assertDatabaseHas('edition_task_group_staff', [
            'festival_edition_id' => $this->edition2027->id,
            'task_group_id' => $group->id,
            'staff_id' => $commonStaff->id,
            'target_date' => null,
        ]);
        $this->assertDatabaseMissing('edition_task_group_staff', [
            'festival_edition_id' => $this->edition2027->id,
            'staff_id' => $singleDayStaff->id,
        ]);
    }
}
