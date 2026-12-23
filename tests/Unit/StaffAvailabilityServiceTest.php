<?php

namespace Tests\Unit;

use App\Enums\AssignmentPhase;
use App\Enums\StaffAvailabilityStatus;
use App\Enums\StaffMobilityType;
use App\Enums\TaskGroupStaffRole;
use App\Enums\TaskType;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\EditionTaskGroupStaff;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Services\StaffAvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffAvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculates_busy_and_free_intervals_conflicts_and_dispatch_candidates(): void
    {
        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $targetDate = '2026-10-25';
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'target_date' => $targetDate,
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
        ]);

        $hqMaster = Section::factory()->headquarters()->create(['name' => '本部']);
        $coneMaster = Section::factory()->create(['name' => 'カラーコーン']);
        $boothMaster = Section::factory()->create(['name' => '受付']);

        $hqSection = EditionSection::factory()->create(['festival_edition_id' => $edition->id, 'section_id' => $hqMaster->id]);
        $coneSection = EditionSection::factory()->create(['festival_edition_id' => $edition->id, 'section_id' => $coneMaster->id]);
        $boothSection = EditionSection::factory()->create(['festival_edition_id' => $edition->id, 'section_id' => $boothMaster->id]);

        $hqStaff = Staff::factory()->create(['name' => '本部待機太郎']);
        $flexStaff = Staff::factory()->create(['name' => '流動花子']);
        $fixedStaff = Staff::factory()->create(['name' => '専任次郎']);
        $conflictStaff = Staff::factory()->create(['name' => '重複三郎']);
        $otherDayStaff = Staff::factory()->create(['name' => '別日四郎']);

        EditionSectionStaff::factory()->create([
            'edition_section_id' => $hqSection->id,
            'staff_id' => $hqStaff->id,
            'assignment_phase' => AssignmentPhase::Planned->value,
            'mobility_type' => StaffMobilityType::Flexible->value,
        ]);
        EditionSectionStaff::factory()->create([
            'edition_section_id' => $coneSection->id,
            'staff_id' => $flexStaff->id,
            'assignment_phase' => AssignmentPhase::Planned->value,
            'mobility_type' => StaffMobilityType::Flexible->value,
        ]);
        EditionSectionStaff::factory()->fixed()->create([
            'edition_section_id' => $boothSection->id,
            'staff_id' => $fixedStaff->id,
        ]);
        EditionSectionStaff::factory()->create([
            'edition_section_id' => $coneSection->id,
            'staff_id' => $conflictStaff->id,
            'mobility_type' => StaffMobilityType::Flexible->value,
        ]);
        EditionSectionStaff::factory()->dayOf('2026-10-26')->create([
            'edition_section_id' => $hqSection->id,
            'staff_id' => $otherDayStaff->id,
        ]);

        $morningGroup = TaskGroup::factory()->create(['name' => '朝コーン', 'section_id' => $coneMaster->id]);
        $eveningGroup = TaskGroup::factory()->create(['name' => '夕清掃', 'section_id' => null]);
        $overlapGroup = TaskGroup::factory()->create(['name' => '重複作業', 'section_id' => null]);

        Task::factory()->create([
            'task_group_id' => $morningGroup->id,
            'task_type' => TaskType::Spot->value,
            'title' => 'コーン設置',
            'start_at' => "{$targetDate} 09:00:00",
            'end_at' => "{$targetDate} 10:00:00",
        ]);
        Task::factory()->create([
            'task_group_id' => $eveningGroup->id,
            'task_type' => TaskType::Spot->value,
            'title' => '撤収清掃',
            'start_at' => "{$targetDate} 17:00:00",
            'end_at' => "{$targetDate} 18:00:00",
        ]);
        Task::factory()->create([
            'task_group_id' => $overlapGroup->id,
            'task_type' => TaskType::Spot->value,
            'title' => '同時別作業',
            'start_at' => "{$targetDate} 09:30:00",
            'end_at' => "{$targetDate} 10:30:00",
        ]);

        EditionTaskGroupStaff::factory()->create([
            'festival_edition_id' => $edition->id,
            'task_group_id' => $morningGroup->id,
            'staff_id' => $flexStaff->id,
            'role' => TaskGroupStaffRole::Lead->value,
        ]);
        EditionTaskGroupStaff::factory()->create([
            'festival_edition_id' => $edition->id,
            'task_group_id' => $eveningGroup->id,
            'staff_id' => $flexStaff->id,
        ]);
        EditionTaskGroupStaff::factory()->create([
            'festival_edition_id' => $edition->id,
            'task_group_id' => $morningGroup->id,
            'staff_id' => $conflictStaff->id,
        ]);
        EditionTaskGroupStaff::factory()->create([
            'festival_edition_id' => $edition->id,
            'task_group_id' => $overlapGroup->id,
            'staff_id' => $conflictStaff->id,
        ]);

        /** @var StaffAvailabilityService $service */
        $service = app(StaffAvailabilityService::class);
        $report = $service->buildDailyReport(
            edition: $edition,
            targetDate: $targetDate,
            timetable: $timetable,
            referenceTime: Carbon::parse("{$targetDate} 12:00:00"),
            filterFromHi: '12:00',
            filterToHi: '15:00',
        );

        $rowsById = collect($report['timelineRows'])->keyBy(static fn ($row): int => (int) $row->staff->id);

        // 別日のみ配置されたスタッフは対象外
        $this->assertFalse($rowsById->has($otherDayStaff->id));

        // ステータス判定
        $this->assertSame(StaffAvailabilityStatus::HqStandby, $rowsById->get($hqStaff->id)->currentStatus);
        $this->assertSame(StaffAvailabilityStatus::Available, $rowsById->get($flexStaff->id)->currentStatus);
        $this->assertSame(StaffAvailabilityStatus::Pinned, $rowsById->get($fixedStaff->id)->currentStatus);

        // 流動花子: 09-10 / 17-18 が拘束、10-17 が空き（次のタスクまで300分）
        $flexRow = $rowsById->get($flexStaff->id);
        $this->assertCount(2, $flexRow->busyIntervals);
        $this->assertSame('17:00', $flexRow->nextTaskStartHi);
        $this->assertSame(300, $flexRow->minutesUntilNextTask);
        $this->assertSame(120, $flexRow->totalBusyMinutes);
        $this->assertSame(600, $flexRow->totalFreeMinutes);

        // 兼務重複検知
        $this->assertSame(1, $report['conflictCount']);
        $conflictRow = $rowsById->get($conflictStaff->id);
        $this->assertCount(1, $conflictRow->conflicts);
        $this->assertSame('09:30', $conflictRow->conflicts[0]->overlapStartHi);
        $this->assertSame('10:00', $conflictRow->conflicts[0]->overlapEndHi);

        // 応援候補: 本部待機 → 他班空き時間あり の順。専任固定は含まれない
        $this->assertCount(1, $report['hqStandbyCandidates']);
        $this->assertSame($hqStaff->id, $report['hqStandbyCandidates'][0]->staff->id);
        $availableIds = collect($report['availableOtherSectionCandidates'])->pluck('staff.id')->all();
        $this->assertContains($flexStaff->id, $availableIds);
        $this->assertNotContains($fixedStaff->id, $availableIds);

        // 12:00〜15:00 の空き時間抽出: 専任固定は除外、本部待機と流動花子は含まれる
        $filteredIds = collect($report['filteredTimelineRows'])->pluck('staff.id')->all();
        $this->assertContains($hqStaff->id, $filteredIds);
        $this->assertContains($flexStaff->id, $filteredIds);
        $this->assertNotContains($fixedStaff->id, $filteredIds);
    }
}
