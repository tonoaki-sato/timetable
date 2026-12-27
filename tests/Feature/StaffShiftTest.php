<?php

namespace Tests\Feature;

use App\Actions\Section\DownloadSectionRollCallPdfAction;
use App\Enums\SectionDispatchStatus;
use App\Enums\SectionStaffRole;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Section;
use App\Models\SectionDispatch;
use App\Models\SectionRequest;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StaffShiftTest extends TestCase
{
    use RefreshDatabase;

    private Staff $staff;

    private FestivalEdition $edition;

    private Timetable $timetable;

    private Section $sectionMaster;

    private EditionSection $section;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staff = Staff::factory()->create([
            'name' => '木村 拓也',
            'kana' => 'キムラ タクヤ',
            'affiliation' => '本部運営委員会',
            'is_active' => true,
        ]);

        $this->edition = FestivalEdition::factory()->create(['year' => now()->year]);
        $this->timetable = Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'target_date' => now()->format('Y-m-d'),
            'name' => 'まつり本番 1日目',
        ]);

        $this->sectionMaster = Section::factory()->create([
            'name' => '給水設備班',
        ]);
        $this->section = EditionSection::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $this->sectionMaster->id,
        ]);
    }

    public function test_can_access_my_shift_with_valid_token(): void
    {
        $response = $this->get(route('staff.myshift', ['token' => $this->staff->access_token]));

        $response->assertStatus(200);
        $response->assertSee('木村 拓也');
        $response->assertSee('マイタイムテーブル');
        $response->assertCookie('staff_token', $this->staff->access_token);
    }

    public function test_my_shift_updates_last_accessed_at(): void
    {
        $this->assertNull($this->staff->last_accessed_at);

        $this->get(route('staff.myshift', ['token' => $this->staff->access_token]));

        $this->staff->refresh();
        $this->assertNotNull($this->staff->last_accessed_at);
    }

    public function test_my_shift_shows_affiliated_section_tasks_and_hq_dispatch_banner(): void
    {
        $hqMaster = Section::factory()->headquarters()->create(['name' => '本部班']);
        $hqSection = EditionSection::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $hqMaster->id,
        ]);
        $unrelatedMaster = Section::factory()->create(['name' => '他班']);
        EditionSection::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $unrelatedMaster->id,
        ]);

        $dateStr = $this->timetable->target_date->format('Y-m-d');
        $hqSection->staffAssignments()->create([
            'staff_id' => $this->staff->id,
            'role' => SectionStaffRole::Member->value,
        ]);
        SectionDispatch::create([
            'festival_edition_id' => $this->edition->id,
            'target_date' => $dateStr,
            'source_section_id' => $hqMaster->id,
            'target_section_id' => $this->sectionMaster->id,
            'staff_id' => $this->staff->id,
            'status' => SectionDispatchStatus::Dispatched->value,
            'dispatched_at' => now(),
            'notes' => '給水補助応援',
        ]);

        $sectionGroup = TaskGroup::factory()->create(['section_id' => $this->sectionMaster->id]);
        $unrelatedGroup = TaskGroup::factory()->create(['section_id' => $unrelatedMaster->id]);
        Task::factory()->create([
            'task_group_id' => $sectionGroup->id,
            'title' => '給水所A タンク設置',
            'start_at' => "{$dateStr} 09:00:00",
            'end_at' => "{$dateStr} 10:00:00",
        ]);
        Task::factory()->create([
            'task_group_id' => $unrelatedGroup->id,
            'title' => '他班のみの極秘タスク',
            'start_at' => "{$dateStr} 09:00:00",
            'end_at' => "{$dateStr} 10:00:00",
        ]);

        $response = $this->get(route('staff.myshift', ['token' => $this->staff->access_token]));

        $response->assertStatus(200);
        $response->assertSee('本部応援・一時派遣中');
        $response->assertSee('給水補助応援');
        $response->assertSee('給水所A タンク設置');
        $response->assertDontSee('必要 2名以上');
        $response->assertDontSee('他班のみの極秘タスク');
    }

    public function test_access_with_invalid_or_inactive_token_is_denied(): void
    {
        $this->get('/my/shift/invalid-token-99999')->assertStatus(404);

        $inactiveStaff = Staff::factory()->create(['is_active' => false]);
        $this->get(route('staff.myshift', ['token' => $inactiveStaff->access_token]))->assertStatus(404);
    }

    public function test_check_in_feature_is_removed_and_leader_can_download_roll_call_pdf(): void
    {
        $this->assertFalse(Route::has('staff.myshift.checkin'));

        $this->get(route('staff.myshift', ['token' => $this->staff->access_token]))
            ->assertOk()
            ->assertDontSee('id="checkInBtn"', false)
            ->assertDontSee('現場到着（受付）');

        $leader = Staff::factory()->create(['name' => '高橋 班長', 'kana' => 'タカハシ ハンチョウ', 'is_active' => true]);
        $member = Staff::factory()->create(['name' => '井上 固定', 'kana' => 'イノウエ コテイ', 'is_active' => true]);
        $outsider = Staff::factory()->create(['name' => '外部 スタッフ', 'is_active' => true]);

        $parentMaster = Section::factory()->fullDay()->create(['name' => '総務統括班']);
        $childMaster = Section::factory()->timeSlot()->create(['name' => '案内子班', 'parent_section_id' => $parentMaster->id]);

        $parentEl = EditionSection::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $parentMaster->id,
            'meeting_point' => '本陣前',
        ]);
        $parentEl->staffAssignments()->create([
            'staff_id' => $leader->id,
            'role' => SectionStaffRole::Leader->value,
        ]);
        $parentEl->staffAssignments()->create([
            'staff_id' => $member->id,
            'role' => SectionStaffRole::Member->value,
        ]);

        $childEl = EditionSection::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $childMaster->id,
        ]);
        $childEl->staffAssignments()->create([
            'staff_id' => $this->staff->id,
            'role' => SectionStaffRole::Leader->value,
        ]);

        $leaderMyShiftRes = $this->get(route('staff.myshift', ['token' => $leader->access_token]));
        $leaderMyShiftRes->assertOk()
            ->assertSee(route('staff.myshift.roll-call-pdf', [
                'token' => $leader->access_token,
                'editionSection' => $parentEl->id,
            ], false), false);

        $pdfRes = $this->get(route('staff.myshift.roll-call-pdf', [
            'token' => $leader->access_token,
            'editionSection' => $parentEl->id,
        ]));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        /** @var DownloadSectionRollCallPdfAction $action */
        $action = app(DownloadSectionRollCallPdfAction::class);
        $dompdf = $action->renderDompdfForEditionSection($parentEl, includeChildren: true);
        $this->assertInstanceOf(Dompdf::class, $dompdf);
        $basePageStyle = $dompdf->getCss()->get_page_styles()['base'] ?? null;
        $this->assertNotNull($basePageStyle);
        $this->assertGreaterThan(0, $basePageStyle->margin_top);
        $this->assertGreaterThan(0, $basePageStyle->margin_left);

        $viewData = $action->buildViewData($this->edition, collect([$parentEl->load(['section', 'staffAssignments.staff']), $childEl->load(['section', 'staffAssignments.staff'])]));
        $html = view('pdf.section_roll_call', [...$viewData, 'japaneseFontPath' => ''])->render();
        $this->assertStringContainsString('総務統括班', $html);
        $this->assertStringContainsString('高橋 班長', $html);
        $this->assertStringContainsString('井上 固定', $html);
        $this->assertStringContainsString('案内子班', $html);
        $this->assertStringContainsString('本陣前', $html);

        $this->get(route('staff.myshift.roll-call-pdf', [
            'token' => $outsider->access_token,
            'editionSection' => $parentEl->id,
        ]))->assertStatus(403);
    }

    public function test_legacy_my_find_and_progress_status_routes_are_removed(): void
    {
        $this->get('/my/find')->assertStatus(404);
        $this->assertFalse(Route::has('staff.myshift.assignment-status'));
        $this->assertFalse(Route::has('staff.myshift.section-task-status'));
    }

    public function test_my_shift_displays_now_next_location_lead_and_fixed_comembers(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 17, 10, 15, 0));

        try {
            $todayTimetable = Timetable::factory()->create([
                'festival_edition_id' => $this->edition->id,
                'target_date' => '2026-10-17',
                'name' => '本祭運行',
            ]);
            $leadStaff = Staff::factory()->create(['name' => '佐藤 班長', 'is_active' => true]);
            $coMember = Staff::factory()->create(['name' => '鈴木 同班', 'is_active' => true]);

            $master = Section::factory()->create(['name' => '巡回班', 'icon' => '🚶']);
            $eSection = EditionSection::factory()->create([
                'festival_edition_id' => $this->edition->id,
                'section_id' => $master->id,
            ]);
            $eSection->staffAssignments()->create([
                'staff_id' => $leadStaff->id,
                'role' => SectionStaffRole::Leader->value,
            ]);
            $eSection->staffAssignments()->create([
                'staff_id' => $this->staff->id,
                'role' => SectionStaffRole::Member->value,
            ]);
            $eSection->staffAssignments()->create([
                'staff_id' => $coMember->id,
                'role' => SectionStaffRole::Member->value,
            ]);

            $group = TaskGroup::factory()->create(['section_id' => $master->id]);
            Task::factory()->create([
                'task_group_id' => $group->id,
                'title' => '午前現在進行タスク',
                'location' => '東口テント',
                'content' => '来場者案内を実施する。',
                'start_at' => '2026-10-17 10:00:00',
                'end_at' => '2026-10-17 11:00:00',
            ]);
            Task::factory()->create([
                'task_group_id' => $group->id,
                'title' => '午後予定タスク',
                'start_at' => '2026-10-17 11:30:00',
                'end_at' => '2026-10-17 12:30:00',
            ]);

            $response = $this->get(route('staff.myshift', [
                'token' => $this->staff->access_token,
                'timetable_id' => $todayTimetable->id,
            ]));

            $response->assertStatus(200);
            $response->assertSee('NOW 進行中');
            $response->assertSee('NEXT 次の予定');
            $response->assertSee('午前現在進行タスク');
            $response->assertSee('午後予定タスク');
            $response->assertSee('東口テント');
            $response->assertSee('佐藤 班長');
            $response->assertSee('来場者案内を実施する。');
            $response->assertSee('鈴木 同班');
            $response->assertDontSee('必要 2名');
            $response->assertDontSee('必要 3名以上');
            $response->assertDontSee('未完了のみ');
            $response->assertDontSee('assignmentStatusBtn');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_completed_timetables_are_hidden_on_my_shift(): void
    {
        $completedEdition = FestivalEdition::factory()->create(['year' => now()->subYear()->year]);
        $completedTimetable = Timetable::factory()->create([
            'festival_edition_id' => $completedEdition->id,
            'target_date' => now()->subYear()->format('Y-m-d'),
            'name' => '完了済み運行テスト',
        ]);
        $completedSection = EditionSection::factory()->create([
            'festival_edition_id' => $completedEdition->id,
        ]);
        $completedSection->staffAssignments()->create([
            'staff_id' => $this->staff->id,
            'role' => SectionStaffRole::Member->value,
        ]);
        $completedGroup = TaskGroup::factory()->create(['section_id' => $completedSection->section_id]);
        $completedDate = $completedTimetable->target_date->format('Y-m-d');
        Task::factory()->create([
            'task_group_id' => $completedGroup->id,
            'title' => '過去完了タスク',
            'start_at' => "{$completedDate} 09:00:00",
            'end_at' => "{$completedDate} 10:00:00",
        ]);

        $response = $this->get(route('staff.myshift', ['token' => $this->staff->access_token]));
        $response->assertStatus(200);
        $response->assertDontSee('完了済み運行テスト');
        $response->assertDontSee('過去完了タスク');
    }

    public function test_write_endpoints_respect_operation_day_lifecycle(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 10, 9, 0, 0));

        try {
            $tomorrow = Timetable::factory()->create([
                'festival_edition_id' => $this->edition->id,
                'target_date' => '2026-10-11',
                'name' => '明日運行テスト',
            ]);
            $staff = Staff::factory()->create(['is_active' => true]);
            $section = EditionSection::factory()->create([
                'festival_edition_id' => $this->edition->id,
            ]);
            $section->staffAssignments()->create([
                'staff_id' => $staff->id,
                'role' => SectionStaffRole::Leader->value,
            ]);

            $this->get(route('staff.myshift', ['token' => $staff->access_token, 'timetable_id' => $tomorrow->id]))
                ->assertOk()
                ->assertSee('id="myshiftReadOnlyBanner"', false);

            $this->postJson(route('staff.myshift.section-requests.store', [
                'token' => $staff->access_token,
                'editionSection' => $section->id,
            ]), [
                'target_date' => '2026-10-11',
                'request_type' => 'staffing',
                'requested_count' => 1,
            ])->assertStatus(422);

            Carbon::setTestNow(Carbon::create(2026, 10, 11, 8, 30, 0));

            $this->postJson(route('staff.myshift.section-requests.store', [
                'token' => $staff->access_token,
                'editionSection' => $section->id,
            ]), [
                'target_date' => '2026-10-11',
                'request_type' => 'staffing',
                'requested_count' => 2,
                'reason' => '当日応援要請',
            ])->assertStatus(200);

            $this->assertDatabaseHas('section_requests', [
                'festival_edition_id' => $this->edition->id,
                'section_id' => $section->section_id,
                'target_date' => '2026-10-11',
                'requested_by_staff_id' => $staff->id,
                'requested_count' => 2,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_my_shift_displays_parent_and_child_command_consoles(): void
    {
        Carbon::setTestNow(Carbon::parse($this->timetable->target_date->format('Y-m-d').' 10:00:00'));

        try {
            $childLead = Staff::factory()->create(['name' => '中村 主担当', 'is_active' => true]);

            $hqMaster = Section::factory()->fullDay()->create(['name' => '統括本部']);
            $chochinMaster = Section::factory()->timeSlot()->create(['name' => 'ちょうちん担当', 'parent_section_id' => $hqMaster->id]);

            $parentEl = EditionSection::factory()->create([
                'festival_edition_id' => $this->edition->id,
                'section_id' => $hqMaster->id,
            ]);
            $parentEl->staffAssignments()->create([
                'staff_id' => $this->staff->id,
                'role' => SectionStaffRole::Leader->value,
            ]);

            $childEl = EditionSection::factory()->create([
                'festival_edition_id' => $this->edition->id,
                'section_id' => $chochinMaster->id,
            ]);
            $childEl->staffAssignments()->create([
                'staff_id' => $childLead->id,
                'role' => SectionStaffRole::Leader->value,
            ]);

            $chochinGroup = TaskGroup::factory()->create(['section_id' => $chochinMaster->id]);
            $dateStr = $this->timetable->target_date->format('Y-m-d');
            Task::factory()->create([
                'task_group_id' => $chochinGroup->id,
                'title' => '提灯掲揚マイシフト',
                'start_at' => "{$dateStr} 09:00:00",
                'end_at' => "{$dateStr} 10:00:00",
            ]);

            SectionRequest::create([
                'festival_edition_id' => $this->edition->id,
                'section_id' => $chochinMaster->id,
                'target_date' => $dateStr,
                'requested_by_staff_id' => $childLead->id,
                'request_type' => 'staffing',
                'requested_count' => 1,
                'reason' => '脚立補助',
                'status' => 'pending',
            ]);

            $parentRes = $this->get(route('staff.myshift', ['token' => $this->staff->access_token]));
            $parentRes->assertStatus(200);
            $parentRes->assertSee('班長コンソール');
            $parentRes->assertSee('管轄する子班・主担当（全 1 件）');
            $parentRes->assertSee('ちょうちん担当');
            $parentRes->assertSee('中村 主担当');
            $parentRes->assertDontSee('到着済');
            $parentRes->assertSee('管轄子班からの未対応要請');
            $parentRes->assertSee('脚立補助');
            $parentRes->assertDontSee('name="timetable_task_id"', false);

            $childRes = $this->get(route('staff.myshift', ['token' => $childLead->access_token]));
            $childRes->assertStatus(200);
            $childRes->assertSee('主担当コンソール');
            $childRes->assertSee('個別時間帯担当');
            $childRes->assertSee('統括班:');
            $childRes->assertSee('統括本部');
            $childRes->assertSee($this->staff->name);
            $childRes->assertDontSee('必要 2名以上');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_my_shift_scopes_day_of_assignment_to_target_date(): void
    {
        $day1Date = $this->timetable->target_date->format('Y-m-d');
        $day2Date = $this->timetable->target_date->copy()->addDay()->format('Y-m-d');
        $day2Timetable = Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'target_date' => $day2Date,
            'name' => '2日目運行テスト',
        ]);

        $dayOfStaff = Staff::factory()->create(['name' => '当日参加 太郎', 'is_active' => true]);
        $daySectionMaster = Section::factory()->create(['name' => '当日応援先班']);
        $daySection = EditionSection::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'section_id' => $daySectionMaster->id,
        ]);
        $daySection->staffAssignments()->create([
            'staff_id' => $dayOfStaff->id,
            'role' => SectionStaffRole::Member->value,
            'is_day_of' => true,
            'is_fixed' => false,
            'target_date' => $day1Date,
        ]);
        $sectionGroup = TaskGroup::factory()->create(['section_id' => $daySectionMaster->id]);
        Task::factory()->create([
            'task_group_id' => $sectionGroup->id,
            'title' => '1日目限定班タスク',
            'start_at' => "{$day1Date} 13:00:00",
            'end_at' => "{$day1Date} 14:00:00",
        ]);
        Task::factory()->create([
            'task_group_id' => $sectionGroup->id,
            'title' => '2日目限定班タスク',
            'start_at' => "{$day2Date} 13:00:00",
            'end_at' => "{$day2Date} 14:00:00",
        ]);

        $resDay1 = $this->get(route('staff.myshift', [
            'token' => $dayOfStaff->access_token,
            'timetable_id' => $this->timetable->id,
        ]));
        $resDay1->assertOk()
            ->assertSee('当日応援先班')
            ->assertSee('1日目限定班タスク');

        $resDay2 = $this->get(route('staff.myshift', [
            'token' => $dayOfStaff->access_token,
            'timetable_id' => $day2Timetable->id,
        ]));
        $resDay2->assertOk()
            ->assertDontSee('2日目限定班タスク');
    }

    public function test_shift_endpoints_are_rate_limited(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $response = $this->get(route('staff.myshift', ['token' => $this->staff->access_token]));
            $response->assertStatus(200);
        }

        $this->get(route('staff.myshift', ['token' => $this->staff->access_token]))->assertStatus(429);
    }

    public function test_shift_response_sets_token_url_protection_headers(): void
    {
        $response = $this->get(route('staff.myshift', ['token' => $this->staff->access_token]));

        $response->assertOk();
        $response->assertHeader('Referrer-Policy', 'no-referrer');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
    }

    public function test_leader_request_checks_timetable_within_same_festival_edition(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 11, 9, 0, 0));

        try {
            $otherEdition = FestivalEdition::factory()->create(['year' => 2027]);
            Timetable::factory()->create([
                'festival_edition_id' => $otherEdition->id,
                'target_date' => '2026-10-11',
                'name' => '別回次同日運行テスト',
            ]);

            $leader = Staff::factory()->create(['is_active' => true]);
            $editionASection = EditionSection::factory()->create([
                'festival_edition_id' => $this->edition->id,
            ]);
            $editionASection->staffAssignments()->create([
                'staff_id' => $leader->id,
                'role' => SectionStaffRole::Leader->value,
            ]);

            // 自回次には 2026-10-11 の運行計画が存在しないため、別回次に同日レコードがあっても422で拒否されること
            $this->postJson(route('staff.myshift.section-requests.store', [
                'token' => $leader->access_token,
                'editionSection' => $editionASection->id,
            ]), [
                'target_date' => '2026-10-11',
                'request_type' => 'staffing',
                'requested_count' => 1,
                'reason' => '別回次混線防止テスト',
            ])->assertStatus(422);

            $this->assertDatabaseMissing('section_requests', [
                'festival_edition_id' => $this->edition->id,
                'section_id' => $editionASection->section_id,
                'target_date' => '2026-10-11',
                'requested_by_staff_id' => $leader->id,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }
}
