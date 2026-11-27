<?php

namespace Tests\Feature;

use App\Enums\Goza\FestivalEditionStatus;
use App\Models\ConeMapBar;
use App\Models\ConeMapBarricade;
use App\Models\ConeMapCallout;
use App\Models\ConeMapCone;
use App\Models\Equipment;
use App\Models\EquipmentLogisticsPlan;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaExtinguisherAllocation;
use App\Models\GozaIncident;
use App\Models\Lane;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\Location;
use App\Models\SiteBaseMap;
use App\Models\SiteMapPlacement;
use App\Models\Staff;
use App\Models\TaskStaffAssignment;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
use App\Models\User;
use App\Models\Vendor;
use App\Repositories\Contracts\TimetableRepositoryInterface;
use App\Support\NavigationCache;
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
            'site_base_map_id' => $baseMap->id,
            'name' => '2025年 1日目 本祭',
            'target_date' => '2025-10-12',
            'start_time' => '08:30:00',
            'end_time' => '18:00:00',
            'status' => 'completed',
        ]);

        $this->activeTimetable = Timetable::factory()->create([
            'site_base_map_id' => $baseMap->id,
            'name' => '2026年 1日目 本祭',
            'target_date' => '2026-10-11',
            'start_time' => '08:30:00',
            'end_time' => '18:00:00',
            'status' => 'active',
        ]);

        // 完了済み運行日に紐づく全カテゴリのデータを作成
        $staff = Staff::factory()->create(['is_active' => true]);
        $masterLane = Lane::factory()->create(['name' => '会場運営班']);
        $lane = TimetableLane::factory()->create([
            'timetable_id' => $this->completedTimetable->id,
            'lane_id' => $masterLane->id,
            'lead_staff_id' => $staff->id,
        ]);
        $task = TimetableTask::factory()->create([
            'timetable_id' => $this->completedTimetable->id,
            'timetable_lane_id' => $lane->id,
            'title' => '本部テント設営',
            'start_time' => '08:30:00',
            'end_time' => '10:00:00',
            'required_people_count' => 2,
        ]);
        TaskStaffAssignment::factory()->create([
            'timetable_task_id' => $task->id,
            'staff_id' => $staff->id,
        ]);

        $equipment = Equipment::factory()->committee()->create(['name' => '本部テント']);
        EquipmentLogisticsPlan::factory()->create([
            'timetable_id' => $this->completedTimetable->id,
            'equipment_id' => $equipment->id,
            'status' => 'completed',
        ]);

        $location = Location::factory()->create();
        $area = LayoutArea::factory()->forLocation($location)->create(['name' => '本陣エリア']);
        $layoutMap = LayoutMap::create([
            'timetable_id' => $this->completedTimetable->id,
            'name' => '2025配置図',
        ]);

        $vendor = Vendor::factory()->create(['name' => 'テスト商店']);
        $gozaApp = GozaApplication::factory()->create([
            'festival_edition_id' => $this->edition->id,
            'vendor_id' => $vendor->id,
            'status' => 'approved',
        ]);

        $extinguisher = GozaExtinguisherAllocation::factory()->create([
            'timetable_id' => $this->completedTimetable->id,
            'extinguisher_code' => 'EX-901',
        ]);
        GozaDayCheckin::factory()->create([
            'goza_application_id' => $gozaApp->id,
            'timetable_id' => $this->completedTimetable->id,
        ]);
        GozaIncident::factory()->create([
            'goza_application_id' => $gozaApp->id,
            'timetable_id' => $this->completedTimetable->id,
        ]);

        $layoutItem = LayoutItem::create([
            'layout_map_id' => $layoutMap->id,
            'layout_area_id' => $area->id,
            'item_type' => 'booth',
            'code' => 'Z01',
            'name' => '完了アーカイブ出店',
            'status' => 'confirmed',
            'category' => 'general',
            'booth_type' => 'tent',
            'vendor_id' => $vendor->id,
            'goza_application_id' => $gozaApp->id,
            'extinguisher_allocation_id' => $extinguisher->id,
            'fire_usage_type' => 'none',
            'has_in_store_handwash' => false,
        ]);

        SiteMapPlacement::create([
            'timetable_id' => $this->completedTimetable->id,
            'site_base_map_id' => $baseMap->id,
            'layout_item_id' => $layoutItem->id,
            'pos_x' => 100.0,
            'pos_y' => 100.0,
            'width' => 20.0,
            'height' => 20.0,
            'label' => 'Z01',
        ]);

        $coneA = ConeMapCone::create([
            'timetable_id' => $this->completedTimetable->id,
            'site_base_map_id' => $baseMap->id,
            'pos_x' => 120.0,
            'pos_y' => 120.0,
        ]);
        $coneB = ConeMapCone::create([
            'timetable_id' => $this->completedTimetable->id,
            'site_base_map_id' => $baseMap->id,
            'pos_x' => 135.0,
            'pos_y' => 120.0,
        ]);
        ConeMapBar::create([
            'timetable_id' => $this->completedTimetable->id,
            'site_base_map_id' => $baseMap->id,
            'start_cone_id' => $coneA->id,
            'end_cone_id' => $coneB->id,
        ]);
        ConeMapBarricade::create([
            'timetable_id' => $this->completedTimetable->id,
            'site_base_map_id' => $baseMap->id,
            'barricade_type' => 'type_a',
            'pos_x' => 160.0,
            'pos_y' => 160.0,
        ]);
        ConeMapCallout::create([
            'timetable_id' => $this->completedTimetable->id,
            'site_base_map_id' => $baseMap->id,
            'target_cone_id' => $coneA->id,
            'anchor_x' => 120.0,
            'anchor_y' => 120.0,
            'box_x' => 140.0,
            'box_y' => 95.0,
            'body' => 'アーカイブ注意メモ',
        ]);
    }

    /**
     * 運行完了済みの詳細画面（timetables.show）が全16画面ポータル・全帳票リンク・アーカイブバナー付きで表示されること
     */
    public function test_completed_timetable_show_acts_as_full_portal_with_counts_and_reports(): void
    {
        $response = $this->actingAs($this->admin)->get(route('timetables.show', $this->completedTimetable));
        $response->assertOk();

        // アーカイブバナー
        $response->assertSee('運行完了済みの記録（アーカイブ）を表示中');
        $response->assertSee('2025年10月12日');

        // 全16画面ポータルへのリンク
        $expectedPageLinks = [
            route('timetable.index', ['timetable_id' => $this->completedTimetable->id]),
            route('timetables.lane-timeline', $this->completedTimetable),
            route('timetables.staff-timeline', $this->completedTimetable),
            route('timetables.logistics-timeline', $this->completedTimetable),
            route('timetables.lanes.index', $this->completedTimetable),
            route('timetables.tasks.index', $this->completedTimetable),
            route('timetables.assignments', $this->completedTimetable),
            route('timetables.logistics.index', $this->completedTimetable),
            route('timetables.layouts.index', $this->completedTimetable),
            route('timetables.layouts.booths', $this->completedTimetable),
            route('timetables.site-maps.editor', $this->completedTimetable),
            route('timetables.cone-maps.editor', $this->completedTimetable),
            route('timetables.goza.extinguishers.index', $this->completedTimetable),
            route('timetables.goza.checkin.index', $this->completedTimetable),
            route('timetables.goza.setup-patrol.index', $this->completedTimetable),
            route('timetables.goza.incidents.index', $this->completedTimetable),
        ];
        foreach ($expectedPageLinks as $url) {
            $response->assertSee($url, false);
        }

        // 全帳票PDF/CSVリンク（運行4種 + 図面2種 + ござ市5種）
        $expectedReportLinks = [
            route('timetables.print-matrix', $this->completedTimetable),
            route('timetables.lanes.print', $this->completedTimetable),
            route('timetables.logistics.print', $this->completedTimetable),
            route('timetables.print-assignments', $this->completedTimetable),
            route('timetables.site-maps.pdf', $this->completedTimetable),
            route('timetables.cone-maps.pdf', ['timetable' => $this->completedTimetable, 'emphasis' => 1, 'show_booths' => 0]),
            route('timetables.goza.reports.permits-pdf', $this->completedTimetable),
            route('timetables.goza.reports.reception-ledger-pdf', $this->completedTimetable),
            route('timetables.goza.reports.reception-ledger-csv', $this->completedTimetable),
            route('timetables.goza.reports.health-center-pdf', $this->completedTimetable),
            route('timetables.goza.reports.fire-department-pdf', $this->completedTimetable),
        ];
        foreach ($expectedReportLinks as $url) {
            $response->assertSee($url);
        }

        // 件数バッジの表示確認（コーン2 + バー1 + バリケード1 + 吹出1 = 5件）
        $response->assertSee('1配置');
        $response->assertSee('5件');
        $response->assertSee('1本');

        // Strict CSP 検証
        $html = $response->getContent();
        $this->assertStringNotContainsString('style="', $html);
        $this->assertStringNotContainsString('onclick="', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*src=)[^>]*>/i', $html);
    }

    /**
     * 運行完了済み運行情報に紐づく全16画面が200 OKで閲覧でき、コンテキストバーの日程切替先が同一画面を維持すること（回帰テスト）
     */
    public function test_all_16_completed_timetable_pages_are_accessible_and_preserve_route_on_switch(): void
    {
        $this->actingAs($this->admin);

        $pages = [
            [
                'url' => route('timetable.index', ['timetable_id' => $this->completedTimetable->id]),
                'active_switch_target' => route('timetable.index', ['timetable_id' => $this->activeTimetable->id]),
            ],
            [
                'url' => route('timetables.lane-timeline', $this->completedTimetable),
                'active_switch_target' => route('timetables.lane-timeline', $this->activeTimetable),
            ],
            [
                'url' => route('timetables.staff-timeline', $this->completedTimetable),
                'active_switch_target' => route('timetables.staff-timeline', $this->activeTimetable),
            ],
            [
                'url' => route('timetables.logistics-timeline', $this->completedTimetable),
                'active_switch_target' => route('timetables.logistics-timeline', $this->activeTimetable),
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
                'url' => route('timetables.logistics.index', $this->completedTimetable),
                'active_switch_target' => route('timetables.logistics.index', $this->activeTimetable),
            ],
            [
                'url' => route('timetables.layouts.index', $this->completedTimetable),
                'active_switch_target' => route('timetables.layouts.index', $this->activeTimetable),
            ],
            [
                'url' => route('timetables.layouts.booths', $this->completedTimetable),
                'active_switch_target' => route('timetables.layouts.booths', $this->activeTimetable),
            ],
            [
                'url' => route('timetables.site-maps.editor', $this->completedTimetable),
                'active_switch_target' => route('timetables.site-maps.editor', $this->activeTimetable),
            ],
            [
                'url' => route('timetables.cone-maps.editor', $this->completedTimetable),
                'active_switch_target' => route('timetables.cone-maps.editor', $this->activeTimetable),
            ],
            [
                'url' => route('timetables.goza.extinguishers.index', $this->completedTimetable),
                'active_switch_target' => route('timetables.goza.extinguishers.index', $this->activeTimetable),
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
            $this->assertStringContainsString('<optgroup label="運行完了（アーカイブ）">', $content);

            // セレクト内の別運行日への切り替え先が、同じ種類の画面になっていること
            $selectStart = strpos($content, '<select data-action="navigate-on-change"');
            $this->assertNotFalse($selectStart, "Context bar select missing on {$page['url']}");
            $selectEnd = strpos($content, '</select>', $selectStart);
            $selectHtml = substr($content, $selectStart, $selectEnd - $selectStart);
            $this->assertStringContainsString('value="' . $page['active_switch_target'] . '"', $selectHtml, "Target switch route mismatch on {$page['url']}");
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

        // 完了済み行の管理メニューに配置計画・図面・ござ市リンクが含まれること
        $response->assertSee(route('timetables.layouts.index', $this->completedTimetable), false);
        $response->assertSee(route('timetables.layouts.booths', $this->completedTimetable), false);
        $response->assertSee(route('timetables.site-maps.editor', $this->completedTimetable), false);
        $response->assertSee(route('timetables.cone-maps.editor', $this->completedTimetable), false);
        $response->assertSee(route('timetables.goza.extinguishers.index', $this->completedTimetable), false);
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
     * グローバルヘッダーには引き続き未完了のみ表示され、NavigationCache::forgetTimetables() が完了済みキャッシュも無効化すること
     */
    public function test_global_header_excludes_completed_and_navigation_cache_invalidates_completed_list(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertOk();

        $html = $response->getContent();
        $headerStart = strpos($html, '<header');
        $headerEnd = strpos($html, '</header>');
        $headerHtml = substr($html, (int) $headerStart, (int) $headerEnd - (int) $headerStart);

        $this->assertStringContainsString('2026年 1日目 本祭', $headerHtml);
        $this->assertStringNotContainsString('2025年 1日目 本祭', $headerHtml);

        $repo = app(TimetableRepositoryInterface::class);
        $this->assertCount(1, $repo->getCompletedTimetables());

        Timetable::factory()->create([
            'name' => '2024年 過去まつり',
            'target_date' => '2024-10-13',
            'status' => 'completed',
        ]);

        // Timetable::saved フック経由で NavigationCache::forgetTimetables() が呼ばれ最新化されること
        $completed = $repo->getCompletedTimetables();
        $this->assertCount(2, $completed);
        $this->assertSame('2025年 1日目 本祭', $completed->first()?->name);

        app(NavigationCache::class)->forgetTimetables();
        $this->assertCount(2, $repo->getCompletedTimetables());
    }
}
