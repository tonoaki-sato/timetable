<?php

namespace Tests\Feature;

use App\Enums\SectionType;
use App\Enums\TaskType;
use App\Models\Section;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskGroupSectionAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    public function test_can_assign_reassign_and_unassign_section_after_group_creation(): void
    {
        $group = TaskGroup::factory()->unassigned()->create(['name' => 'ちょうちん']);
        $task = Task::factory()->forGroup($group)->routine()->create(['title' => '掲揚・管理']);
        $fullDaySection = Section::factory()->create(['name' => '本部', 'section_type' => SectionType::FullDay->value]);
        $timeSlotSection = Section::factory()->create(['name' => 'ちょうちん班', 'section_type' => SectionType::TimeSlot->value]);

        // 1. 終日班へ後付け割当（定常のまま維持）
        $this->actingAs($this->admin)
            ->patchJson(route('task-groups.assign-section', $group), ['section_id' => $fullDaySection->id])
            ->assertOk()
            ->assertJson(['success' => true, 'normalized_count' => 0]);

        $this->assertSame($fullDaySection->id, $group->fresh()->section_id);
        $this->assertSame(TaskType::Routine->value, $task->fresh()->task_type);

        // 2. 個別時間帯担当班へ付替（配下定常タスクが自動的にスポットへ変換）
        $this->actingAs($this->admin)
            ->patchJson(route('task-groups.assign-section', $group), ['section_id' => $timeSlotSection->id])
            ->assertOk()
            ->assertJson(['success' => true, 'normalized_count' => 1]);

        $this->assertSame($timeSlotSection->id, $group->fresh()->section_id);
        $this->assertSame(TaskType::Spot->value, $task->fresh()->task_type);

        // 3. 担当班割当を解除して未割当状態へ戻す
        $this->actingAs($this->admin)
            ->patchJson(route('task-groups.assign-section', $group), ['section_id' => null])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertNull($group->fresh()->section_id);
    }
}
