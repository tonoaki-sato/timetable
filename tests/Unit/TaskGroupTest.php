<?php

namespace Tests\Unit;

use App\Models\Section;
use App\Models\Task;
use App\Models\TaskGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskGroupTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_exist_without_assigned_section(): void
    {
        $group = TaskGroup::factory()->unassigned()->create([
            'name' => 'ちょうちん',
        ]);

        $this->assertTrue($group->isUnassigned());
        $this->assertFalse($group->isAssignedToSection());
        $this->assertNull($group->section);
        $this->assertSame('担当班未設定', $group->presenter()->sectionLabel());
    }

    public function test_scopes_filter_assigned_and_unassigned_groups(): void
    {
        $section = Section::factory()->create(['name' => 'ちょうちん班']);
        $assigned = TaskGroup::factory()->forSection($section)->create(['name' => '割当済']);
        $unassigned = TaskGroup::factory()->unassigned()->create(['name' => '未割当']);

        $this->assertEquals([$assigned->id], TaskGroup::assigned()->pluck('id')->all());
        $this->assertEquals([$unassigned->id], TaskGroup::unassigned()->pluck('id')->all());
    }

    public function test_orders_child_tasks_chronologically(): void
    {
        $group = TaskGroup::factory()->unassigned()->create();
        $late = Task::factory()->forGroup($group)->forDate('2026-10-11', '17:00', '18:00')->create(['title' => '降納']);
        $early = Task::factory()->forGroup($group)->forDate('2026-10-10', '14:00', '15:00')->create(['title' => '前日運搬']);

        $this->assertEquals([$early->id, $late->id], $group->tasks->pluck('id')->all());
    }
}
