<?php

namespace Tests\Unit\Services;

use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Services\NowTasksService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NowTasksServiceTest extends TestCase
{
    use RefreshDatabase;

    private NowTasksService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(NowTasksService::class);
    }

    public function test_returns_non_main_event_day_context_when_no_timetable_and_no_tasks_for_today(): void
    {
        Timetable::factory()->create([
            'target_date' => '2026-10-11',
        ]);

        $now = Carbon::create(2026, 10, 28, 10, 15, 0, 'Asia/Tokyo');
        $context = $this->service->getCurrentContext($now);

        $this->assertFalse($context->isMainEventDay);
        $this->assertNull($context->activeTimetable);
        $this->assertTrue($context->tasks->isEmpty());
        $this->assertSame('10:15', $context->currentTimeLabel);
        $this->assertSame(route('tasks.index', ['date' => '2026-10-28']), $context->actionUrl);
    }

    public function test_returns_ongoing_tasks_even_when_no_timetable_exists_for_today(): void
    {
        $group = TaskGroup::factory()->unassigned()->create(['name' => '事前準備']);
        $task = Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '前日資材確認',
            'start_at' => '2026-10-28 09:00:00',
            'end_at' => '2026-10-28 11:00:00',
        ]);

        $now = Carbon::create(2026, 10, 28, 10, 15, 0, 'Asia/Tokyo');
        $context = $this->service->getCurrentContext($now);

        $this->assertFalse($context->isMainEventDay);
        $this->assertNull($context->activeTimetable);
        $this->assertSame([$task->id], $context->tasks->pluck('id')->all());
        $this->assertSame(route('tasks.index', ['date' => '2026-10-28']), $context->actionUrl);
    }

    public function test_extracts_in_progress_tasks_and_attaches_context_edition_section(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'target_date' => '2026-10-11',
        ]);

        $master = Section::factory()->create([
            'name' => 'カラーコーン',
        ]);
        $eSection = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $master->id,
        ]);
        $group = TaskGroup::factory()->create(['section_id' => $master->id]);

        // 1. 現在日時が start_at..end_at 内のタスク -> 抽出対象
        $taskInWindow = Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '時間帯内タスク',
            'start_at' => '2026-10-11 10:00:00',
            'end_at' => '2026-10-11 11:00:00',
        ]);

        // 2. 過去時間帯のタスク -> 除外
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '過去時間帯タスク',
            'start_at' => '2026-10-11 08:00:00',
            'end_at' => '2026-10-11 09:30:00',
        ]);

        // 3. 未来時間帯のタスク -> 除外
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '未来時間帯タスク',
            'start_at' => '2026-10-11 11:00:00',
            'end_at' => '2026-10-11 12:00:00',
        ]);

        // 4. 境界時刻（10:15終了ちょうど）のタスク -> 除外
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '終了境界タスク',
            'start_at' => '2026-10-11 09:30:00',
            'end_at' => '2026-10-11 10:15:00',
        ]);

        $now = Carbon::create(2026, 10, 11, 10, 15, 0, 'Asia/Tokyo');
        $context = $this->service->getCurrentContext($now);

        $this->assertTrue($context->isMainEventDay);
        $this->assertSame($timetable->id, $context->activeTimetable?->id);
        $this->assertCount(1, $context->tasks);

        $this->assertSame([$taskInWindow->id], $context->tasks->pluck('id')->all());
        $this->assertSame($eSection->id, $context->tasks->first()?->getAttribute('context_edition_section')?->id);
        $this->assertSame(route('timetable.index', ['timetable_id' => $timetable->id]), $context->actionUrl);
    }

    public function test_sorts_tasks_by_critical_then_start_time(): void
    {
        $timetable = Timetable::factory()->create([
            'target_date' => '2026-10-11',
        ]);

        $master = Section::factory()->create();
        $group = TaskGroup::factory()->create(['section_id' => $master->id]);

        $normalLate = Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '通常・遅い開始',
            'start_at' => '2026-10-11 10:10:00',
            'end_at' => '2026-10-11 11:00:00',
            'is_critical' => false,
        ]);

        $normalEarly = Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '通常・早い開始',
            'start_at' => '2026-10-11 10:00:00',
            'end_at' => '2026-10-11 11:00:00',
            'is_critical' => false,
        ]);

        $criticalLate = Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '最優先・遅い開始',
            'start_at' => '2026-10-11 10:05:00',
            'end_at' => '2026-10-11 11:00:00',
            'is_critical' => true,
        ]);

        $criticalEarly = Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '最優先・早い開始',
            'start_at' => '2026-10-11 10:00:00',
            'end_at' => '2026-10-11 11:00:00',
            'is_critical' => true,
        ]);

        $now = Carbon::create(2026, 10, 11, 10, 15, 0, 'Asia/Tokyo');
        $context = $this->service->getCurrentContext($now);

        $this->assertSame([
            $criticalEarly->id,
            $criticalLate->id,
            $normalEarly->id,
            $normalLate->id,
        ], $context->tasks->pluck('id')->all());
    }
}
