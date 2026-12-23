<?php

namespace Tests\Feature;

use App\Models\Section;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskGroupManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    public function test_can_create_update_and_reorder_task_groups_without_timetable_or_section(): void
    {
        $response = $this->actingAs($this->admin)->post(route('task-groups.store'), [
            'name' => 'ちょうちん',
            'section_id' => '',
            'color' => 'red',
            'icon' => '🏮',
            'description' => '前日搬入から2日目降納まで',
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('task_groups', [
            'name' => 'ちょうちん',
            'section_id' => null,
            'color' => 'red',
            'icon' => '🏮',
        ]);

        $groupA = TaskGroup::where('name', 'ちょうちん')->firstOrFail();
        $groupB = TaskGroup::factory()->unassigned()->create(['name' => 'カラーコーン']);

        $this->actingAs($this->admin)
            ->put(route('task-groups.update', $groupA), [
                'name' => 'ちょうちん運営',
                'color' => 'orange',
                'icon' => '🏮',
                'description' => '更新後説明',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('task_groups', [
            'id' => $groupA->id,
            'name' => 'ちょうちん運営',
            'color' => 'orange',
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('task-groups.reorder'), [
                'task_group_ids' => [$groupB->id, $groupA->id],
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertLessThan($groupA->fresh()->display_order, $groupB->fresh()->display_order);
    }

    public function test_delete_group_blocks_when_tasks_exist_and_supports_migrate_or_cascade(): void
    {
        $source = TaskGroup::factory()->unassigned()->create(['name' => '移行元']);
        $target = TaskGroup::factory()->unassigned()->create(['name' => '移行先']);
        $task = Task::factory()->forGroup($source)->create();

        // 戦略未指定はブロック
        $this->actingAs($this->admin)
            ->deleteJson(route('task-groups.destroy', $source))
            ->assertStatus(422)
            ->assertJson(['status' => 'blocked']);
        $this->assertDatabaseHas('task_groups', ['id' => $source->id]);

        // 移行して削除
        $this->actingAs($this->admin)
            ->deleteJson(route('task-groups.destroy', $source), [
                'migrate_to_task_group_id' => $target->id,
            ])
            ->assertOk()
            ->assertJson(['status' => 'migrated']);

        $this->assertDatabaseMissing('task_groups', ['id' => $source->id]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'task_group_id' => $target->id]);

        // カスケード削除
        $this->actingAs($this->admin)
            ->deleteJson(route('task-groups.destroy', $target), [
                'cascade_delete_tasks' => true,
            ])
            ->assertOk()
            ->assertJson(['status' => 'cascaded']);

        $this->assertDatabaseMissing('task_groups', ['id' => $target->id]);
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_cannot_delete_section_master_when_task_group_is_assigned(): void
    {
        $section = Section::factory()->create(['name' => '割当先班']);
        TaskGroup::factory()->forSection($section)->create(['name' => '割当済グループ']);

        $this->actingAs($this->admin)
            ->deleteJson(route('sections.destroy', $section))
            ->assertStatus(422);

        $this->assertDatabaseHas('sections', ['id' => $section->id]);
    }
}
