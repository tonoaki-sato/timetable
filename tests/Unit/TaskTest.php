<?php

namespace Tests\Unit;

use App\Enums\TaskType;
use App\Models\Lane;
use App\Models\Task;
use App\Models\TaskGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_resolves_lane_through_task_group(): void
    {
        $lane = Lane::factory()->create(['name' => '衛生']);
        $group = TaskGroup::factory()->forLane($lane)->create(['name' => 'ゴミ箱管理']);
        $task = Task::factory()->forGroup($group)->routine()->create();

        $this->assertTrue($task->isRoutine());
        $this->assertFalse($task->isSpot());
        $this->assertSame(TaskType::Routine, $task->task_type_enum);
        $this->assertSame($lane->id, $task->resolvedLane()?->id);
    }

    public function test_multi_day_task_overlaps_both_dates_and_clips_time_range(): void
    {
        $group = TaskGroup::factory()->unassigned()->create();
        $task = Task::factory()->forGroup($group)->create([
            'title' => '夜間警備',
            'start_at' => '2026-10-10 22:00:00',
            'end_at' => '2026-10-11 02:00:00',
        ]);

        $this->assertTrue($task->isMultiDay());
        $this->assertTrue(Task::overlappingDate('2026-10-10')->whereKey($task->id)->exists());
        $this->assertTrue(Task::overlappingDate('2026-10-11')->whereKey($task->id)->exists());
        $this->assertFalse(Task::overlappingDate('2026-10-12')->whereKey($task->id)->exists());

        $this->assertSame(['start' => '22:00', 'end' => '24:00'], $task->clippedTimeRangeForDate('2026-10-10'));
        $this->assertSame(['start' => '00:00', 'end' => '02:00'], $task->clippedTimeRangeForDate('2026-10-11'));
        $this->assertSame('10/10 22:00〜10/11 02:00', $task->presenter()->timeRange());
    }
}
