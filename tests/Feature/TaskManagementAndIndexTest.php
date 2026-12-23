<?php

namespace Tests\Feature;

use App\Enums\SectionType;
use App\Models\Section;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskManagementAndIndexTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_can_view_and_manage_tasks_with_required_people_and_section_auto_filters(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 11, 9, 0, 0, 'Asia/Tokyo'));

        Timetable::factory()->create(['target_date' => '2026-10-11', 'name' => '本祭1日目']);
        Timetable::factory()->create(['target_date' => '2026-10-12', 'name' => '本祭2日目']);

        $sectionA = Section::factory()->create(['name' => '本部', 'display_order' => 10]);
        $sectionB = Section::factory()->create(['name' => '衛生', 'display_order' => 20]);

        $groupUnassigned = TaskGroup::factory()->unassigned()->create(['name' => 'ちょうちん']);
        $groupA1 = TaskGroup::factory()->forSection($sectionA)->create(['name' => '本部']);
        $groupB1 = TaskGroup::factory()->forSection($sectionB)->create(['name' => 'ゴミ箱管理']);
        $groupB2 = TaskGroup::factory()->forSection($sectionB)->create(['name' => 'トイレ確認']);

        $task = Task::factory()->forGroup($groupUnassigned)->forDate('2026-10-10', '22:00', '23:30')->withRequiredPeople(3, true)->create([
            'title' => '前日ちょうちん準備',
        ]);
        Task::factory()->forGroup($groupA1)->forDate('2026-10-11', '09:00', '10:00')->withRequiredPeople(2, false)->create([
            'title' => '本部朝礼対応',
        ]);
        Task::factory()->forGroup($groupB1)->forDate('2026-10-12', '11:00', '12:00')->create([
            'title' => 'ごみ箱巡回',
        ]);
        Task::factory()->forGroup($groupB2)->forDate('2026-10-13', '14:00', '15:00')->create([
            'title' => '翌日トイレ撤収',
        ]);

        // 1. 初期表示（パラメータなし）で開始年月日が現在年月日にプリセットされ、本日以降のタスクが表示されること
        $res = $this->actingAs($this->admin)->get(route('tasks.index'));
        $res->assertOk();
        $res->assertSee('タスク管理');
        $res->assertSee('value="2026-10-11"', false);
        $res->assertSee('2026/10/11 以降');
        $res->assertDontSee('前日ちょうちん準備');
        $res->assertSee('本部朝礼対応');
        $res->assertSee('ごみ箱巡回');
        $res->assertSee('翌日トイレ撤収');
        $res->assertSee('目安人数');
        $res->assertSee('2名');
        $res->assertSee('tasks-');
        $res->assertSee('id="task-filter-section"', false);
        $res->assertSee('name="section"', false);
        $res->assertSee('すべての担当班');
        $res->assertSee('id="task-section-groups-container"', false);
        $res->assertSee('id="section-group-unassigned"', false);
        $res->assertSee('id="section-group-'.$sectionA->id.'"', false);
        $res->assertSee('id="section-group-'.$sectionB->id.'"', false);
        $res->assertSee('id="group-form-modal"', false);
        $res->assertSee('id="assign-section-modal"', false);
        $res->assertSee('id="task-form-modal"', false);
        $res->assertSee('id="common-create-modal"', false);
        $res->assertSee('id="detail-modal-required-people"', false);
        $res->assertSee('id="task-form-required-people-count"', false);
        $res->assertSee('id="common-task-required-people-count"', false);

        // 削除済みUIが存在しないこと（トグル絞り込み・グループセレクト・送信ボタン・クイック日付チップ・表示モード切替・時系列テーブル）
        $html = $res->getContent();
        $this->assertSame(1, preg_match('/<form id="task-filter-form"[^>]*>(.*?)<\/form>/s', (string) $html, $filterFormMatch));
        $this->assertStringNotContainsString('type="submit"', $filterFormMatch[1]);
        $this->assertStringNotContainsString('絞り込み', strip_tags($filterFormMatch[1]));
        $this->assertStringNotContainsString('全選択', strip_tags($filterFormMatch[1]));
        $this->assertStringNotContainsString('全解除', strip_tags($filterFormMatch[1]));
        $res->assertDontSee('id="section-filter-bar"', false);
        $res->assertDontSee('js-section-toggle-btn', false);
        $res->assertDontSee('id="task-filter-sections"', false);
        $res->assertDontSee('id="task-filter-group-id"', false);
        $res->assertDontSee('すべてのグループ');
        $res->assertDontSee('前日 10/10');
        $res->assertDontSee('回次期間');
        $res->assertDontSee('グループ別');
        $res->assertDontSee('時系列一覧');
        $res->assertDontSee('id="tasks-timeline-table"', false);

        // 2. 開始日を空にクリアした場合（date_from=&date_to=）は過去タスクも含む全期間が表示されること
        $allRes = $this->actingAs($this->admin)->get(route('tasks.index', [
            'date_from' => '',
            'date_to' => '',
        ]));
        $allRes->assertOk();
        $allRes->assertSee('全期間');
        $allRes->assertSee('前日ちょうちん準備');
        $allRes->assertSee('3名以上');
        $allRes->assertSee('本部朝礼対応');
        $allRes->assertSee('ごみ箱巡回');
        $allRes->assertSee('翌日トイレ撤収');

        // 3. 担当班セレクト絞り込み（section={id}）
        $sectionARes = $this->actingAs($this->admin)->get(route('tasks.index', [
            'date_from' => '',
            'section' => (string) $sectionA->id,
        ]));
        $sectionARes->assertOk();
        $sectionARes->assertSee('本部朝礼対応');
        $sectionARes->assertDontSee('前日ちょうちん準備');
        $sectionARes->assertDontSee('ごみ箱巡回');
        $sectionARes->assertDontSee('翌日トイレ撤収');

        // 4. 担当班未設定セレクト絞り込み（section=unassigned）
        $unassignedRes = $this->actingAs($this->admin)->get(route('tasks.index', [
            'date_from' => '',
            'section' => 'unassigned',
        ]));
        $unassignedRes->assertOk();
        $unassignedRes->assertSee('前日ちょうちん準備');
        $unassignedRes->assertDontSee('本部朝礼対応');
        $unassignedRes->assertDontSee('ごみ箱巡回');
        $unassignedRes->assertDontSee('翌日トイレ撤収');

        // 5. 単日指定（date=YYYY-MM-DD）
        $singleDateRes = $this->actingAs($this->admin)->get(route('tasks.index', [
            'date' => '2026-10-12',
        ]));
        $singleDateRes->assertOk();
        $singleDateRes->assertSee('ごみ箱巡回');
        $singleDateRes->assertDontSee('前日ちょうちん準備');
        $singleDateRes->assertDontSee('本部朝礼対応');
        $singleDateRes->assertDontSee('翌日トイレ撤収');

        // 4. 日跨ぎタスク作成（目安人数＋以上フラグ付き）
        $this->actingAs($this->admin)->post(route('tasks.store'), [
            'task_group_id' => $groupUnassigned->id,
            'task_type' => 'spot',
            'title' => '夜間警備シフト',
            'start_date' => '2026-10-10',
            'start_time' => '22:00',
            'end_date' => '2026-10-11',
            'end_time' => '02:00',
            'required_people_count' => '4',
            'is_at_least' => '1',
            'is_critical' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'task_group_id' => $groupUnassigned->id,
            'title' => '夜間警備シフト',
            'start_at' => '2026-10-10 22:00:00',
            'end_at' => '2026-10-11 02:00:00',
            'required_people_count' => 4,
            'is_at_least' => true,
            'is_critical' => true,
        ]);

        // 5. 目安人数未入力時は is_at_least=1 を送っても false へ正規化されること
        $this->actingAs($this->admin)->post(route('tasks.store'), [
            'task_group_id' => $groupUnassigned->id,
            'task_type' => 'spot',
            'title' => '人数未設定タスク',
            'start_date' => '2026-10-10',
            'start_time' => '10:00',
            'end_date' => '2026-10-10',
            'end_time' => '11:00',
            'required_people_count' => '',
            'is_at_least' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'task_group_id' => $groupUnassigned->id,
            'title' => '人数未設定タスク',
            'required_people_count' => null,
            'is_at_least' => false,
        ]);

        // 6. バリデーション（0以下・1000以上・終了日時 <= 開始日時）
        $this->actingAs($this->admin)->post(route('tasks.store'), [
            'task_group_id' => $groupUnassigned->id,
            'task_type' => 'spot',
            'title' => '不正日時タスク',
            'start_date' => '2026-10-11',
            'start_time' => '10:00',
            'end_date' => '2026-10-11',
            'end_time' => '09:00',
            'required_people_count' => '0',
        ])->assertSessionHasErrors(['end_time', 'required_people_count']);

        $this->actingAs($this->admin)->post(route('tasks.store'), [
            'task_group_id' => $groupUnassigned->id,
            'task_type' => 'spot',
            'title' => '人数上限超過タスク',
            'start_date' => '2026-10-11',
            'start_time' => '10:00',
            'end_date' => '2026-10-11',
            'end_time' => '11:00',
            'required_people_count' => '1000',
        ])->assertSessionHasErrors(['required_people_count']);

        // 7. 更新・削除
        $this->actingAs($this->admin)->put(route('tasks.update', $task), [
            'task_group_id' => $groupUnassigned->id,
            'task_type' => 'routine',
            'title' => '前日ちょうちん準備（更新）',
            'start_date' => '2026-10-10',
            'start_time' => '20:00',
            'end_date' => '2026-10-10',
            'end_time' => '22:00',
            'required_people_count' => '5',
            'is_at_least' => '0',
        ])->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => '前日ちょうちん準備（更新）',
            'required_people_count' => 5,
            'is_at_least' => false,
        ]);

        $this->actingAs($this->admin)->delete(route('tasks.destroy', $task))->assertRedirect();
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_can_create_common_tasks_across_multiple_groups_with_section_type_normalization_and_headcount(): void
    {
        $fullDaySection = Section::factory()->create(['section_type' => SectionType::FullDay->value]);
        $timeSlotSection = Section::factory()->create(['section_type' => SectionType::TimeSlot->value]);

        $groupFullDay = TaskGroup::factory()->forSection($fullDaySection)->create(['name' => '終日グループ']);
        $groupTimeSlot = TaskGroup::factory()->forSection($timeSlotSection)->create(['name' => '時間割グループ']);
        $groupUnassigned = TaskGroup::factory()->unassigned()->create(['name' => '未割当グループ']);

        $this->actingAs($this->admin)->post(route('tasks.common.store'), [
            'task_group_ids' => [$groupFullDay->id, $groupTimeSlot->id, $groupUnassigned->id],
            'task_type' => 'routine',
            'title' => '全体ミーティング',
            'start_date' => '2026-10-11',
            'start_time' => '07:00',
            'end_date' => '2026-10-11',
            'end_time' => '07:30',
            'location' => '本陣',
            'required_people_count' => '2',
            'is_at_least' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'task_group_id' => $groupFullDay->id,
            'title' => '全体ミーティング',
            'task_type' => 'routine',
            'required_people_count' => 2,
            'is_at_least' => true,
        ]);
        $this->assertDatabaseHas('tasks', [
            'task_group_id' => $groupTimeSlot->id,
            'title' => '全体ミーティング',
            'task_type' => 'spot',
            'required_people_count' => 2,
            'is_at_least' => true,
        ]);
        $this->assertDatabaseHas('tasks', [
            'task_group_id' => $groupUnassigned->id,
            'title' => '全体ミーティング',
            'task_type' => 'routine',
            'required_people_count' => 2,
            'is_at_least' => true,
        ]);
    }
}
