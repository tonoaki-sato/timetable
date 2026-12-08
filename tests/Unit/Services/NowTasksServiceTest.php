<?php

namespace Tests\Unit\Services;

use App\Models\Lane;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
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
        $this->service = new NowTasksService;
    }

    public function test_returns_non_main_event_day_context_when_no_timetable_for_today(): void
    {
        Timetable::factory()->create([
            'target_date' => '2026-10-11',
            'status' => 'active',
        ]);

        $now = Carbon::create(2026, 10, 28, 10, 15, 0, 'Asia/Tokyo');
        $context = $this->service->getCurrentContext($now);

        $this->assertFalse($context->isMainEventDay);
        $this->assertNull($context->activeTimetable);
        $this->assertTrue($context->tasks->isEmpty());
        $this->assertSame('10:15', $context->currentTimeLabel);
        $this->assertSame(route('timetables.index'), $context->actionUrl);
    }

    public function test_extracts_in_progress_and_current_time_slot_not_started_tasks(): void
    {
        $timetable = Timetable::factory()->create([
            'target_date' => '2026-10-11',
            'status' => 'active',
        ]);

        $master = Lane::factory()->create([
            'name' => 'カラーコーン',
        ]);
        $lane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $master->id,
        ]);

        // 1. 時間帯内の未着手タスク -> 抽出対象
        // 1. 現在時刻がstart_time..end_time内のタスク -> 抽出対象
        $taskInWindow = TimetableTask::factory()->create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '時間帯内タスク',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
        ]);

        // 2. 過去時間帯のタスク -> 除外
        TimetableTask::factory()->create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '過去時間帯タスク',
            'start_time' => '08:00:00',
            'end_time' => '09:30:00',
        ]);

        // 3. 未来時間帯のタスク -> 除外
        TimetableTask::factory()->create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '未来時間帯タスク',
            'start_time' => '11:00:00',
            'end_time' => '12:00:00',
        ]);

        // 4. 境界時刻（10:15終了ちょうど）のタスク -> 除外
        TimetableTask::factory()->create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '終了境界タスク',
            'start_time' => '09:30:00',
            'end_time' => '10:15:00',
        ]);

        $now = Carbon::create(2026, 10, 11, 10, 15, 0, 'Asia/Tokyo');
        $context = $this->service->getCurrentContext($now);

        $this->assertTrue($context->isMainEventDay);
        $this->assertSame($timetable->id, $context->activeTimetable?->id);
        $this->assertCount(1, $context->tasks);

        $extractedIds = $context->tasks->pluck('id')->all();
        $this->assertSame([$taskInWindow->id], $extractedIds);
    }

    public function test_sorts_tasks_by_critical_then_start_time(): void
    {
        $timetable = Timetable::factory()->create([
            'target_date' => '2026-10-11',
            'status' => 'active',
        ]);

        $lane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
        ]);

        $normalLate = TimetableTask::factory()->create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '通常・遅い開始',
            'start_time' => '10:10:00',
            'end_time' => '11:00:00',
            'is_critical' => false,
        ]);

        $normalEarly = TimetableTask::factory()->create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '通常・早い開始',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'is_critical' => false,
        ]);

        $criticalLate = TimetableTask::factory()->create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '最優先・遅い開始',
            'start_time' => '10:05:00',
            'end_time' => '11:00:00',
            'is_critical' => true,
        ]);

        $criticalEarly = TimetableTask::factory()->create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '最優先・早い開始',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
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
