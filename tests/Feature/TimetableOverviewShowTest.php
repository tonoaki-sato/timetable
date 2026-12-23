<?php

namespace Tests\Feature;

use App\Enums\LogisticsOperationStatus;
use App\Enums\LogisticsOperationType;
use App\Models\EditionSection;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\LogisticsOperation;
use App\Models\LogisticsOperationItem;
use App\Models\Section;
use App\Models\SectionRequest;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableOverviewShowTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * 運行計画詳細画面でKPIストリップ、重点タスク、物流配備、現場要請が当該日付・回次スコープで正しく描画されること
     */
    public function test_timetable_show_renders_overview_kpis_and_cockpit_within_timetable_scope(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 11, 10, 30, 0, 'Asia/Tokyo'));

        $edition = FestivalEdition::factory()->create(['year' => 2026]);

        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'name' => '宿場まつり 1日目 本祭',
            'target_date' => '2026-10-11',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'road_periods' => [
                ['start_time' => '10:00', 'end_time' => '18:00', 'status' => 'closed', 'label' => '車両通行止め'],
            ],
            'festival_periods' => [
                ['start_time' => '11:00', 'end_time' => '16:00', 'status' => 'active', 'label' => '本祭進行中'],
            ],
        ]);

        $leader = Staff::factory()->create(['name' => '本部長 太郎']);
        $member = Staff::factory()->create(['name' => '一般スタッフ 花子']);

        $masterSection = Section::factory()->create([
            'name' => 'カラーコーン班',
        ]);
        $section = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
        ]);
        $section->staffAssignments()->create([
            'staff_id' => $leader->id,
            'role' => 'leader',
        ]);

        $group = TaskGroup::factory()->create(['section_id' => $masterSection->id]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '通行止め直後の最優先コーン設置',
            'start_at' => '2026-10-11 10:00:00',
            'end_at' => '2026-10-11 10:30:00',
            'is_critical' => true,
        ]);

        $section->staffAssignments()->create([
            'staff_id' => $member->id,
            'role' => 'member',
        ]);

        $equipment = Equipment::factory()->create(['name' => 'カラーコーンセット']);
        $operation = LogisticsOperation::factory()->create([
            'festival_edition_id' => $edition->id,
            'target_date' => '2026-10-11',
            'operation_type' => LogisticsOperationType::Move->value,
            'status' => LogisticsOperationStatus::Completed->value,
            'witness_required' => true,
        ]);
        LogisticsOperationItem::factory()->create([
            'logistics_operation_id' => $operation->id,
            'equipment_id' => $equipment->id,
            'item_name' => $equipment->name,
        ]);

        SectionRequest::create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
            'target_date' => '2026-10-11',
            'requested_by_staff_id' => $leader->id,
            'request_type' => 'staffing',
            'requested_count' => 2,
            'reason' => '東口コーン設置の補助要請',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->operator)->get(route('timetables.show', $timetable));

        $response->assertStatus(200);
        $response->assertSee('予定タスク');
        $response->assertSee('班別人員体制');
        $response->assertSee('資材物流配備');
        $response->assertSee('規制 ＆ 現場要請');
        $response->assertSee('重点管理タスク（最優先・通行止め連動）');
        $response->assertSee('通行止め直後の最優先コーン設置');
        $response->assertSee('当計画の現場要請（人員・機材申請）');
        $response->assertSee('東口コーン設置の補助要請');
        $response->assertSee('未対応 <span data-section-request-count="timetable">1</span>件', false);
        $response->assertSee('data-section-request-action="approved"', false);
        $response->assertSee('車両通行止め中');
        $response->assertSee('data-percent=', false);
        $response->assertDontSee('style="width:', false);
    }
}
