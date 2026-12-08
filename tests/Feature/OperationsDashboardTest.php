<?php

namespace Tests\Feature;

use App\DTOs\WorkspaceContextDTO;
use App\Enums\Goza\FestivalEditionStatus;
use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\WorkspaceMode;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaIncident;
use App\Models\Lane;
use App\Models\LaneRequest;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\Location;
use App\Models\Staff;
use App\Models\StaffCheckIn;
use App\Models\TaskStaffAssignment;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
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
            'status' => 'draft',
        ]);
        $masterLane = Lane::factory()->create(['name' => '本部班']);
        $lane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $masterLane->id,
            'lead_staff_id' => null,
        ]);
        TimetableTask::factory()->create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '朝礼準備',
            'required_people_count' => 3,
        ]);
        GozaApplication::factory()->create([
            'festival_edition_id' => $edition->id,
            'status' => 'received',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();

        // A案レイアウト骨格・サイドバー・コンテキストバー・チェックリスト
        $response->assertSee('id="app-sidebar"', false);
        $response->assertSee('id="global-edition-select"', false);
        $response->assertSee('id="global-timetable-select"', false);
        $response->assertSee('id="dashboard-readiness-checklist"', false);
        $response->assertSee('開催準備チェックリスト');
        $response->assertSee('担当班編成・班長任命');
        $response->assertSee('タスク計画・人員配置');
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
            'status' => 'active',
            'road_periods' => [
                ['start_time' => '09:30', 'end_time' => '17:00', 'status' => 'closed', 'label' => '歩行者天国'],
            ],
        ]);
        $masterLane = Lane::factory()->create(['name' => '交通誘導班']);
        $staff = Staff::factory()->create(['name' => '到着 太郎', 'is_active' => true]);
        $lane = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $masterLane->id,
            'lead_staff_id' => $staff->id,
        ]);

        $nowTask = TimetableTask::factory()->create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '交差点コーン監視',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'in_progress',
            'required_people_count' => 1,
        ]);
        TimetableTask::factory()->create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '昼交代ミーティング',
            'start_time' => '10:45:00',
            'end_time' => '11:30:00',
            'status' => 'not_started',
        ]);
        TaskStaffAssignment::factory()->create([
            'timetable_task_id' => $nowTask->id,
            'staff_id' => $staff->id,
            'attendance_status' => 'assigned',
        ]);
        StaffCheckIn::create([
            'timetable_id' => $timetable->id,
            'staff_id' => $staff->id,
            'checked_in_at' => now('Asia/Tokyo')->subHour(),
        ]);

        LaneRequest::create([
            'timetable_id' => $timetable->id,
            'timetable_lane_id' => $lane->id,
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
            'timetable_id' => $timetable->id,
            'attendance_status' => 'checked_in',
            'payment_completed' => true,
            'collected_amount' => 4000,
        ]);
        GozaIncident::factory()->create([
            'goza_application_id' => $gozaApp->id,
            'timetable_id' => $timetable->id,
            'description' => '通路はみ出し注意対応',
            'occurred_at' => now('Asia/Tokyo'),
        ]);

        // 当日なので自動的に当日モードでコックピットが表示されること
        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();

        $response->assertSee('id="dashboard-realtime-root"', false);
        $response->assertSee('id="ops-staff-checkin-bar"', false);
        $response->assertSee('当日モード稼働中');
        $response->assertSee('歩行者天国');
        $response->assertSee('交差点コーン監視');
        $response->assertSee('昼交代ミーティング');
        $response->assertSee('東口に増員希望');
        $response->assertSee('通路はみ出し注意対応');
        $response->assertSee('data-lane-request-action="approved"', false);
        $response->assertDontSee('rose-');

        // 厳格CSP検証と旧要請フォーム撤去確認
        $html = $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/<form[^>]*lane-requests/i', $html);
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
                'checked_in_staff_count' => 1,
                'assigned_staff_count' => 1,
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
            'status' => 'active',
        ]);
        $vendor = Vendor::factory()->create(['name' => 'たこ焼き道楽']);
        $app = GozaApplication::factory()->create([
            'festival_edition_id' => $edition->id,
            'vendor_id' => $vendor->id,
            'application_code' => 'GZ-2026-0077',
            'status' => GozaApplicationStatus::Approved->value,
        ]);
        $location = Location::factory()->create();
        $area = LayoutArea::factory()->forLocation($location)->create(['name' => '北側通り']);
        $map = LayoutMap::create(['timetable_id' => $timetable->id, 'name' => '配置図']);
        LayoutItem::create([
            'layout_map_id' => $map->id,
            'layout_area_id' => $area->id,
            'item_type' => 'booth',
            'code' => 'B99',
            'name' => 'たこ焼き道楽ブース',
            'vendor_id' => $vendor->id,
            'goza_application_id' => $app->id,
            'status' => 'confirmed',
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

        // コマ番号検索
        $boothRes = $this->actingAs($admin)->getJson(route('search.quick', ['q' => 'B99']));
        $boothRes->assertOk();
        $this->assertContains('layout_items', collect($boothRes->json('groups'))->pluck('key')->all());
    }

    /**
     * レディネスチェックの班長未指名警告は終日担当のみ対象となり、個別時間帯担当の主担当未設定では警告が出ないこと
     */
    public function test_readiness_checklist_only_requires_lead_for_full_day_lanes(): void
    {
        $edition = FestivalEdition::factory()->create(['status' => FestivalEditionStatus::Planning->value]);
        $timetable = Timetable::factory()->create(['festival_edition_id' => $edition->id, 'status' => 'draft']);
        $lead = Staff::factory()->create();

        $fullDayMaster = Lane::factory()->fullDay()->create(['name' => '終日レディネス班']);
        $timeSlotMaster = Lane::factory()->timeSlot()->create(['name' => '個別時間帯レディネス班']);

        $fullDayTl = TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $fullDayMaster->id,
            'lead_staff_id' => $lead->id,
        ]);
        TimetableLane::factory()->create([
            'timetable_id' => $timetable->id,
            'lane_id' => $timeSlotMaster->id,
            'lead_staff_id' => null,
        ]);

        /** @var ReadinessChecklistService $service */
        $service = app(ReadinessChecklistService::class);
        $context = new WorkspaceContextDTO(
            edition: $edition,
            timetable: $timetable,
            mode: WorkspaceMode::Planning,
            isAutoOperationsDay: false,
            editions: new EloquentCollection([$edition]),
            activeTimetables: new EloquentCollection([$timetable]),
            completedTimetables: new EloquentCollection,
        );

        // 個別時間帯担当が未設定でも、終日担当に班長がいれば OK 判定
        $resultOk = $service->evaluate($context);
        $lanesItemOk = collect($resultOk['items'])->firstWhere('key', 'lanes');
        $this->assertSame('ok', $lanesItemOk->status);

        // 終日担当の班長を外すと warning 判定になること
        $fullDayTl->update(['lead_staff_id' => null]);
        $resultWarn = $service->evaluate($context);
        $lanesItemWarn = collect($resultWarn['items'])->firstWhere('key', 'lanes');
        $this->assertSame('warning', $lanesItemWarn->status);
        $this->assertSame(1, $lanesItemWarn->issueCount);
    }
}
