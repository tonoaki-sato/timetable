<?php

namespace Tests\Feature;

use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\SectionDispatch;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableAssignmentWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected FestivalEdition $edition;

    protected string $targetDate = '2026-10-25';

    protected EditionSection $hqSection;

    protected EditionSection $guardSection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->edition = FestivalEdition::factory()->create([
            'name' => '2026年本祭',
            'year' => 2026,
        ]);
        Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
        ]);

        $hqMaster = Section::factory()->headquarters()->create([
            'name' => '本部',
        ]);
        $this->hqSection = EditionSection::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $hqMaster->id,
        ]);

        $guardMaster = Section::factory()->create([
            'name' => '警備誘導班',
        ]);
        $this->guardSection = EditionSection::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $guardMaster->id,
        ]);
    }

    /**
     * 未ログインユーザーはログイン画面へリダイレクトされること
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('assignments.index'));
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

        $this->hqSection->staffAssignments()->create([
            'staff_id' => $hqMember->id,
            'assignment_phase' => 'planned',
            'mobility_type' => 'flexible',
        ]);
        $this->guardSection->staffAssignments()->create([
            'staff_id' => $guardMember->id,
            'assignment_phase' => 'planned',
            'mobility_type' => 'flexible',
        ]);

        $group = TaskGroup::factory()->create(['section_id' => $this->guardSection->section_id]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '東口警戒巡回',
            'start_at' => '2026-10-25 09:00:00',
            'end_at' => '2026-10-25 10:00:00',
        ]);

        SectionDispatch::create([
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
            'source_section_id' => $this->hqSection->section_id,
            'target_section_id' => $this->guardSection->section_id,
            'staff_id' => $hqMember->id,
            'status' => 'dispatched',
            'dispatched_at' => now(),
            'notes' => '午前ピーク応援',
        ]);

        $response = $this->actingAs($this->user)->get(route('assignments.index', [
            'festival_edition_id' => $this->edition->id,
            'date' => $this->targetDate,
        ]));

        $response->assertOk();
        $response->assertViewIs('assignments.index');
        $response->assertSee('人員割り当て・応援派遣');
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
        $response->assertSee('id="tab-panel-task_groups"', false);
        $response->assertSee('id="tab-panel-sections"', false);
        $response->assertSee('id="tab-panel-availability"', false);
        $response->assertSee('id="tab-panel-dispatch"', false);

        $html = (string) $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);
    }

    /**
     * クエリパラメータで4タブを初期表示できること
     */
    public function test_initial_tab_can_be_specified_via_query_param(): void
    {
        foreach (['task_groups', 'sections', 'availability', 'dispatch'] as $tab) {
            $response = $this->actingAs($this->user)->get(route('assignments.index', [
                'festival_edition_id' => $this->edition->id,
                'tab' => $tab,
            ]));
            $response->assertOk();
            $response->assertViewHas('initialTab', $tab);
        }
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

        $response = $this->actingAs($inactiveUser)->get(route('assignments.index'));
        $response->assertForbidden();
    }
}
