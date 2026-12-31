<?php

namespace Tests\Feature;

use App\Enums\SectionType;
use App\Enums\TaskType;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\SectionDispatch;
use App\Models\SectionRequest;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use Database\Seeders\SectionSeeder;
use Database\Seeders\StaffSeeder;
use Database\Seeders\TaskGroupSeeder;
use Database\Seeders\TimetableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TimetableSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * StaffSeeder / SectionSeeder / TaskGroupSeeder / TimetableSeeder が正常に動作し、
     * 第34回・第35回の4運行日・2回次体制32件・タスクグループ15件・タスク214件が正しく登録されること
     */
    public function test_timetable_and_staff_seeders_seed_data_correctly(): void
    {
        $this->seed(StaffSeeder::class);
        $this->seed(SectionSeeder::class);
        $this->seed(TaskGroupSeeder::class);
        $this->seed(TimetableSeeder::class);

        $this->assertSame(4, Timetable::count());
        $this->assertSame(18, Section::count());
        $this->assertSame(14, Section::fullDay()->count());
        $this->assertSame(4, Section::timeSlot()->count());
        $this->assertSame(15, TaskGroup::count());
        $this->assertSame(32, EditionSection::count());
        $this->assertSame(214, Task::count());
        $this->assertSame(0, SectionRequest::count());
        $this->assertSame(0, Task::whereNull('task_group_id')->count());
        $this->assertGreaterThan(0, Task::where('task_type', TaskType::Routine->value)->count());
        $this->assertGreaterThan(0, Task::where('task_type', TaskType::Spot->value)->count());

        $this->assertTrue(Schema::hasColumn('tasks', 'required_people_count'));
        $this->assertTrue(Schema::hasColumn('tasks', 'is_at_least'));
        $this->assertGreaterThan(0, Task::whereNotNull('required_people_count')->where('is_at_least', true)->count());
        $this->assertGreaterThan(0, Task::whereNotNull('required_people_count')->where('is_at_least', false)->count());
        $this->assertGreaterThan(0, Task::whereNull('required_people_count')->count());

        $this->assertSame(46, Staff::count());
        $this->assertDatabaseHas('staff', ['id' => 1, 'name' => '実行委員 01']);
        $this->assertDatabaseHas('staff', ['id' => 35, 'name' => '実行委員 35', 'last_accessed_at' => '2026-12-04 00:00:26']);
        $this->assertDatabaseHas('staff', ['id' => 38, 'name' => '実行委員 38', 'affiliation' => '協力施設A']);

        $this->assertDatabaseHas('timetables', ['target_date' => '2026-10-11', 'name' => '第34回保土ケ谷宿場まつり（1日目）']);
        $this->assertDatabaseHas('timetables', ['target_date' => '2026-10-12', 'name' => '第34回保土ケ谷宿場まつり（2日目）']);
        $this->assertDatabaseHas('timetables', ['target_date' => '2027-10-10', 'name' => '第35回保土ケ谷宿場まつり（1日目）']);
        $this->assertDatabaseHas('timetables', ['target_date' => '2027-10-11', 'name' => '第35回保土ケ谷宿場まつり（2日目）']);

        $this->assertDatabaseMissing('timetables', ['name' => '幹事会反省会（デモ）']);
        $this->assertDatabaseMissing('timetables', ['name' => '宿場まつり 1日目']);
        $this->assertDatabaseMissing('timetables', ['name' => '宿場まつり 2日目']);

        $edition2026 = FestivalEdition::where('year', 2026)->firstOrFail();
        $edition2027 = FestivalEdition::where('year', 2027)->firstOrFail();

        $timetable2026Day1 = Timetable::where('target_date', '2026-10-11')->firstOrFail();
        $timetable2026Day2 = Timetable::where('target_date', '2026-10-12')->firstOrFail();
        $this->assertSame('completed', $timetable2026Day1->status);
        $this->assertSame('completed', $timetable2026Day2->status);
        $this->assertSame(53, Task::whereDate('start_at', '2026-10-11')->count());
        $this->assertSame(54, Task::whereDate('start_at', '2026-10-12')->count());
        $this->assertNotEmpty($timetable2026Day1->road_periods);
        $this->assertNotEmpty($timetable2026Day1->festival_periods);

        $hqMaster = Section::where('name', '本部')->firstOrFail();
        $coneMaster = Section::where('name', 'カラーコーン')->firstOrFail();
        $eiseiMaster = Section::where('name', '衛生')->firstOrFail();
        $patrolMaster = Section::where('name', '巡回')->firstOrFail();
        $sweepMaster = Section::where('name', '道路清掃')->firstOrFail();

        $this->assertSame(SectionType::FullDay->value, $hqMaster->section_type);
        $this->assertSame(SectionType::TimeSlot->value, $coneMaster->section_type);
        $this->assertSame(SectionType::TimeSlot->value, $sweepMaster->section_type);

        // 親子階層は sections.parent_section_id マスターで一元管理
        $this->assertNull($hqMaster->parent_section_id);
        $this->assertSame($hqMaster->id, $coneMaster->parent_section_id);
        $this->assertSame($hqMaster->id, $eiseiMaster->parent_section_id);
        $this->assertSame($hqMaster->id, $patrolMaster->parent_section_id);
        $this->assertSame($hqMaster->id, $sweepMaster->parent_section_id);

        // 開催回次別の班長設定（edition_section_staff.role = leader）
        $this->assertTrue(EditionSection::where('festival_edition_id', $edition2026->id)->where('section_id', $hqMaster->id)->firstOrFail()->staffAssignments()->where('role', 'leader')->where('staff_id', 1)->exists());
        $this->assertTrue(EditionSection::where('festival_edition_id', $edition2026->id)->where('section_id', $coneMaster->id)->firstOrFail()->staffAssignments()->where('role', 'leader')->where('staff_id', 33)->exists());
        $this->assertTrue(EditionSection::where('festival_edition_id', $edition2026->id)->where('section_id', $eiseiMaster->id)->firstOrFail()->staffAssignments()->where('role', 'leader')->where('staff_id', 26)->exists());
        $this->assertTrue(EditionSection::where('festival_edition_id', $edition2026->id)->where('section_id', $patrolMaster->id)->firstOrFail()->staffAssignments()->where('role', 'leader')->where('staff_id', 43)->exists());
        $this->assertFalse(EditionSection::where('festival_edition_id', $edition2026->id)->where('section_id', $sweepMaster->id)->firstOrFail()->staffAssignments()->where('role', 'leader')->exists());

        $this->assertDatabaseHas('sections', [
            'name' => '税務署ステージ',
            'description' => '税務署ステージのイベント運行管理',
        ]);
        $this->assertDatabaseMissing('sections', ['name' => 'イベント']);

        $timetable2027Day1 = Timetable::where('target_date', '2027-10-10')
            ->where('name', '第35回保土ケ谷宿場まつり（1日目）')
            ->firstOrFail();
        $this->assertNull($timetable2027Day1->description);
        $this->assertSame(53, Task::whereDate('start_at', '2027-10-10')->count());

        $itMaster = Section::where('name', 'IT')->firstOrFail();
        $this->assertDatabaseMissing('edition_sections', [
            'festival_edition_id' => $edition2027->id,
            'section_id' => $itMaster->id,
        ]);

        $snsMaster = Section::where('name', 'S&S')->firstOrFail();
        $kigyoMaster = Section::where('name', '企業ブース')->firstOrFail();

        $this->assertTrue(EditionSection::where('festival_edition_id', $edition2027->id)->where('section_id', $snsMaster->id)->firstOrFail()->staffAssignments()->where('role', 'leader')->where('staff_id', 38)->exists());
        $this->assertTrue(EditionSection::where('festival_edition_id', $edition2027->id)->where('section_id', $kigyoMaster->id)->firstOrFail()->staffAssignments()->where('role', 'leader')->where('staff_id', 24)->exists());

        $snsGroup = TaskGroup::where('name', 'S&S')->firstOrFail();
        $this->assertSame($snsMaster->id, $snsGroup->section_id);
        $this->assertDatabaseHas('tasks', [
            'task_group_id' => $snsGroup->id,
            'title' => '管理・イベント運営',
            'task_type' => TaskType::Routine->value,
        ]);

        $kigyoGroup = TaskGroup::where('name', '企業ブース')->firstOrFail();
        $this->assertSame($kigyoMaster->id, $kigyoGroup->section_id);
        $this->assertDatabaseHas('tasks', [
            'task_group_id' => $kigyoGroup->id,
            'title' => '搬入対応',
            'task_type' => TaskType::Spot->value,
        ]);

        $this->assertSame(54, Task::whereDate('start_at', '2027-10-11')->count());
        $this->assertSame(0, SectionDispatch::count());
        $this->assertTrue(Section::where('is_headquarters', true)->exists());

        $validSections = Section::pluck('name')->toArray();

        foreach (Task::with('taskGroup.section')->get() as $task) {
            $sectionNameLabel = $task->presenter()->sectionNameLabel();
            $this->assertContains($sectionNameLabel, $validSections, "Invalid section: {$sectionNameLabel}");
            $this->assertNotNull($task->start_at);
            $this->assertNotNull($task->end_at);
        }
    }

    /**
     * シーダーが複数回実行されても重複登録されず冪等性が担保されること
     */
    public function test_timetable_seeder_is_idempotent(): void
    {
        $this->seed(StaffSeeder::class);
        $this->seed(SectionSeeder::class);
        $this->seed(TaskGroupSeeder::class);
        $this->seed(TimetableSeeder::class);

        $this->assertSame(4, Timetable::count());
        $this->assertSame(15, TaskGroup::count());
        $this->assertSame(32, EditionSection::count());
        $this->assertSame(214, Task::count());
        $this->assertSame(0, SectionDispatch::count());
        $this->assertSame(0, SectionRequest::count());

        $this->seed(StaffSeeder::class);
        $this->seed(SectionSeeder::class);
        $this->seed(TaskGroupSeeder::class);
        $this->seed(TimetableSeeder::class);

        $this->assertSame(4, Timetable::count());
        $this->assertSame(15, TaskGroup::count());
        $this->assertSame(32, EditionSection::count());
        $this->assertSame(214, Task::count());
        $this->assertSame(0, SectionDispatch::count());
        $this->assertSame(0, SectionRequest::count());
    }
}
