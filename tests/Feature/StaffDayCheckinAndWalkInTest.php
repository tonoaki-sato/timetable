<?php

namespace Tests\Feature;

use App\Enums\SectionStaffRole;
use App\Enums\StaffAttendanceStatus;
use App\Models\EditionSection;
use App\Models\EditionSectionStaff;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\Staff;
use App\Models\StaffDayCheckin;
use App\Models\Timetable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffDayCheckinAndWalkInTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $viewer;

    private FestivalEdition $edition;

    private string $targetDate = '2026-10-18';

    private EditionSection $hqSection;

    private EditionSection $guideSection;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 10, 18, 9, 0, 0, 'Asia/Tokyo'));

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->edition = FestivalEdition::factory()->create(['year' => 2026]);
        Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
        ]);

        $hqMaster = Section::factory()->headquarters()->create(['name' => '本部']);
        $guideMaster = Section::factory()->create(['name' => '案内班']);

        $this->hqSection = EditionSection::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $hqMaster->id,
            'meeting_point' => '本陣前テント',
        ]);
        $this->guideSection = EditionSection::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $guideMaster->id,
            'meeting_point' => '北口ゲート',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_can_update_attendance_and_distribution_checks(): void
    {
        $staff = Staff::factory()->create(['name' => '受付 太郎', 'is_active' => true]);
        $this->hqSection->staffAssignments()->create([
            'staff_id' => $staff->id,
            'role' => SectionStaffRole::Member->value,
        ]);

        // 受付済にする → checked_in_at が自動セットされる
        $res1 = $this->actingAs($this->admin)->postJson(route('assignments.checkins.upsert'), [
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
            'staff_id' => $staff->id,
            'attendance_status' => StaffAttendanceStatus::Present->value,
        ]);

        $res1->assertOk()->assertJsonPath('checkin.attendance_status', 'present');
        $checkin = StaffDayCheckin::where('staff_id', $staff->id)->firstOrFail();
        $this->assertNotNull($checkin->checked_in_at);

        // 配布物のみ部分更新 → attendance_status は維持される
        $res2 = $this->actingAs($this->admin)->postJson(route('assignments.checkins.upsert'), [
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
            'staff_id' => $staff->id,
            'happi_distributed' => true,
            'materials_distributed' => true,
            'badge_distributed' => false,
        ]);

        $res2->assertOk()
            ->assertJsonPath('checkin.attendance_status', 'present')
            ->assertJsonPath('checkin.happi_distributed', true)
            ->assertJsonPath('checkin.materials_distributed', true)
            ->assertJsonPath('checkin.badge_distributed', false);

        // 欠席に変更 → checked_in_at がクリアされる
        $res3 = $this->actingAs($this->admin)->postJson(route('assignments.checkins.upsert'), [
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
            'staff_id' => $staff->id,
            'attendance_status' => StaffAttendanceStatus::Absent->value,
        ]);

        $res3->assertOk()->assertJsonPath('checkin.attendance_status', 'absent');
        $this->assertNull($checkin->fresh()->checked_in_at);
    }

    public function test_admin_can_register_walk_in_staff_and_receive_qr_svg(): void
    {
        $res = $this->actingAs($this->admin)->postJson(route('assignments.walk-in.store'), [
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
            'edition_section_id' => $this->guideSection->id,
            'name' => '飛込 次郎',
            'kana' => 'トビコミ ジロウ',
            'affiliation' => '当日ボランティア',
            'badge_distributed' => false,
            'happi_distributed' => true,
            'materials_distributed' => true,
            'notes' => '15時まで参加',
        ]);

        $res->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('staff.name', '飛込 次郎')
            ->assertJsonPath('staff.section_name', '案内班');

        $this->assertStringContainsString('<svg', (string) $res->json('staff.qr_svg'));
        $this->assertStringContainsString('/my/shift/', (string) $res->json('staff.myshift_url'));

        $staff = Staff::where('name', '飛込 次郎')->firstOrFail();

        $this->assertDatabaseHas('edition_section_staff', [
            'edition_section_id' => $this->guideSection->id,
            'staff_id' => $staff->id,
            'role' => SectionStaffRole::Member->value,
            'is_day_of' => true,
            'is_fixed' => false,
        ]);

        $this->assertDatabaseHas('staff_day_checkins', [
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
            'staff_id' => $staff->id,
            'attendance_status' => StaffAttendanceStatus::Present->value,
            'badge_distributed' => false,
            'happi_distributed' => true,
            'materials_distributed' => true,
        ]);

        // 同名重複登録は 422 でブロックされる
        $this->actingAs($this->admin)->postJson(route('assignments.walk-in.store'), [
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
            'edition_section_id' => $this->hqSection->id,
            'name' => '飛込 次郎',
            'kana' => 'トビコミ ジロウ',
        ])->assertStatus(422);
    }

    public function test_viewer_cannot_update_checkins_or_register_walk_in(): void
    {
        $staff = Staff::factory()->create(['is_active' => true]);

        $this->actingAs($this->viewer)->postJson(route('assignments.checkins.upsert'), [
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
            'staff_id' => $staff->id,
            'attendance_status' => StaffAttendanceStatus::Present->value,
        ])->assertForbidden();

        $this->actingAs($this->viewer)->postJson(route('assignments.walk-in.store'), [
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
            'edition_section_id' => $this->hqSection->id,
            'name' => '権限 なし',
            'kana' => 'ケンゲン ナシ',
        ])->assertForbidden();
    }

    public function test_checkin_tab_renders_assigned_staff_and_myshift_shows_meeting_point_and_checkin_status(): void
    {
        $leader = Staff::factory()->create(['name' => '案内班長', 'is_active' => true]);
        $member = Staff::factory()->create(['name' => '案内メンバー', 'is_active' => true]);

        EditionSectionStaff::factory()->leader()->create([
            'edition_section_id' => $this->guideSection->id,
            'staff_id' => $leader->id,
        ]);
        EditionSectionStaff::factory()->create([
            'edition_section_id' => $this->guideSection->id,
            'staff_id' => $member->id,
        ]);
        StaffDayCheckin::factory()->present()->create([
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->targetDate,
            'staff_id' => $member->id,
        ]);

        // 管理画面チェックインタブ表示
        $this->actingAs($this->admin)
            ->get(route('assignments.index', [
                'festival_edition_id' => $this->edition->id,
                'date' => $this->targetDate,
                'tab' => 'checkin',
            ]))
            ->assertOk()
            ->assertSee('案内班長')
            ->assertSee('案内メンバー')
            ->assertSee('北口ゲート')
            ->assertSee('当日飛び込み登録＆即時配置');

        // メンバーのマイシフト画面に集合場所と受付済表示が出る
        $this->get(route('staff.myshift', ['token' => $member->access_token]))
            ->assertOk()
            ->assertSee('北口ゲート')
            ->assertSee('本日の受付: 受付済');
    }
}
