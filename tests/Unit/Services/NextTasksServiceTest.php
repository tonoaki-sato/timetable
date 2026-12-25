<?php

namespace Tests\Unit\Services;

use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Services\NextTasksService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NextTasksServiceTest extends TestCase
{
    use RefreshDatabase;

    private NextTasksService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(NextTasksService::class);
    }

    public function test_returns_non_main_event_day_context_when_no_timetable_and_no_tasks_for_today(): void
    {
        Timetable::factory()->create([
            'target_date' => '2026-10-11',
        ]);

        $now = Carbon::create(2026, 10, 28, 10, 25, 0, 'Asia/Tokyo');
        $context = $this->service->getCurrentContext($now);

        $this->assertFalse($context->isMainEventDay);
        $this->assertNull($context->activeTimetable);
        $this->assertTrue($context->tasks->isEmpty());
        $this->assertSame(0, $context->totalNextCount);
        $this->assertNull($context->nextStartTimeLabel);
        $this->assertNull($context->remainingTimeLabel);
        $this->assertSame(route('tasks.index', ['date' => '2026-10-28']), $context->actionUrl);
    }

    public function test_returns_upcoming_tasks_even_when_no_timetable_exists_for_today(): void
    {
        $group = TaskGroup::factory()->unassigned()->create(['name' => '前日設営']);
        $task = Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '看板設置',
            'start_at' => '2026-10-28 11:00:00',
            'end_at' => '2026-10-28 12:00:00',
        ]);

        $now = Carbon::create(2026, 10, 28, 10, 25, 0, 'Asia/Tokyo');
        $context = $this->service->getCurrentContext($now);

        $this->assertFalse($context->isMainEventDay);
        $this->assertNull($context->activeTimetable);
        $this->assertSame([$task->id], $context->tasks->pluck('id')->all());
        $this->assertSame('11:00', $context->nextStartTimeLabel);
        $this->assertSame('あと 35分後 開始', $context->remainingTimeLabel);
        $this->assertSame(route('tasks.index', ['date' => '2026-10-28']), $context->actionUrl);
    }

    public function test_extracts_only_future_tasks_sorted_and_calculates_countdown(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'target_date' => '2026-10-11',
        ]);

        $master = Section::factory()->create();
        $eSection = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $master->id,
        ]);
        $group = TaskGroup::factory()->create(['section_id' => $master->id]);

        // 1. 現在進行中・開始時刻過去のタスク -> 除外
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '現在時間帯タスク',
            'start_at' => '2026-10-11 10:00:00',
            'end_at' => '2026-10-11 11:00:00',
        ]);

        // 2. 11:00開始・通常タスク -> 抽出（2番目）
        $task11Normal = Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '11時通常タスク',
            'start_at' => '2026-10-11 11:00:00',
            'end_at' => '2026-10-11 12:00:00',
            'is_critical' => false,
        ]);

        // 3. 11:00開始・最優先タスク -> 抽出（1番目）
        $task11Critical = Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '11時最優先タスク',
            'start_at' => '2026-10-11 11:00:00',
            'end_at' => '2026-10-11 12:00:00',
            'is_critical' => true,
        ]);

        // 4. 12:00開始・最優先タスク -> 抽出（3番目）
        $task12Critical = Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '12時最優先タスク',
            'start_at' => '2026-10-11 12:00:00',
            'end_at' => '2026-10-11 13:00:00',
            'is_critical' => true,
        ]);

        $now = Carbon::create(2026, 10, 11, 10, 25, 0, 'Asia/Tokyo');
        $context = $this->service->getCurrentContext($now);

        $this->assertTrue($context->isMainEventDay);
        $this->assertSame(3, $context->totalNextCount);
        $this->assertSame('11:00', $context->nextStartTimeLabel);
        $this->assertSame('あと 35分後 開始', $context->remainingTimeLabel);
        $this->assertSame([
            $task11Critical->id,
            $task11Normal->id,
            $task12Critical->id,
        ], $context->tasks->pluck('id')->all());
        $this->assertSame($eSection->id, $context->tasks->first()?->getAttribute('context_edition_section')?->id);
    }

    public function test_limits_tasks_to_default_six_and_formats_multi_hour_countdown(): void
    {
        $timetable = Timetable::factory()->create([
            'target_date' => '2026-10-11',
        ]);

        $group = TaskGroup::factory()->create();

        for ($i = 1; $i <= 8; $i++) {
            Task::factory()->create([
                'task_group_id' => $group->id,
                'title' => "タスク{$i}",
                'start_at' => '2026-10-11 12:00:00',
                'end_at' => '2026-10-11 13:00:00',
            ]);
        }

        $now = Carbon::create(2026, 10, 11, 10, 15, 0, 'Asia/Tokyo');
        $context = $this->service->getCurrentContext($now);

        $this->assertSame(8, $context->totalNextCount);
        $this->assertCount(6, $context->tasks);
        $this->assertSame('12:00', $context->nextStartTimeLabel);
        $this->assertSame('あと 1時間45分後 開始', $context->remainingTimeLabel);
    }
}
