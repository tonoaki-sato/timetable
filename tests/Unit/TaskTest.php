<?php

namespace Tests\Unit;

use App\Enums\TaskType;
use App\Models\Section;
use App\Models\Task;
use App\Models\TaskGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_resolves_section_through_task_group(): void
    {
        $section = Section::factory()->create(['name' => '衛生']);
        $group = TaskGroup::factory()->forSection($section)->create(['name' => 'ゴミ箱管理']);
        $task = Task::factory()->forGroup($group)->routine()->create();

        $this->assertTrue($task->isRoutine());
        $this->assertFalse($task->isSpot());
        $this->assertSame(TaskType::Routine, $task->task_type_enum);
        $this->assertSame($section->id, $task->resolvedSection()?->id);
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

    public function test_required_people_count_presentation_and_modal_payload(): void
    {
        $group = TaskGroup::factory()->unassigned()->create();

        $unset = Task::factory()->forGroup($group)->create();
        $this->assertFalse($unset->hasRequiredPeopleCount());
        $this->assertNull($unset->presenter()->requiredPeopleLabel());
        $this->assertSame('未設定', $unset->presenter()->requiredPeopleDisplayLabel());
        $unsetPayload = $unset->presenter()->toModalPayload();
        $this->assertNull($unsetPayload['required_people_count']);
        $this->assertFalse($unsetPayload['is_at_least']);
        $this->assertNull($unsetPayload['required_people_label']);

        $exact = Task::factory()->forGroup($group)->withRequiredPeople(2, false)->create();
        $this->assertTrue($exact->hasRequiredPeopleCount());
        $this->assertSame('2名', $exact->presenter()->requiredPeopleLabel());
        $this->assertSame('2名', $exact->presenter()->requiredPeopleDisplayLabel());
        $exactPayload = $exact->presenter()->toModalPayload();
        $this->assertSame(2, $exactPayload['required_people_count']);
        $this->assertFalse($exactPayload['is_at_least']);
        $this->assertSame('2名', $exactPayload['required_people_label']);

        $atLeast = Task::factory()->forGroup($group)->withRequiredPeople(3, true)->create();
        $this->assertTrue($atLeast->hasRequiredPeopleCount());
        $this->assertSame('3名以上', $atLeast->presenter()->requiredPeopleLabel());
        $this->assertSame('3名以上', $atLeast->presenter()->requiredPeopleDisplayLabel());
        $atLeastPayload = $atLeast->presenter()->toModalPayload();
        $this->assertSame(3, $atLeastPayload['required_people_count']);
        $this->assertTrue($atLeastPayload['is_at_least']);
        $this->assertSame('3名以上', $atLeastPayload['required_people_label']);
    }
}
