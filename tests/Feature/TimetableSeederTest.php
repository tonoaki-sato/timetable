<?php

namespace Tests\Feature;

use App\Enums\LaneType;
use App\Enums\TimetableTaskStatus;
use App\Enums\TimetableTaskType;
use App\Models\Lane;
use App\Models\LaneRequest;
use App\Models\Staff;
use App\Models\TaskStaffAssignment;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
use Database\Seeders\LaneSeeder;
use Database\Seeders\StaffSeeder;
use Database\Seeders\TimetableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * StaffSeeder および TimetableSeeder が正常に動作し、第34回・第35回の4運行日とタスク・レーンが正しく登録されること
     */
    public function test_timetable_and_staff_seeders_seed_data_correctly(): void
    {
        $this->seed(StaffSeeder::class);
        $this->seed(LaneSeeder::class);
        $this->seed(TimetableSeeder::class);

        // 0. 担当班マスター・日別編成・タスク・現場要請の件数が正しくシードされていること
        $this->assertSame(4, Timetable::count());
        $this->assertSame(18, Lane::count());
        $this->assertSame(14, Lane::fullDay()->count());
        $this->assertSame(4, Lane::timeSlot()->count());
        $this->assertSame(62, TimetableLane::count());
        $this->assertSame(214, TimetableTask::count());
        $this->assertSame(0, LaneRequest::count());
        $this->assertSame(0, TimetableTask::whereNull('timetable_lane_id')->count());
        $this->assertGreaterThan(0, TimetableTask::where('task_type', TimetableTaskType::Routine->value)->count());
        $this->assertGreaterThan(0, TimetableTask::where('task_type', TimetableTaskType::Spot->value)->count());

        // 1. スタッフ46名が登録されていること
        $this->assertSame(46, Staff::count());
        $this->assertDatabaseHas('staff', ['id' => 1, 'name' => '佐藤 外亮']);
        $this->assertDatabaseHas('staff', ['id' => 35, 'name' => '森 和成', 'last_accessed_at' => '2026-12-04 00:00:26']);
        $this->assertDatabaseHas('staff', ['id' => 38, 'name' => '山口 日出夏', 'affiliation' => 'S&S']);

        // 2. 第34回・第35回の4運行日が登録され、デモ／テストタイムテーブルは存在しないこと
        $this->assertDatabaseHas('timetables', ['target_date' => '2026-10-11', 'name' => '第34回保土ケ谷宿場まつり（1日目）']);
        $this->assertDatabaseHas('timetables', ['target_date' => '2026-10-12', 'name' => '第34回保土ケ谷宿場まつり（2日目）']);
        $this->assertDatabaseHas('timetables', ['target_date' => '2027-10-10', 'name' => '第35回保土ケ谷宿場まつり（1日目）']);
        $this->assertDatabaseHas('timetables', ['target_date' => '2027-10-11', 'name' => '第35回保土ケ谷宿場まつり（2日目）']);

        $this->assertDatabaseMissing('timetables', ['name' => '幹事会反省会（デモ）']);
        $this->assertDatabaseMissing('timetables', ['name' => '宿場まつり 1日目']);
        $this->assertDatabaseMissing('timetables', ['name' => '宿場まつり 2日目']);

        // 3. 第34回 1日目・2日目の状態と時間帯・タスク数検証
        $timetable2026Day1 = Timetable::where('target_date', '2026-10-11')->firstOrFail();
        $timetable2026Day2 = Timetable::where('target_date', '2026-10-12')->firstOrFail();
        $this->assertSame('completed', $timetable2026Day1->status);
        $this->assertSame('completed', $timetable2026Day2->status);
        $this->assertSame(53, $timetable2026Day1->tasks()->count());
        $this->assertSame(54, $timetable2026Day2->tasks()->count());
        $this->assertNotEmpty($timetable2026Day1->road_periods);
        $this->assertNotEmpty($timetable2026Day1->festival_periods);

        $hqMaster = Lane::where('name', '本部')->firstOrFail();
        $coneMaster = Lane::where('name', 'カラーコーン')->firstOrFail();
        $eiseiMaster = Lane::where('name', '衛生')->firstOrFail();
        $patrolMaster = Lane::where('name', '巡回')->firstOrFail();
        $sweepMaster = Lane::where('name', '道路清掃')->firstOrFail();
        $this->assertSame(LaneType::FullDay->value, $hqMaster->lane_type);
        $this->assertSame(LaneType::TimeSlot->value, $coneMaster->lane_type);
        $this->assertSame(LaneType::TimeSlot->value, $sweepMaster->lane_type);

        $hqDay1Tl = TimetableLane::where('timetable_id', $timetable2026Day1->id)->where('lane_id', $hqMaster->id)->firstOrFail();
        $this->assertNull($hqDay1Tl->parent_timetable_lane_id);
        $this->assertSame(1, $hqDay1Tl->lead_staff_id);
        $this->assertSame($hqDay1Tl->id, TimetableLane::where('timetable_id', $timetable2026Day1->id)->where('lane_id', $coneMaster->id)->value('parent_timetable_lane_id'));
        $this->assertSame($hqDay1Tl->id, TimetableLane::where('timetable_id', $timetable2026Day1->id)->where('lane_id', $eiseiMaster->id)->value('parent_timetable_lane_id'));

        // レーン表示順・主担当スタッフ設定の検証
        $this->assertSame(20, TimetableLane::where('timetable_id', $timetable2026Day1->id)->where('lane_id', $coneMaster->id)->value('display_order'));
        $this->assertSame(40, TimetableLane::where('timetable_id', $timetable2026Day1->id)->where('lane_id', $eiseiMaster->id)->value('display_order'));
        $this->assertSame(33, TimetableLane::where('timetable_id', $timetable2026Day1->id)->where('lane_id', $coneMaster->id)->value('lead_staff_id'));
        $this->assertSame(26, TimetableLane::where('timetable_id', $timetable2026Day1->id)->where('lane_id', $eiseiMaster->id)->value('lead_staff_id'));
        $this->assertSame(43, TimetableLane::where('timetable_id', $timetable2026Day1->id)->where('lane_id', $patrolMaster->id)->value('lead_staff_id'));
        $this->assertNull(TimetableLane::where('timetable_id', $timetable2026Day1->id)->where('lane_id', $sweepMaster->id)->value('lead_staff_id'));

        $this->assertDatabaseHas('lanes', [
            'name' => '税務署ステージ',
            'description' => '税務署ステージのイベント運行管理',
        ]);
        $this->assertDatabaseMissing('lanes', ['name' => 'イベント']);

        // 第35回（2027-10-10）レーン・タスク・アサイン検証
        $timetable2027Day1 = Timetable::where('target_date', '2027-10-10')
            ->where('name', '第35回保土ケ谷宿場まつり（1日目）')
            ->firstOrFail();
        $this->assertNull($timetable2027Day1->description);
        $this->assertSame(53, $timetable2027Day1->tasks()->count());

        $itMaster = Lane::where('name', 'IT')->firstOrFail();
        $this->assertDatabaseMissing('timetable_lanes', [
            'timetable_id' => $timetable2027Day1->id,
            'lane_id' => $itMaster->id,
        ]);

        $shukubaMaster = Lane::where('name', '宿場くん/宿場ちゃん')->firstOrFail();
        $shukubaLane = TimetableLane::where('timetable_id', $timetable2027Day1->id)
            ->where('lane_id', $shukubaMaster->id)
            ->firstOrFail();
        $this->assertNotContains(7, $shukubaLane->fixedStaff()->pluck('staff.id')->all());

        $snsMaster = Lane::where('name', 'S&S')->firstOrFail();
        $kigyoMaster = Lane::where('name', '企業ブース')->firstOrFail();

        $snsLane = TimetableLane::where('timetable_id', $timetable2027Day1->id)->where('lane_id', $snsMaster->id)->firstOrFail();
        $this->assertSame(38, $snsLane->lead_staff_id);
        $this->assertSame(170, $snsLane->display_order);
        $this->assertDatabaseHas('timetable_tasks', [
            'timetable_id' => $timetable2027Day1->id,
            'timetable_lane_id' => $snsLane->id,
            'title' => '管理・イベント運営',
            'task_type' => TimetableTaskType::Routine->value,
        ]);

        $kigyoLane = TimetableLane::where('timetable_id', $timetable2027Day1->id)->where('lane_id', $kigyoMaster->id)->firstOrFail();
        $this->assertSame(24, $kigyoLane->lead_staff_id);
        $this->assertSame(180, $kigyoLane->display_order);
        $this->assertDatabaseHas('timetable_tasks', [
            'timetable_id' => $timetable2027Day1->id,
            'timetable_lane_id' => $kigyoLane->id,
            'title' => '搬入対応',
            'task_type' => TimetableTaskType::Spot->value,
        ]);

        // 第35回 2日目のタスク数・アサイン数確認
        $timetable2027Day2 = Timetable::where('target_date', '2027-10-11')
            ->where('name', '第35回保土ケ谷宿場まつり（2日目）')
            ->firstOrFail();
        $this->assertSame(54, $timetable2027Day2->tasks()->count());
        $this->assertSame(173, TaskStaffAssignment::count());

        // レーンおよびステータスが定義に合致していること
        $validLanes = Lane::pluck('name')->toArray();
        $validStatuses = TimetableTaskStatus::values();

        foreach (TimetableTask::with('timetableLane.lane')->get() as $task) {
            $laneNameLabel = $task->presenter()->laneNameLabel();
            $this->assertContains($laneNameLabel, $validLanes, "Invalid lane: {$laneNameLabel}");
            $this->assertContains($task->status, $validStatuses, "Invalid status: {$task->status}");
            $this->assertNotNull($task->start_time);
            $this->assertNotNull($task->end_time);
        }
    }

    /**
     * シーダーが複数回実行されても重複登録されず冪等性が担保されること
     */
    public function test_timetable_seeder_is_idempotent(): void
    {
        $this->seed(StaffSeeder::class);
        $this->seed(LaneSeeder::class);
        $this->seed(TimetableSeeder::class);

        $this->assertSame(4, Timetable::count());
        $this->assertSame(62, TimetableLane::count());
        $this->assertSame(214, TimetableTask::count());
        $this->assertSame(173, TaskStaffAssignment::count());
        $this->assertSame(0, LaneRequest::count());

        // 2回目の実行
        $this->seed(StaffSeeder::class);
        $this->seed(LaneSeeder::class);
        $this->seed(TimetableSeeder::class);

        $this->assertSame(4, Timetable::count());
        $this->assertSame(62, TimetableLane::count());
        $this->assertSame(214, TimetableTask::count());
        $this->assertSame(173, TaskStaffAssignment::count());
        $this->assertSame(0, LaneRequest::count());
    }
}
