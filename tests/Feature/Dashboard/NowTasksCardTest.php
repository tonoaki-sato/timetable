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
use App\Services\NowTasksService;
use App\View\Components\Dashboard\NowTasksCard;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class NowTasksCardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function renderCard(): string
    {
        return Blade::renderComponent(new NowTasksCard(app(NowTasksService::class)));
    }

    public function test_renders_non_event_day_empty_state_without_dummy_tasks_on_normal_days(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 28, 10, 30, 0, 'Asia/Tokyo'));

        $html = $this->renderCard();

        $this->assertStringContainsString('⚡ NOW : 現在進行中のタスク', $html);
        $this->assertStringContainsString('本日の運行予定なし', $html);
        $this->assertStringContainsString('本日は運行予定日が設定されていません', $html);
        $this->assertStringNotContainsString('通行止め出入り口・支道接続点 最優先コーン設置', $html);
    }

    public function test_renders_event_day_empty_state_when_no_tasks_are_active_at_current_time(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 11, 6, 30, 0, 'Asia/Tokyo'));

        $timetable = Timetable::factory()->create([
            'target_date' => '2026-10-11',
        ]);
        $masterSection = Section::factory()->create([
            'name' => 'カラーコーン',
        ]);
        $group = TaskGroup::factory()->create(['section_id' => $masterSection->id]);

        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '06時終了の早朝準備タスク',
            'start_at' => '2026-10-11 06:00:00',
            'end_at' => '2026-10-11 06:15:00',
        ]);

        $html = $this->renderCard();

        $this->assertStringContainsString('06:30 時点', $html);
        $this->assertStringContainsString('現在進行中のタスクはありません', $html);
        $this->assertStringContainsString('タイムテーブルを確認', $html);
        $this->assertStringNotContainsString('運行タイムテーブルマトリクスを確認', $html);
        $this->assertStringNotContainsString('06時終了の早朝準備タスク', $html);
    }

    public function test_renders_active_now_tasks_with_badges_section_leader_and_staff_shortage_on_event_day(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 11, 10, 15, 0, 'Asia/Tokyo'));

        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'target_date' => '2026-10-11',
        ]);

        $leader = Staff::factory()->create(['name' => '漆原 功']);
        $masterSection = Section::factory()->create([
            'name' => 'カラーコーン',
            'icon' => '🔺',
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
            'name' => 'コーン設置',
            'section_id' => $masterSection->id,
        ]);

        $task = Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '支道接続点カラーコーン本設置',
            'location' => '税務署前交差点',
            'content' => '通行止め開始後速やかにコーンを設置',
            'start_at' => '2026-10-11 10:00:00',
            'end_at' => '2026-10-11 11:00:00',
            'is_critical' => true,
        ]);

        $html = $this->renderCard();

        $this->assertStringContainsString('⚡ NOW : 現在進行中のタスク', $html);
        $this->assertStringContainsString('支道接続点カラーコーン本設置', $html);
        $this->assertStringContainsString('カラーコーン', $html);
        $this->assertStringContainsString('カラーコーン (漆原 功)', $html);
        $this->assertStringContainsString('コーン設置', $html);
        $this->assertStringNotContainsString('👥 必要', $html);
        $this->assertStringContainsString('最優先設置', $html);
        $this->assertStringContainsString('税務署前交差点', $html);
        $this->assertStringContainsString('data-task-id="'.$task->id.'"', $html);
    }
}
