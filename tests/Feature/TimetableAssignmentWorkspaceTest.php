<?php

namespace Tests\Feature;

use App\Enums\SectionStaffRole;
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
            'meeting_point' => '本陣前テント',
        ]);

        $guardMaster = Section::factory()->create([
            'name' => '警備誘導班',
        ]);
        $this->guardSection = EditionSection::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $guardMaster->id,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('assignments.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_unified_assignment_workspace(): void
    {
        $hqMember = Staff::factory()->create(['name' => '佐藤 太郎', 'is_active' => true]);
        $guardLeader = Staff::factory()->create(['name' => '鈴木 一郎', 'is_active' => true]);
        $unassigned = Staff::factory()->create(['name' => '高橋 花子', 'is_active' => true]);

        $this->hqSection->staffAssignments()->create([
            'staff_id' => $hqMember->id,
            'role' => SectionStaffRole::Member->value,
            'is_day_of' => false,
            'is_fixed' => false,
        ]);
        $this->guardSection->staffAssignments()->create([
            'staff_id' => $guardLeader->id,
            'role' => SectionStaffRole::Leader->value,
            'is_day_of' => false,
            'is_fixed' => false,
        ]);

        $group = TaskGroup::factory()->create(['section_id' => $this->guardSection->section_id]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '東口警戒巡回',
            'start_at' => '2026-10-25 09:00:00',
            'end_at' => '2026-10-25 10:00:00',
            'required_people_count' => 3,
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
        $response->assertSee('人員配置');
        $response->assertSee('本部');
        $response->assertSee('本陣前テント');
        $response->assertSee('警備誘導班');
        $response->assertSee($hqMember->name);
        $response->assertSee($guardLeader->name);
        $response->assertSee($unassigned->name);
        $response->assertSee('午前ピーク応援');

        $response->assertViewHas('totalAssignedUniqueStaffCount', 2);
        $response->assertViewHas('unassignedStaffCount', 1);
        $response->assertViewHas('activeDispatchCount', 1);
        $response->assertViewHas('leadersConfiguredCount', 1);
        $response->assertViewHas('initialTab', 'planning');

        $response->assertSee('assignments-', false);
        $response->assertSee('id="assignments-workspace"', false);
        $response->assertSee('id="tab-panel-planning"', false);
        $response->assertSee('id="tab-panel-checkin"', false);
        $response->assertSee('id="tab-panel-dispatch"', false);
        $response->assertSee('id="modal-section-add"', false);
        $response->assertSee('id="modal-section-edit"', false);
        $response->assertSee('id="modal-walk-in"', false);
        $response->assertSee('id="modal-staff-qr"', false);

        $html = (string) $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(?:\bsrc=|\bnonce=))[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);
    }

    public function test_initial_tab_can_be_specified_via_query_param(): void
    {
        foreach (['planning', 'checkin', 'dispatch'] as $tab) {
            $response = $this->actingAs($this->user)->get(route('assignments.index', [
                'festival_edition_id' => $this->edition->id,
                'tab' => $tab,
            ]));
            $response->assertOk();
            $response->assertViewHas('initialTab', $tab);
        }
    }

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
