<?php

namespace Tests\Feature\Dashboard;

use App\Enums\SectionStaffRole;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Services\NextTasksService;
use App\View\Components\Dashboard\NextTasksCard;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class NextTasksCardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function renderCard(int $limit = 5): string
    {
        return Blade::renderComponent(new NextTasksCard(app(NextTasksService::class), $limit));
    }

    public function test_renders_non_event_day_empty_state_without_dummy_next_tasks(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 28, 10, 25, 0, 'Asia/Tokyo'));

        $html = $this->renderCard();

        $this->assertStringContainsString('NEXT : 次に控えるタスク', $html);
        $this->assertStringNotContainsString('ゴミ箱チェック（圧縮・袋交換）', $html);
        $this->assertStringNotContainsString('給水設備 定期点検 (第1回)', $html);
    }

    public function test_renders_event_day_empty_state_when_no_upcoming_tasks_remain(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 11, 19, 45, 0, 'Asia/Tokyo'));

        $timetable = Timetable::factory()->create([
            'target_date' => '2026-10-11',
        ]);
        $group = TaskGroup::factory()->create();

        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '終了済の朝礼タスク',
            'start_at' => '2026-10-11 07:00:00',
            'end_at' => '2026-10-11 07:30:00',
        ]);

        $html = $this->renderCard();

        $this->assertStringContainsString('以降の予定タスクなし', $html);
        $this->assertStringContainsString('本日これ以降に開始予定のタスクはありません', $html);
    }

    public function test_renders_upcoming_next_tasks_with_countdown_section_leader_and_shortage_alert(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 11, 10, 25, 0, 'Asia/Tokyo'));

        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'target_date' => '2026-10-11',
        ]);

        $leader = Staff::factory()->create(['name' => '有エ 喜一郎']);
        $masterSection = Section::factory()->create([
            'name' => '衛生',
            'icon' => '🚻',
        ]);
        $eSection = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
        ]);
        $eSection->staffAssignments()->create([
            'staff_id' => $leader->id,
            'role' => SectionStaffRole::Leader->value,
        ]);
        $group = TaskGroup::factory()->create([
            'name' => '衛生巡回',
            'section_id' => $masterSection->id,
        ]);

        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '北川製粉所横ゴミステーション巡回回収',
            'location' => '北川製粉所横',
            'start_at' => '2026-10-11 11:00:00',
            'end_at' => '2026-10-11 12:00:00',
            'is_critical' => true,
        ]);

        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '午後開始の巡回タスク',
            'location' => '宿場通り中央',
            'start_at' => '2026-10-11 12:00:00',
            'end_at' => '2026-10-11 13:00:00',
            'is_critical' => false,
        ]);

        $html = $this->renderCard();

        $this->assertStringContainsString('(直近11:00開始)', $html);
        $this->assertStringContainsString('あと 35分後 開始', $html);
        $this->assertStringContainsString('あと 1時間35分後 開始', $html);
        $this->assertStringContainsString('11:00〜12:00', $html);
        $this->assertStringContainsString('12:00〜13:00', $html);
        $this->assertStringContainsString('🚻 衛生 (有エ 喜一郎)', $html);
        $this->assertStringContainsString('🚨 最優先', $html);
        $this->assertStringNotContainsString('要確認・立会', $html);
        $this->assertStringContainsString('北川製粉所横ゴミステーション巡回回収', $html);
        $this->assertStringContainsString('午後開始の巡回タスク', $html);
        $this->assertStringContainsString('📍 北川製粉所横', $html);
        $this->assertStringContainsString('衛生巡回', $html);
        $this->assertStringNotContainsString('👥 必要', $html);
    }
}
