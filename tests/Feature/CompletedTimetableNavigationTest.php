<?php

namespace Tests\Feature;

use App\Enums\BoothFacilityCategory;
use App\Enums\BoothType;
use App\Enums\Goza\FestivalEditionStatus;
use App\Enums\SiteMapShape;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\ConeMapBar;
use App\Models\ConeMapBarricade;
use App\Models\ConeMapCallout;
use App\Models\ConeMapCone;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaIncident;
use App\Models\Lane;
use App\Models\Location;
use App\Models\LogisticsOperation;
use App\Models\LogisticsOperationItem;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\SiteMapPlacement;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
use App\Models\User;
use App\Models\Vendor;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Support\NavigationCache;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompletedTimetableNavigationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private FestivalEdition $edition;

    private Timetable $completedTimetable;

    private Timetable $activeTimetable;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 10, 11, 10, 0, 0, 'Asia/Tokyo'));

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->edition = FestivalEdition::factory()->create([
            'year' => 2025,
            'edition_number' => 33,
            'name' => '第33回 保土ケ谷宿場まつり（2025）',
            'status' => FestivalEditionStatus::Completed->value,
        ]);

        $baseMap = SiteBaseMap::factory()->asDefault()->create([
            'name' => '完了検証白地図',
        ]);

        $this->completedTimetable = Timetable::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'name' => '2025年 1日目 本祭',
            'target_date' => '2025-10-12',
            'start_time' => '08:30:00',
            'end_time' => '18:00:00',
        ]);

        $edition2026 = FestivalEdition::factory()->create([
            'year' => 2026,
            'edition_number' => 34,
            'name' => '第34回 保土ケ谷宿場まつり（2026）',
            'status' => FestivalEditionStatus::Active->value,
        ]);

        $this->activeTimetable = Timetable::factory()->create([
            'festival_edition_id' => $edition2026->id,
            'name' => '2026年 1日目 本祭',
            'target_date' => '2026-10-11',
            'start_time' => '08:30:00',
            'end_time' => '18:00:00',
        ]);

        $completedBoothMap = SiteMap::factory()->boothFacility()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $baseMap->id,
            'title' => '2025 ブース・設備配置図',
        ]);
        $completedConeMap = SiteMap::factory()->cone()->create([
            'festival_edition_id' => $this->edition->id,
            'site_base_map_id' => $baseMap->id,
            'title' => '2025 カラーコーン配置図',
        ]);

        // 完了済み運行日に紐づく全カテゴリのデータを作成
        $staff = Staff::factory()->create(['is_active' => true]);
        $masterLane = Lane::factory()->create(['name' => '会場運営班']);
        $lane = TimetableLane::factory()->create([
            'timetable_id' => $this->completedTimetable->id,
            'lane_id' => $masterLane->id,
            'lead_staff_id' => $staff->id,
        ]);
        $lane->fixedStaff()->attach($staff->id);
        TimetableTask::factory()->create([
            'timetable_id' => $this->completedTimetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '本部テント設営',
            'start_time' => '08:30:00',
            'end_time' => '10:00:00',
            'required_people_count' => 2,
        ]);

        $equipment = Equipment::factory()->committee()->create(['name' => '本部テント']);
        $operation = LogisticsOperation::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'target_date' => $this->completedTimetable->target_date,
            'status' => 'completed',
        ]);
        LogisticsOperationItem::factory()->create([
            'logistics_operation_id' => $operation->id,
            'equipment_id' => $equipment->id,
            'item_name' => $equipment->name,
        ]);

        $location = Location::factory()->create();
        $area = Area::factory()->forLocation($location)->create(['name' => '本陣エリア']);

        $vendor = Vendor::factory()->create(['name' => 'テスト商店']);
        $gozaApp = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendor->id,
            'status' => 'approved',
            'fire_usage_type' => 'none',
            'has_in_store_handwash' => false,
        ]);

        GozaDayCheckin::factory()->create([
            'goza_application_id' => $gozaApp->id,
            'timetable_id' => $this->completedTimetable->id,
        ]);
        GozaIncident::factory()->create([
            'goza_application_id' => $gozaApp->id,
            'timetable_id' => $this->completedTimetable->id,
        ]);

        $master = BoothFacilityMaster::create([
            'festival_edition_id' => $this->edition->id,
            'area_id' => $area->id,
            'name' => '完了アーカイブ出店',
            'category' => BoothFacilityCategory::GozaGeneralGoods->value,
            'booth_type' => BoothType::Tent->value,
            'vendor_id' => $vendor->id,
        ]);
        $master->gozaBoothAssignment()->create([
            'goza_application_id' => $gozaApp->id,
            'booth_units' => 1.0,
        ]);

        SiteMapPlacement::create([
            'site_map_id' => $completedBoothMap->id,
            'booth_facility_master_id' => $master->id,
            'shape' => SiteMapShape::BoothWithTent->value,
            'pos_x' => 100.0,
            'pos_y' => 100.0,
            'width' => 20.0,
            'height' => 20.0,
            'label_override' => 'Z01',
        ]);

        $coneA = ConeMapCone::create([
            'site_map_id' => $completedConeMap->id,
            'equipment_id' => $equipment->id,
            'pos_x' => 120.0,
            'pos_y' => 120.0,
        ]);
        $coneB = ConeMapCone::create([
            'site_map_id' => $completedConeMap->id,
            'equipment_id' => $equipment->id,
            'pos_x' => 135.0,
            'pos_y' => 120.0,
        ]);
        ConeMapBar::create([
            'site_map_id' => $completedConeMap->id,
            'equipment_id' => $equipment->id,
            'start_cone_id' => $coneA->id,
            'end_cone_id' => $coneB->id,
        ]);
        ConeMapBarricade::create([
            'site_map_id' => $completedConeMap->id,
            'equipment_id' => $equipment->id,
            'barricade_type' => 'type_a',
            'pos_x' => 160.0,
            'pos_y' => 160.0,
        ]);
        ConeMapCallout::create([
            'site_map_id' => $completedConeMap->id,
            'target_cone_id' => $coneA->id,
            'anchor_x' => 120.0,
            'anchor_y' => 120.0,
            'box_x' => 140.0,
            'box_y' => 95.0,
            'body' => 'アーカイブ注意メモ',
        ]);
    }

    /**
     * 運行完了済みの詳細画面（timetables.show）がアーカイブバナー・全帳票リンク付きで表示され、重複ポータルが削除されていること
     */
    public function test_completed_timetable_show_acts_as_full_portal_with_counts_and_reports(): void
    {
        $response = $this->actingAs($this->admin)->get(route('timetables.show', $this->completedTimetable));
        $response->assertOk();

        // アーカイブバナー
        $response->assertSee('運行完了済みの記録（アーカイブ）を表示中');
        $response->assertSee('2025年10月12日');

        // 重複ポータルカード（全16画面ポータル）が削除され、主要機能へはコンテキストバーで移動できること
        $response->assertDontSee('全16画面');
        $response->assertSee(route('booth-facility-masters.index', ['festival_edition_id' => $this->completedTimetable->festival_edition_id]), false);

        // 全帳票PDF/CSVリンク（運行4種 + 白地図一覧 + ござ市4種）
        $expectedReportLinks = [
            route('timetables.print-matrix', $this->completedTimetable),
            route('timetables.lanes.print', $this->completedTimetable),
            route('logistics.print', ['festival_edition_id' => $this->completedTimetable->festival_edition_id]),
            route('timetables.print-assignments', $this->completedTimetable),
            route('site-maps.index', ['festival_edition_id' => $this->completedTimetable->festival_edition_id]),
            route('timetables.goza.reports.permits-pdf', $this->completedTimetable),
            route('timetables.goza.reports.reception-ledger-pdf', $this->completedTimetable),
            route('timetables.goza.reports.reception-ledger-csv', $this->completedTimetable),
            route('timetables.goza.reports.health-center-pdf', $this->completedTimetable),
        ];
        foreach ($expectedReportLinks as $url) {
            $response->assertSee($url);
        }

        // Strict CSP 検証
        $html = $response->getContent();
        $this->assertStringNotContainsString('style="', $html);
        $this->assertStringNotContainsString('onclick="', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*src=)[^>]*>/i', $html);
    }

    /**
     * 運行完了済み運行情報に紐づく運行別画面が200 OKで閲覧でき、コンテキストバーの日程切替先が同一画面を維持すること（回帰テスト）
     */
    public function test_all_completed_timetable_pages_are_accessible_and_preserve_route_on_switch(): void
    {
        $this->actingAs($this->admin);

        $pages = [
            [
                'url' => route('timetable.index', ['timetable_id' => $this->completedTimetable->id]),
                'active_switch_target' => route('timetable.index', ['timetable_id' => $this->activeTimetable->id]),
            ],
            [
                'url' => route('timetables.lanes.index', $this->completedTimetable),
                'active_switch_target' => route('timetables.lanes.index', $this->activeTimetable),
            ],
            [
                'url' => route('timetables.tasks.index', $this->completedTimetable),
                'active_switch_target' => route('timetables.tasks.index', $this->activeTimetable),
            ],
            [
                'url' => route('timetables.assignments', $this->completedTimetable),
                'active_switch_target' => route('timetables.assignments', $this->activeTimetable),
            ],
            [
                'url' => route('timetables.goza.checkin.index', $this->completedTimetable),
                'active_switch_target' => route('timetables.goza.checkin.index', $this->activeTimetable),
            ],
            [
                'url' => route('timetables.goza.setup-patrol.index', $this->completedTimetable),
                'active_switch_target' => route('timetables.goza.setup-patrol.index', $this->activeTimetable),
            ],
            [
                'url' => route('timetables.goza.incidents.index', $this->completedTimetable),
                'active_switch_target' => route('timetables.goza.incidents.index', $this->activeTimetable),
            ],
        ];

        foreach ($pages as $page) {
            $res = $this->get($page['url']);
            $this->assertSame(200, $res->getStatusCode(), "Failed loading completed page: {$page['url']}");

            $content = $res->getContent();
            $this->assertStringContainsString('運行完了済みの記録（アーカイブ）を表示中', $content);
            $this->assertStringContainsString('id="timetable-day-switcher"', $content);

            // 上部コンテキストバーに開催回次セレクトが存在し（運行日プルダウンは廃止）、POST切替で別回次の同一機能URLへ誘導されること
            $this->assertStringContainsString('id="global-edition-select"', $content);
            $this->assertStringNotContainsString('id="global-timetable-select"', $content);
            $switchRes = $this->post(route('workspace-context.update'), [
                'festival_edition_id' => $this->activeTimetable->festival_edition_id,
                'changed_field' => 'edition',
                'current_url' => $page['url'],
            ]);
            $switchRes->assertRedirect($page['active_switch_target']);
        }
    }

    /**
     * 運行情報一覧画面（timetables.index）に完了件数チップ・全関連画面への管理メニュー・JS/モーダルDOMが描画されること
     */
    public function test_timetables_index_displays_completed_count_and_full_action_menu(): void
    {
        $response = $this->actingAs($this->admin)->get(route('timetables.index'));
        $response->assertOk();

        $response->assertSee('すべての運行日 (2)');
        $response->assertSee('運行中 (1)');
        $response->assertSee('運行完了 (1)');

        // 完了済み行の管理メニューにマスター・白地図一覧・ござ市リンクが含まれること
        $response->assertSee(route('booth-facility-masters.index', ['festival_edition_id' => $this->completedTimetable->festival_edition_id]), false);
        $response->assertSee(route('site-maps.index', ['festival_edition_id' => $this->completedTimetable->festival_edition_id]), false);
        $response->assertSee(route('timetables.goza.checkin.index', $this->completedTimetable), false);
        $response->assertSee(route('timetables.goza.setup-patrol.index', $this->completedTimetable), false);
        $response->assertSee(route('timetables.goza.incidents.index', $this->completedTimetable), false);

        // モーダルDOMおよび専用JSアセットの存在検証
        $response->assertSee('id="modal-timetable-form"', false);
        $response->assertSee('id="btn-open-create-timetable"', false);
        $this->assertMatchesRegularExpression('/timetables(?:-[a-zA-Z0-9_-]+)?\.js/', $response->getContent());
    }

    /**
     * 開催回次管理画面（festival-editions.index）の詳細モーダルペイロードに紐づく運行情報のshow_urlが含まれること
     */
    public function test_festival_editions_index_payload_includes_timetable_show_links(): void
    {
        $response = $this->actingAs($this->admin)->get(route('festival-editions.index'));
        $response->assertOk();

        $html = $response->getContent();
        $expectedShowUrl = str_replace('/', '\\/', route('timetables.show', $this->completedTimetable));
        $this->assertTrue(
            str_contains($html, route('timetables.show', $this->completedTimetable))
                || str_contains($html, $expectedShowUrl),
            'Festival edition modal payload should include timetables.show URL.'
        );
        $this->assertStringContainsString('運行完了', $html);
    }

    /**
     * グローバルヘッダーに開催回次セレクトのみが描画され（運行日プルダウンなし）、NavigationCache::forgetTimetables() が完了リストを最新化すること
     */
    public function test_global_header_excludes_completed_and_navigation_cache_invalidates_completed_list(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertOk();

        $html = $response->getContent();
        $headerStart = strpos($html, '<header');
        $headerEnd = strpos($html, '</header>');
        $headerHtml = substr($html, (int) $headerStart, (int) $headerEnd - (int) $headerStart);

        $this->assertStringContainsString('id="global-edition-select"', $headerHtml);
        $this->assertStringNotContainsString('id="global-timetable-select"', $headerHtml);
        $this->assertStringContainsString('第34回', $headerHtml);

        $repo = app(TimetableRepositoryInterface::class);
        $this->assertCount(1, $repo->getCompletedTimetables());

        Timetable::factory()->create([
            'name' => '2024年 過去まつり',
            'target_date' => '2024-10-13',
        ]);

        // Timetable::saved フック経由で NavigationCache::forgetTimetables() が呼ばれ最新化されること
        $completed = $repo->getCompletedTimetables();
        $this->assertCount(2, $completed);
        $this->assertSame('2025年 1日目 本祭', $completed->first()?->name);

        app(NavigationCache::class)->forgetTimetables();
        $this->assertCount(2, $repo->getCompletedTimetables());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }
}
