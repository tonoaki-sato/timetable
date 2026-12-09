<?php

namespace Tests\Unit;

use App\Enums\TimetableStatus;
use App\Models\Timetable;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class TimetableTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * 開催日に基づいて状態・アイコン・完了判定が自動決定されること
     */
    public function test_status_is_automatically_resolved_from_target_date(): void
    {
        $now = Carbon::create(2026, 10, 17, 10, 0, 0, 'Asia/Tokyo');
        Carbon::setTestNow($now);

        $future = new Timetable(['target_date' => '2026-10-18']);
        $today = new Timetable(['target_date' => '2026-10-17']);
        $past = new Timetable(['target_date' => '2026-10-16']);
        $unset = new Timetable;

        $this->assertSame(TimetableStatus::Draft, $future->resolveStatus($now));
        $this->assertSame('draft', $future->status);
        $this->assertSame('🔵', $future->status_enum->icon());
        $this->assertFalse($future->isCompleted($now));

        $this->assertSame(TimetableStatus::Active, $today->resolveStatus($now));
        $this->assertSame('active', $today->status);
        $this->assertSame('🟢', $today->status_enum->icon());
        $this->assertTrue($today->is_active);
        $this->assertFalse($today->isCompleted($now));

        $this->assertSame(TimetableStatus::Completed, $past->resolveStatus($now));
        $this->assertSame('completed', $past->status);
        $this->assertSame('✅', $past->status_enum->icon());
        $this->assertTrue($past->isCompleted($now));

        $this->assertSame(TimetableStatus::Draft, $unset->resolveStatus($now));
    }

    /**
     * 道路予定の有無を正しく判定できること
     */
    public function test_has_road_periods(): void
    {
        $timetable = new Timetable;

        $timetable->road_periods = null;
        $this->assertFalse($timetable->hasRoadPeriods());

        $timetable->road_periods = [];
        $this->assertFalse($timetable->hasRoadPeriods());

        $timetable->road_periods = [
            ['start_time' => '', 'end_time' => '', 'label' => ''],
        ];
        $this->assertFalse($timetable->hasRoadPeriods());

        $timetable->road_periods = [
            ['start_time' => '10:00', 'end_time' => '18:00', 'label' => '通行止め', 'status' => 'closed'],
        ];
        $this->assertTrue($timetable->hasRoadPeriods());
    }

    /**
     * まつり運行予定の有無を正しく判定できること
     */
    public function test_has_festival_periods(): void
    {
        $timetable = new Timetable;

        $timetable->festival_periods = null;
        $this->assertFalse($timetable->hasFestivalPeriods());

        $timetable->festival_periods = [];
        $this->assertFalse($timetable->hasFestivalPeriods());

        $timetable->festival_periods = [
            ['start_time' => '', 'end_time' => '', 'label' => ''],
        ];
        $this->assertFalse($timetable->hasFestivalPeriods());

        $timetable->festival_periods = [
            ['start_time' => '11:00', 'end_time' => '17:00', 'label' => '開催中', 'status' => 'active'],
        ];
        $this->assertTrue($timetable->hasFestivalPeriods());
    }
}
