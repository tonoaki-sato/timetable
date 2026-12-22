<?php

namespace Tests\Feature;

use App\Models\Lane;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableLaneDispatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableAssignmentWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Timetable $timetable;

    protected TimetableLane $hqLane;

    protected TimetableLane $guardLane;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->timetable = Timetable::factory()->create([
            'target_date' => '2026-10-25',
        ]);

        $hqMaster = Lane::factory()->headquarters()->create([
            'name' => '本部',
        ]);
        $this->hqLane = TimetableLane::factory()->create([
            'timetable_id' => $this->timetable->id,
            'lane_id' => $hqMaster->id,
        ]);

        $guardMaster = Lane::factory()->create([
            'name' => '警備誘導班',
        ]);
        $this->guardLane = TimetableLane::factory()->create([
            'timetable_id' => $this->timetable->id,
            'lane_id' => $guardMaster->id,
        ]);
    }

    /**
     * 未ログインユーザーはログイン画面へリダイレクトされること
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('timetables.assignments', $this->timetable));
        $response->assertRedirect(route('login'));
    }

    /**
     * ログインユーザーは班別固定配置・本部応援ワークスペースを正常に閲覧できること（Strict CSP & Vite検証含む）
     */
    public function test_authenticated_user_can_view_assignment_workspace(): void
    {
        $hqMember = Staff::factory()->create(['name' => '佐藤 太郎', 'is_active' => true]);
        $guardMember = Staff::factory()->create(['name' => '鈴木 一郎', 'is_active' => true]);
        $unassigned = Staff::factory()->create(['name' => '高橋 花子', 'is_active' => true]);

        $this->hqLane->fixedStaff()->attach($hqMember->id);
        $this->guardLane->fixedStaff()->attach($guardMember->id);

        $group = TaskGroup::factory()->create(['lane_id' => $this->guardLane->lane_id]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '東口警戒巡回',
            'start_at' => '2026-10-25 09:00:00',
            'end_at' => '2026-10-25 10:00:00',
        ]);

        TimetableLaneDispatch::create([
            'timetable_id' => $this->timetable->id,
            'source_timetable_lane_id' => $this->hqLane->id,
            'target_timetable_lane_id' => $this->guardLane->id,
            'staff_id' => $hqMember->id,
            'status' => 'dispatched',
            'dispatched_at' => now(),
            'notes' => '午前ピーク応援',
        ]);

        $response = $this->actingAs($this->user)->get(route('timetables.assignments', $this->timetable));

        $response->assertOk();
        $response->assertViewIs('timetables.assignments.index');
        $response->assertSee('班別固定配置・本部応援');
        $response->assertSee('本部');
        $response->assertSee('警備誘導班');
        $response->assertSee($hqMember->name);
        $response->assertSee($guardMember->name);
        $response->assertSee($unassigned->name);
        $response->assertSee('午前ピーク応援');

        $response->assertViewHas('totalAssignedUniqueStaffCount', 2);
        $response->assertViewHas('unassignedStaffCount', 1);
        $response->assertViewHas('activeDispatchCount', 1);
        $response->assertViewHas('initialTab', 'dispatch');

        $response->assertSee('timetable-assignments', false);
        $response->assertSee('id="assignments-workspace"', false);
        $response->assertSee('id="tab-panel-fixed"', false);
        $response->assertSee('id="tab-panel-dispatch"', false);

        $html = (string) $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);
    }

    /**
     * クエリパラメータで tab=fixed / tab=dispatch を指定した場合に初期タブへ反映されること
     */
    public function test_initial_tab_can_be_specified_via_query_param(): void
    {
        $responseFixed = $this->actingAs($this->user)->get(route('timetables.assignments', [
            $this->timetable,
            'tab' => 'fixed',
        ]));
        $responseFixed->assertOk();
        $responseFixed->assertViewHas('initialTab', 'fixed');

        $responseDispatch = $this->actingAs($this->user)->get(route('timetables.assignments', [
            $this->timetable,
            'tab' => 'dispatch',
        ]));
        $responseDispatch->assertOk();
        $responseDispatch->assertViewHas('initialTab', 'dispatch');
    }

    /**
     * 停止中のユーザーはアクセスできないこと（403）
     */
    public function test_inactive_user_cannot_access_assignment_workspace(): void
    {
        $inactiveUser = User::factory()->create([
            'role' => 'admin',
            'is_active' => false,
        ]);

        $response = $this->actingAs($inactiveUser)->get(route('timetables.assignments', $this->timetable));
        $response->assertForbidden();
    }

    /**
     * /assignments（assignments.index）がアクティブな運行日または指定運行日の班別配置ワークスペースへリダイレクトされること
     */
    public function test_assignments_index_redirects_appropriately(): void
    {
        $this->actingAs($this->user)
            ->get(route('assignments.index', ['timetable_id' => $this->timetable->id]))
            ->assertRedirect(route('timetables.assignments', $this->timetable));

        $this->actingAs($this->user)
            ->get(route('assignments.index'))
            ->assertRedirect(route('timetables.assignments', $this->timetable));

        Timetable::query()->delete();
        $this->actingAs($this->user)
            ->get(route('assignments.index'))
            ->assertRedirect(route('timetables.index'));
    }
}
