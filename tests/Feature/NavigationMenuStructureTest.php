<?php

namespace Tests\Feature;

use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationMenuStructureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private Timetable $timetable;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        $this->timetable = Timetable::factory()->create([
            'name' => '本祭2026',
            'status' => 'active',
            'target_date' => now()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
        ]);
    }

    /**
     * 独立した「本部状況」リンクが削除され、A案サイドバーのホーム・司令塔内に本部ダッシュボードが存在すること
     */
    public function test_standalone_dashboard_link_is_removed_and_integrated_into_day_operations(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        $response->assertDontSee('<span>本部状況</span>', false);
        $response->assertSee('本部ダッシュボード');
        $response->assertSee(route('dashboard'));
    }

    /**
     * 「運行・人員」ワークスペースに当日進行表・スタッフタイムライン・搬出入タイムラインが含まれ、当日スタッフ登録が含まれないこと
     */
    public function test_day_operations_menu_contains_expected_items(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        $response->assertSee(route('timetable.index', ['timetable_id' => $this->timetable->id]));

        $response->assertSee(route('timetables.staff-timeline', $this->timetable));
        $response->assertSee('スタッフタイムライン');
        $response->assertDontSee('人員当日配置');

        $response->assertDontSee('当日スタッフ登録');
        $response->assertDontSee(route('staff.create'));

        $response->assertSee(route('timetables.logistics-timeline', $this->timetable));
        $response->assertSee('搬出入タイムライン');
        $response->assertDontSee('搬出入チェック');
    }

    /**
     * 左サイドバーが4ワークスペース（「ホーム・司令塔」「運行・人員」「ござ市・会場」「リソース・設定」）順に並び、旧5ドロップダウンが廃止されていること
     */
    public function test_global_navigation_order_and_print_menu_removal(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        $response->assertSee('id="app-sidebar"', false);
        $response->assertSeeInOrder([
            'ホーム・司令塔',
            '運行・人員',
            'ござ市・会場',
            'リソース・設定',
        ]);

        // ござ市・会場のスリム化後リンクが含まれていること
        $response->assertSee(route('festival-editions.index'));
        $response->assertSee(route('goza.pricing.index'));
        $response->assertSee(route('goza.applications.index'));
        $response->assertSee('申込一覧・審査・取込');
        $response->assertSee(route('goza.equipments.summary'));
        $response->assertSee('貸出備品集計・精算');
        $response->assertSee(route('timetables.goza.extinguishers.index', $this->timetable));
        $response->assertSee(route('timetables.goza.checkin.index', $this->timetable));
        $response->assertSee(route('timetables.goza.setup-patrol.index', $this->timetable));
        $response->assertSee(route('timetables.goza.incidents.index', $this->timetable));
        $response->assertDontSee(route('goza.applications.import'));
        $response->assertDontSee(route('goza.settlement.index'));

        // 旧メニュー名称は存在しないこと
        $response->assertDontSee('帳票・印刷');
        $response->assertDontSee('全体・マスター帳票');
        $response->assertDontSee('運行準備ナビ');

        // 削除された /preparation-navigator は 404 となること
        $this->get('/preparation-navigator')->assertStatus(404);
        $this->get('/preparation-navigator/run')->assertStatus(404);
    }

    /**
     * 「運行・人員」ワークスペースに担当班編成・タスク計画・人員事前配置・搬出入計画が含まれ、運行準備ナビが削除されていること
     */
    public function test_planning_menu_contains_task_plan_and_advance_assignment(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        $response->assertDontSee('運行準備ナビ');

        $response->assertSee(route('timetables.index'));
        $response->assertSee('運行日程管理');

        $response->assertSee(route('timetables.lanes.index', $this->timetable));
        $response->assertSee('担当班編成');

        $response->assertSee(route('timetables.tasks.index', $this->timetable));
        $response->assertSee('タスク計画');
        $response->assertDontSee('作業タスク台帳');

        $response->assertSee(route('timetables.assignments', $this->timetable));
        $response->assertSee('人員事前配置');

        $response->assertSee(route('timetables.logistics.index', $this->timetable));
        $response->assertSee('搬出入計画');

        $response->assertSee(route('calendar.index'));
        $response->assertSee('総合カレンダー・スケジュール');
        preg_match('/<aside id="app-sidebar".*?<\/aside>/s', $response->getContent(), $sidebarMatches);
        $this->assertNotEmpty($sidebarMatches);
        $this->assertStringNotContainsString(route('schedules.index'), $sidebarMatches[0]);
        $response->assertSee(route('timetables.cone-maps.editor', $this->timetable));
        $response->assertSee('カラーコーン配置');
    }

    /**
     * リソース・設定メニューに統合された各マスター入口が重複なく1回ずつ（デスクトップ・モバイル各1箇所＝計2箇所）配置されていること
     */
    public function test_master_data_menu_does_not_contain_duplicate_lanes(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        $response->assertSee(route('staff.index'));
        $response->assertSee('スタッフ・組織・担当班');
        $response->assertSee(route('vendors.index'));
        $response->assertSee(route('equipments.index'));
        $response->assertSee('機材・搬出入パターン');
        $response->assertSee(route('locations.index'));
        $response->assertSee('拠点・拠点タイプ');
        $response->assertSee(route('layout-areas.index'));
        $response->assertSee('会場エリア・白地図マスター');

        // 水平タブバー側へ統合したサブルートはサイドバーに重複出力されないこと
        $response->assertDontSee(route('organizations.index'));
        $response->assertDontSee(route('lanes.index'));
        $response->assertDontSee(route('equipment-patterns.index'));
        $response->assertDontSee(route('location-types.index'));
        $response->assertDontSee(route('site-base-maps.index'));

        $html = $response->getContent();
        $this->assertSame(2, substr_count($html, route('staff.index')));
        $this->assertSame(2, substr_count($html, route('vendors.index')));
        $this->assertSame(2, substr_count($html, route('equipments.index')));
        $this->assertSame(2, substr_count($html, route('locations.index')));
        $this->assertSame(2, substr_count($html, route('layout-areas.index')));
    }

    /**
     * グローバルメニューから帳票・印刷が削除され、運行詳細画面側の区分B専用カードおよび個別帳票ルートは維持されていること
     */
    public function test_reports_menu_removed_from_global_nav_while_detail_reports_remain(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        $response->assertDontSee('帳票・印刷');
        $response->assertDontSee('全体・マスター帳票 (区分A)');
        $response->assertDontSee('個別名札緊急印刷');
        $response->assertDontSee('/logistics/print');
        $response->assertDontSee(route('timetables.logistics.print', $this->timetable));

        $timetableResponse = $this->actingAs($this->admin)->get(route('timetables.show', $this->timetable));
        $timetableResponse->assertStatus(200);
        $timetableResponse->assertSee('運行日別・現場帳票（PDF印刷）');
        $timetableResponse->assertSee(route('timetables.print-matrix', $this->timetable));
        $timetableResponse->assertSee(route('timetables.lanes.print', $this->timetable));
        $timetableResponse->assertSee(route('timetables.logistics.print', $this->timetable));
        $timetableResponse->assertSee(route('timetables.print-assignments', $this->timetable));
        $timetableResponse->assertSee('スタッフ別タスク一覧');
    }

    /**
     * ユーザー管理がリソース・設定メニューに配置され、非アクティブユーザーには非表示であること
     */
    public function test_user_management_is_in_system_menu_and_role_restricted(): void
    {
        $adminRes = $this->actingAs($this->admin)->get(route('dashboard'));
        $adminRes->assertSee(route('users.index'));
        $adminRes->assertSee('ユーザー管理');

        $inactive = User::factory()->create(['is_active' => false]);
        $inactiveRes = $this->actingAs($inactive)->get(route('dashboard'));
        $inactiveRes->assertStatus(403);
    }

    /**
     * 新メニューの全主要リンク先が 200 OK (またはリダイレクト成功) を返すこと
     */
    public function test_all_navigated_routes_return_ok(): void
    {
        $this->actingAs($this->admin);

        Timetable::factory()->create([
            'name' => '前夜祭2026',
            'status' => 'planning',
            'target_date' => now()->addDay()->toDateString(),
            'start_time' => '17:00:00',
            'end_time' => '21:00:00',
        ]);

        $this->get(route('timetable-tasks.index'))
            ->assertRedirect(route('timetables.tasks.index', $this->timetable));
        $this->get(route('timetable-lanes.index'))
            ->assertRedirect(route('timetables.lanes.index', $this->timetable));
        $this->get(route('assignments.index'))
            ->assertRedirect(route('timetables.assignments', $this->timetable));
        $this->get(route('logistics.index'))
            ->assertRedirect(route('timetables.logistics.index', $this->timetable));

        $routesToTest = [
            route('dashboard'),
            route('timetable.index', ['timetable_id' => $this->timetable->id]),
            route('timetables.staff-timeline', $this->timetable),
            route('staff.create'),
            route('timetables.logistics.index', $this->timetable),
            route('timetables.index'),
            route('lanes.index'),
            route('timetables.lanes.index', $this->timetable),
            route('timetables.assignments', $this->timetable),
            route('calendar.index'),
            route('schedules.index'),
            route('staff.index'),
            route('equipments.index'),
            route('locations.index'),
            route('location-types.index'),
            route('site-base-maps.index'),
            route('layout-areas.index'),
            route('timetables.print-assignments', $this->timetable),
            route('timetables.logistics.print', $this->timetable),
            route('timetables.cone-maps.editor', $this->timetable),
            route('timetables.goza.extinguishers.index', $this->timetable),
            route('timetables.goza.checkin.index', $this->timetable),
            route('timetables.goza.setup-patrol.index', $this->timetable),
            route('timetables.goza.incidents.index', $this->timetable),
            route('goza.equipments.summary'),
            route('goza.settlement.index'),
            route('staff.print-cards'),
            route('manual.index'),
            route('presentation.index'),
            route('users.index'),
        ];

        foreach ($routesToTest as $url) {
            $response = $this->get($url);
            $this->assertSame(200, $response->getStatusCode(), "Route {$url} failed with status {$response->getStatusCode()}");
        }
    }

    /**
     * 運行日程が0件の場合、担当班編成・タスク計画・人員事前配置・搬出入計画のリンクが無効化されグレーアウトされること
     */
    public function test_navigation_links_disabled_and_grayed_out_when_no_timetables_exist(): void
    {
        Timetable::query()->delete();

        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        $response->assertSee(route('staff.index'));
        $response->assertDontSee(route('timetable-lanes.index'));
        $response->assertDontSee(route('timetable-tasks.index'));
        $response->assertDontSee(route('assignments.index'));
        $response->assertDontSee(route('logistics.index'));
        $response->assertDontSee(route('logistics-timeline.index'));

        $response->assertSee('担当班編成');
        $response->assertSee('タスク計画');
        $response->assertSee('人員事前配置');
        $response->assertSee('搬出入計画');
        $response->assertSee('搬出入タイムライン');

        $response->assertSee('cursor-not-allowed');
        $response->assertSee('運行日程の登録が必要です');

        $this->get(route('timetable-lanes.index'))->assertRedirect(route('timetables.index'));
        $this->get(route('lanes.index'))->assertStatus(200);
        $this->get(route('timetable-tasks.index'))->assertRedirect(route('timetables.index'));
        $this->get(route('assignments.index'))->assertRedirect(route('timetables.index'));
        $this->get(route('logistics.index'))->assertRedirect(route('timetables.index'));
        $this->get(route('logistics-timeline.index'))->assertRedirect(route('timetables.index'));
    }
}
