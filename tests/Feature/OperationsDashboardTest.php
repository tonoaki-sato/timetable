<?php

namespace Tests\Feature;

use App\DTOs\WorkspaceContextDTO;
use App\Enums\BoothFacilityCategory;
use App\Enums\Goza\FestivalEditionStatus;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\SectionStaffRole;
use App\Enums\WorkspaceMode;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaIncident;
use App\Models\Location;
use App\Models\Section;
use App\Models\SectionRequest;
use App\Models\Staff;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use App\Models\Vendor;
use App\Services\ReadinessChecklistService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationsDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_planning_mode_renders_readiness_checklist_sidebar_and_strict_csp(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 15, 10, 0, 0, 'Asia/Tokyo'));

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create([
            'year' => 2026,
            'status' => FestivalEditionStatus::Recruiting->value,
        ]);
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'name' => '本祭1日目',
            'target_date' => '2026-10-10',
        ]);
        $masterSection = Section::factory()->create(['name' => '本部班']);
        EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
        ]);
        $group = TaskGroup::factory()->create(['section_id' => $masterSection->id]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '朝礼準備',
            'start_at' => '2026-10-10 09:00:00',
            'end_at' => '2026-10-10 10:00:00',
        ]);
        GozaApplication::factory()->create([
            'festival_edition_id' => $edition->id,
            'status' => 'received',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();

        // A案レイアウト骨格・サイドバー・コンテキストバー（回次×モードのみ・md:flex対応）・チェックリスト
        $response->assertSee('id="app-sidebar"', false);
        $response->assertSee('id="global-edition-select"', false);
        $response->assertDontSee('id="global-timetable-select"', false);
        $response->assertSee('hidden md:flex items-center gap-1.5 min-w-0', false);
        $response->assertSee('id="dashboard-readiness-checklist"', false);
        $response->assertSee('開催準備チェックリスト');
        $response->assertSee('担当班体制・班長任命');
        $response->assertSee('タスク管理');
        $response->assertSee('ござ市 申込審査・通知');

        // 厳格CSP（インラインstyle・script・イベントハンドラ不在 & Viteアセット描画）
        $html = $response->getContent();
        $this->assertStringContainsString('data-percent="', $html);
        $this->assertStringNotContainsString('style="', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*src=)[^>]*>/i', $html);
        $this->assertTrue(str_contains($html, 'dashboard.js') || str_contains($html, 'dashboard-'));
    }

    public function test_operations_mode_renders_cockpit_and_realtime_metrics_with_strict_csp(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 10, 10, 15, 0, 'Asia/Tokyo'));

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create([
            'year' => 2026,
            'status' => FestivalEditionStatus::Recruiting->value,
        ]);
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'name' => '本祭1日目',
            'target_date' => '2026-10-10',
            'start_time' => '08:00:00',
            'end_time' => '18:00:00',
            'road_periods' => [
                ['start_time' => '09:30', 'end_time' => '17:00', 'status' => 'closed', 'label' => '歩行者天国'],
            ],
        ]);
        $masterSection = Section::factory()->create(['name' => '交通誘導班']);
        $staff = Staff::factory()->create(['name' => '到着 太郎', 'is_active' => true]);
        $section = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
        ]);
        $section->staffAssignments()->create([
            'staff_id' => $staff->id,
            'role' => SectionStaffRole::Leader->value,
        ]);

        $group = TaskGroup::factory()->create(['section_id' => $masterSection->id]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '交差点コーン監視',
            'start_at' => '2026-10-10 10:00:00',
            'end_at' => '2026-10-10 11:00:00',
        ]);
        Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '昼交代ミーティング',
            'start_at' => '2026-10-10 10:45:00',
            'end_at' => '2026-10-10 11:30:00',
        ]);
        $section->members()->attach($staff->id);

        $hqMaster = Section::factory()->headquarters()->create(['name' => '本部']);
        $hqStaff = Staff::factory()->create(['name' => '本部待機スタッフ', 'is_active' => true]);
        $hqSection = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $hqMaster->id,
        ]);
        $hqSection->members()->attach($hqStaff->id);

        SectionRequest::create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
            'target_date' => '2026-10-10',
            'requested_by_staff_id' => $staff->id,
            'request_type' => 'staffing',
            'requested_count' => 2,
            'reason' => '東口に増員希望',
            'status' => 'pending',
        ]);

        $vendor = Vendor::factory()->create(['name' => '屋台テスト本舗']);
        $gozaApp = GozaApplication::factory()->create([
            'festival_edition_id' => $edition->id,
            'vendor_id' => $vendor->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        GozaDayCheckin::factory()->create([
            'goza_application_id' => $gozaApp->id,
            'day1_attendance_status' => 'checked_in',
            'day2_attendance_status' => 'expected',
            'payment_completed' => true,
            'collected_amount' => 4000,
            'collected_day' => 1,
        ]);
        GozaIncident::factory()->create([
            'festival_edition_id' => $edition->id,
            'incident_day' => 1,
            'goza_application_id' => $gozaApp->id,
            'description' => '通路はみ出し注意対応',
            'occurred_at' => now('Asia/Tokyo'),
        ]);

        // 当日なので自動的に当日モードでコックピットが表示されること
        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();

        $response->assertSee('id="dashboard-realtime-root"', false);
        $response->assertSee('id="ops-timetable-day-switcher"', false);
        $response->assertSee('id="ops-hq-standby-count"', false);
        $response->assertDontSee('id="ops-staff-checkin-bar"', false);
        $response->assertSee('当日モード稼働中');
        $response->assertSee('歩行者天国');
        $response->assertSee('交差点コーン監視');
        $response->assertSee('昼交代ミーティング');
        $response->assertSee('東口に増員希望');
        $response->assertSee('通路はみ出し注意対応');
        $response->assertSee('data-section-request-action="approved"', false);
        $response->assertSee('当日受付・集金（帳票・転記）');
        $response->assertSee('当日追加販売');
        $response->assertDontSee('未返却:');
        $response->assertDontSee('設営確認巡回');
        $response->assertDontSee('rose-');

        // 厳格CSP検証と旧要請フォーム撤去確認
        $html = $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/<form[^>]*section-requests/i', $html);
        $this->assertStringNotContainsString('style="', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*src=)[^>]*>/i', $html);

        // 当日モード時の realtime API がライブメトリクスを返すこと
        $rtRes = $this->actingAs($admin)
            ->withSession([
                'workspace.mode' => 'operations',
                'workspace.timetable_id' => $timetable->id,
            ])
            ->getJson(route('dashboard.realtime'));

        $rtRes->assertOk()
            ->assertJson([
                'status' => 'ok',
                'mode' => 'operations',
                'pending_requests_count' => 1,
                'hq_standby_count' => 1,
                'active_dispatches_count' => 0,
                'assigned_staff_count' => 2,
                'now_tasks_count' => 1,
                'goza_checked_in_count' => 1,
                'goza_incidents_count' => 1,
            ]);
    }

    public function test_viewer_role_label_is_displayed_accurately_and_command_palette_searches_screens_apps_and_booths(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $dashRes = $this->actingAs($viewer)->get(route('dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('閲覧者');

        // コマンドパレット検索検証
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition = FestivalEdition::factory()->create([
            'year' => 2026,
            'status' => FestivalEditionStatus::Recruiting->value,
        ]);
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
        ]);
        $vendor = Vendor::factory()->create(['name' => 'たこ焼き道楽']);
        $app = GozaApplication::factory()->create([
            'festival_edition_id' => $edition->id,
            'vendor_id' => $vendor->id,
            'application_code' => 'GZ-2026-0077',
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $location = Location::factory()->create();
        $area = Area::factory()->forLocation($location)->create(['name' => '北側通り']);
        $master = BoothFacilityMaster::create([
            'festival_edition_id' => $edition->id,
            'area_id' => $area->id,
            'name' => 'たこ焼き道楽ブース',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'vendor_id' => $vendor->id,
        ]);

        // 空検索でもおすすめ画面ショートカットを返す
        $emptyRes = $this->actingAs($admin)->getJson(route('search.quick'));
        $emptyRes->assertOk();
        $this->assertGreaterThan(0, $emptyRes->json('total'));
        $this->assertSame(['screens'], collect($emptyRes->json('groups'))->pluck('key')->all());

        // 画面名検索（白地図）
        $screenRes = $this->actingAs($admin)->getJson(route('search.quick', ['q' => '白地図']));
        $screenRes->assertOk();
        $this->assertContains('screens', collect($screenRes->json('groups'))->pluck('key')->all());

        // 申込番号検索
        $appRes = $this->actingAs($admin)->getJson(route('search.quick', ['q' => 'GZ-2026-0077']));
        $appRes->assertOk();
        $this->assertContains('goza_applications', collect($appRes->json('groups'))->pluck('key')->all());

        // ブース名称検索
        $boothRes = $this->actingAs($admin)->getJson(route('search.quick', ['q' => 'たこ焼き道楽ブース']));
        $boothRes->assertOk();
        $this->assertContains('booth_facility_masters', collect($boothRes->json('groups'))->pluck('key')->all());
    }

    /**
     * レディネスチェックの班長未指名警告は終日担当のみ対象となり、個別時間帯担当の主担当未設定では警告が出ないこと
     */
    public function test_readiness_checklist_only_requires_lead_for_full_day_sections(): void
    {
        $edition = FestivalEdition::factory()->create(['status' => FestivalEditionStatus::Planning->value]);
        $timetable = Timetable::factory()->draft()->create(['festival_edition_id' => $edition->id]);
        $lead = Staff::factory()->create();

        $fullDayMaster = Section::factory()->fullDay()->create(['name' => '終日レディネス班']);
        $timeSlotMaster = Section::factory()->timeSlot()->create(['name' => '個別時間帯レディネス班']);

        $fullDayEl = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $fullDayMaster->id,
        ]);
        $fullDayEl->staffAssignments()->create([
            'staff_id' => $lead->id,
            'role' => SectionStaffRole::Leader->value,
        ]);
        EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $timeSlotMaster->id,
        ]);

        /** @var ReadinessChecklistService $service */
        $service = app(ReadinessChecklistService::class);
        $context = new WorkspaceContextDTO(
            edition: $edition,
            timetable: $timetable,
            mode: WorkspaceMode::Planning,
            isAutoOperationsDay: false,
            editions: new EloquentCollection([$edition]),
            editionTimetables: new EloquentCollection([$timetable]),
        );

        // 個別時間帯担当が未設定でも、終日担当に班長がいれば OK 判定
        $resultOk = $service->evaluate($context);
        $sectionsItemOk = collect($resultOk['items'])->firstWhere('key', 'sections');
        $this->assertSame('ok', $sectionsItemOk->status);

        // 終日担当の班長を外すと warning 判定になること
        $fullDayEl->staffAssignments()->delete();
        $resultWarn = $service->evaluate($context);
        $sectionsItemWarn = collect($resultWarn['items'])->firstWhere('key', 'sections');
        $this->assertSame('warning', $sectionsItemWarn->status);
        $this->assertSame(1, $sectionsItemWarn->issueCount);
    }

    /**
     * 準備モードのレディネスチェックと GozaOperationsCard が選択中開催回次の全運行日・回次データに連動すること
     */
    public function test_readiness_checklist_evaluates_all_edition_days_and_goza_card_follows_selected_edition(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 6, 15, 10, 0, 0, 'Asia/Tokyo'));

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $edition2026 = FestivalEdition::factory()->create([
            'year' => 2026,
            'edition_number' => 34,
            'name' => '第34回 2026',
            'status' => FestivalEditionStatus::Active->value,
        ]);
        $edition2027 = FestivalEdition::factory()->create([
            'year' => 2027,
            'edition_number' => 35,
            'name' => '第35回 2027',
            'status' => FestivalEditionStatus::Planning->value,
        ]);

        $day1 = Timetable::factory()->create([
            'festival_edition_id' => $edition2026->id,
            'name' => '1日目',
            'target_date' => '2026-10-10',
        ]);
        $day2 = Timetable::factory()->create([
            'festival_edition_id' => $edition2026->id,
            'name' => '2日目',
            'target_date' => '2026-10-11',
        ]);
        $lead = Staff::factory()->create();
        $masterSection = Section::factory()->fullDay()->create(['name' => '運営班']);
        $editionSection = EditionSection::factory()->create([
            'festival_edition_id' => $edition2026->id,
            'section_id' => $masterSection->id,
        ]);
        $editionSection->staffAssignments()->create([
            'staff_id' => $lead->id,
            'role' => 'leader',
        ]);
        $group1 = TaskGroup::factory()->create(['section_id' => $masterSection->id]);
        Task::factory()->create([
            'task_group_id' => $group1->id,
            'start_at' => '2026-10-10 09:00:00',
            'end_at' => '2026-10-10 10:00:00',
        ]);
        // 2日目はタスク未設定

        GozaApplication::factory()->create([
            'festival_edition_id' => $edition2026->id,
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        GozaApplication::factory()->count(2)->create([
            'festival_edition_id' => $edition2027->id,
            'status' => GozaApplicationStatus::Received->value,
        ]);

        // 2026回次を表示: 担当班体制は回次共通でOK、ござカードは2026年の1件を表示
        $res2026 = $this->actingAs($admin)
            ->withSession(['workspace.festival_edition_id' => $edition2026->id])
            ->get(route('dashboard'));
        $res2026->assertOk();
        $res2026->assertSee('2026年');

        // 2027回次へ切替: 2027年の審査待ち2件がござカードに表示され、運行日程未登録案内になる
        $res2027 = $this->actingAs($admin)
            ->withSession(['workspace.festival_edition_id' => $edition2027->id])
            ->get(route('dashboard'));
        $res2027->assertOk();
        $res2027->assertSee('第35回 2027 に運行日程が未登録です');
        $res2027->assertSee('審査待ち: 2件');
    }
}
