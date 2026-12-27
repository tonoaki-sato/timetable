<?php

namespace Tests\Feature;

use App\Models\FestivalEdition;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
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
     * 「運行・人員」ワークスペースに統合4項目が含まれ、当日スタッフ登録が含まれず、各詳細画面のコンテキストバーからタイムライン等へ遷移できること
     */
    public function test_day_operations_menu_contains_expected_items(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        preg_match('/<aside id="app-sidebar".*?<\/aside>/s', $response->getContent(), $sidebarMatches);
        $this->assertNotEmpty($sidebarMatches);
        $sidebarHtml = $sidebarMatches[0];

        $this->assertStringContainsString(route('timetable.index', ['timetable_id' => $this->timetable->id]), $sidebarHtml);
        $this->assertStringContainsString('当日進行表・帳票', $sidebarHtml);
        $this->assertStringContainsString(route('tasks.index'), $sidebarHtml);
        $this->assertStringContainsString('タスク管理', $sidebarHtml);
        $this->assertStringContainsString(route('assignments.index'), $sidebarHtml);
        $this->assertStringContainsString('人員配置', $sidebarHtml);
        $this->assertStringNotContainsString('担当班体制', $sidebarHtml);
        $this->assertStringNotContainsString('班別配置・応援', $sidebarHtml);
        $this->assertStringNotContainsString('搬入出管理', $sidebarHtml);
        $this->assertStringNotContainsString('当日スタッフ登録', $sidebarHtml);
        $this->assertStringNotContainsString('/staff/create', $sidebarHtml);

        // 人員配置画面および昇格後の資機材手配・レンタル画面へ遷移でき、タブが年次2タブのみであること
        $assignRes = $this->actingAs($this->admin)->get(route('assignments.index', ['festival_edition_id' => $this->timetable->festival_edition_id]));
        $assignRes->assertOk()->assertSee('人員配置');

        $edition = FestivalEdition::factory()->create();
        $rentalsRes = $this->actingAs($this->admin)->get(route('equipments.rentals.index', ['festival_edition_id' => $edition->id]));
        $rentalsRes->assertOk()
            ->assertSee(route('equipments.requirements.index', ['festival_edition_id' => $edition->id]))
            ->assertSee('年次必要数・在庫')
            ->assertSee(route('equipments.rentals.index', ['festival_edition_id' => $edition->id]))
            ->assertSee('レンタル数量・料金')
            ->assertSee('資機材手配・レンタルセクション');

        // サイドバーの二重ハイライト防止: 資機材手配・レンタル画面では「資機材手配・レンタル」のみがアクティブ
        preg_match('/<aside id="app-sidebar".*?<\/aside>/s', $rentalsRes->getContent(), $rentalsSidebarMatches);
        $this->assertNotEmpty($rentalsSidebarMatches);
        $this->assertMatchesRegularExpression('/<a\b[^>]*bg-indigo-600[^>]*>(?:(?!<\/a>).)*資機材手配・レンタル(?:(?!<\/a>).)*<\/a>/s', $rentalsSidebarMatches[0]);
        $this->assertDoesNotMatchRegularExpression('/<a\b[^>]*bg-indigo-600[^>]*>(?:(?!<\/a>).)*機材・拠点・会場(?:(?!<\/a>).)*<\/a>/s', $rentalsSidebarMatches[0]);

        $reqRes = $this->actingAs($this->admin)->get(route('equipments.requirements.index', ['festival_edition_id' => $edition->id]));
        $reqRes->assertOk();
        preg_match('/<aside id="app-sidebar".*?<\/aside>/s', $reqRes->getContent(), $reqSidebarMatches);
        $this->assertNotEmpty($reqSidebarMatches);
        $this->assertMatchesRegularExpression('/<a\b[^>]*bg-indigo-600[^>]*>(?:(?!<\/a>).)*資機材手配・レンタル(?:(?!<\/a>).)*<\/a>/s', $reqSidebarMatches[0]);
        $this->assertDoesNotMatchRegularExpression('/<a\b[^>]*bg-indigo-600[^>]*>(?:(?!<\/a>).)*機材・拠点・会場(?:(?!<\/a>).)*<\/a>/s', $reqSidebarMatches[0]);
    }

    /**
     * 左サイドバーが4ワークスペース（「ホーム・司令塔」「運行・人員」「ござ市・会場」「マスター・設定」）順に並び、重複サブメニューやヘッダー移動済み項目が整理されていること
     */
    public function test_global_navigation_order_and_print_menu_removal(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        $response->assertSee('id="app-sidebar"', false);
        $response->assertSeeInOrder([
            'ホーム・司令塔',
            '運行・人員・資機材',
            'ござ市・会場',
            'マスター・設定',
        ]);

        preg_match('/<aside id="app-sidebar".*?<\/aside>/s', $response->getContent(), $sidebarMatches);
        $this->assertNotEmpty($sidebarMatches);
        $sidebarHtml = $sidebarMatches[0];

        // ござ市・会場のスリム化後4リンクと開催回次設定入口が含まれていること
        $this->assertStringContainsString(route('goza.applications.index'), $sidebarHtml);
        $this->assertStringContainsString('申込・審査', $sidebarHtml);
        $this->assertStringContainsString(route('goza.roster.index'), $sidebarHtml);
        $this->assertStringContainsString('出店・機材・料金一覧', $sidebarHtml);
        $this->assertStringContainsString(route('booth-facility-masters.index', ['festival_edition_id' => $this->timetable->festival_edition_id]), $sidebarHtml);
        $this->assertStringContainsString('ブース・設備マスター', $sidebarHtml);
        $this->assertStringNotContainsString('会場配置・消火器', $sidebarHtml);
        $this->assertStringContainsString(route('site-maps.index', ['festival_edition_id' => $this->timetable->festival_edition_id]), $sidebarHtml);
        $this->assertStringContainsString('白地図', $sidebarHtml);
        $this->assertStringContainsString(route('goza.checkin.index', ['festival_edition_id' => $this->timetable->festival_edition_id]), $sidebarHtml);
        $this->assertStringContainsString('当日受付・事案', $sidebarHtml);
        $this->assertStringContainsString(route('goza.settlement.index'), $sidebarHtml);
        $this->assertStringContainsString('事後精算・評価確定', $sidebarHtml);
        $this->assertStringContainsString(route('festival-editions.index'), $sidebarHtml);

        // タブ・コンテキストバーへ統合されたサブルートはサイドバーに重複出力されないこと
        $this->assertStringNotContainsString(route('goza.applications.import'), $sidebarHtml);
        $this->assertStringNotContainsString(route('goza.pricing.index'), $sidebarHtml);
        $this->assertStringNotContainsString(route('goza.incidents.index'), $sidebarHtml);

        // ヘッダーヘルプドロップダウンにマニュアル・プレゼン・セルフ登録フォームが集約され、ダッシュボードにセルフ登録受付バーが出ないこと
        $response->assertSee('id="header-help-menu-trigger"', false);
        $response->assertSee(route('manual.index'));
        $response->assertSee(route('presentation.index'));
        $response->assertSee(route('staff.join'));
        $response->assertDontSee('Webセルフ登録受付');

        // 旧メニュー名称は存在しないこと
        $response->assertDontSee('帳票・印刷');
        $response->assertDontSee('全体・マスター帳票');
        $response->assertDontSee('運行準備ナビ');

        // 削除された /preparation-navigator は 404 となること
        $this->get('/preparation-navigator')->assertStatus(404);
        $this->get('/preparation-navigator/run')->assertStatus(404);
    }

    /**
     * 「運行・人員」ワークスペースに担当班・タスク・人員配置・搬出入管理・総合カレンダーが含まれ、コンテキストバーで担当班編成・タスク一覧へ遷移できること
     */
    public function test_planning_menu_contains_task_plan_and_advance_assignment(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        $response->assertDontSee('運行準備ナビ');

        $response->assertSee(route('timetable.index', ['timetable_id' => $this->timetable->id]));
        $response->assertSee('当日進行表・帳票');

        $response->assertSee(route('tasks.index'));
        $response->assertSee('タスク管理');

        $response->assertSee(route('assignments.index'));
        $response->assertSee('人員配置');

        $response->assertDontSee('搬入出管理');

        $response->assertSee(route('calendar.index'));
        $response->assertSee('総合カレンダー・予定');
        preg_match('/<aside id="app-sidebar".*?<\/aside>/s', $response->getContent(), $sidebarMatches);
        $this->assertNotEmpty($sidebarMatches);
        $this->assertStringNotContainsString(route('schedules.index'), $sidebarMatches[0]);
        $this->assertStringNotContainsString('作業タスク台帳', $sidebarMatches[0]);

        $tasksRes = $this->actingAs($this->admin)->get(route('tasks.index'));
        $tasksRes->assertOk()
            ->assertSee('タスク管理');
        $this->assertFalse(Route::has('timetables.tasks.index'));
    }

    /**
     * マスター・設定メニューに統合された4つのマスター入口がサイドバー内に重複なく1回ずつ配置され、サブルートがサイドバーに重複出力されないこと
     */
    public function test_master_data_menu_does_not_contain_duplicate_sections(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        preg_match('/<aside id="app-sidebar".*?<\/aside>/s', $response->getContent(), $sidebarMatches);
        $this->assertNotEmpty($sidebarMatches);
        $sidebarHtml = $sidebarMatches[0];

        $this->assertSame(1, substr_count($sidebarHtml, route('staff.index')));
        $this->assertStringContainsString('スタッフ・組織・班', $sidebarHtml);
        $this->assertSame(1, substr_count($sidebarHtml, route('vendors.index')));
        $this->assertStringContainsString('出店者・料金設定', $sidebarHtml);
        $this->assertSame(1, substr_count($sidebarHtml, 'href="'.route('equipments.index').'"'));
        $this->assertStringContainsString('機材・拠点・会場', $sidebarHtml);
        $this->assertSame(1, substr_count($sidebarHtml, route('festival-editions.index')));
        $this->assertStringContainsString('開催回次・ユーザー権限', $sidebarHtml);
        $this->assertStringNotContainsString('開催回次・運行日程・権限', $sidebarHtml);

        // 昇格された年次業務（運行日程・資機材手配・レンタル）はサイドバー内に1回ずつ配置されること
        $this->assertSame(1, substr_count($sidebarHtml, 'href="'.route('timetables.index').'"'));
        $this->assertStringContainsString('運行日程', $sidebarHtml);
        $this->assertSame(1, substr_count($sidebarHtml, route('equipments.requirements.index')));
        $this->assertStringContainsString('資機材手配・レンタル', $sidebarHtml);

        // 水平タブバー側へ統合したサブルートはサイドバーに重複出力されないこと
        $this->assertStringNotContainsString(route('organizations.index'), $sidebarHtml);
        $this->assertStringNotContainsString(route('sections.index'), $sidebarHtml);
        $this->assertStringNotContainsString(route('goza.pricing.index'), $sidebarHtml);
        $this->assertStringNotContainsString('/equipment-patterns', $sidebarHtml);
        $this->assertStringNotContainsString(route('locations.index'), $sidebarHtml);
        $this->assertStringNotContainsString(route('areas.index'), $sidebarHtml);
        $this->assertStringNotContainsString(route('site-base-maps.index'), $sidebarHtml);
        $this->assertStringNotContainsString(route('equipments.rentals.index'), $sidebarHtml);
        $this->assertStringNotContainsString(route('users.index'), $sidebarHtml);
    }

    /**
     * グローバルメニューから帳票・印刷が削除され、運行詳細画面側の区分B専用カードおよび個別帳票ルートは維持されていること（未実装ダミーカードは除外）
     */
    public function test_reports_menu_removed_from_global_nav_while_detail_reports_remain(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        $response->assertDontSee('帳票・印刷');
        $response->assertDontSee('全体・マスター帳票 (区分A)');
        $response->assertDontSee('個別名札緊急印刷');
        $response->assertDontSee('/logistics/print');

        $timetableResponse = $this->actingAs($this->admin)->get(route('timetables.show', $this->timetable));
        $timetableResponse->assertStatus(200);
        $timetableResponse->assertSee('運行日別・現場帳票（PDF印刷）');
        $timetableResponse->assertSee(route('timetables.matrix-pdf', $this->timetable));
        $timetableResponse->assertSee(route('assignments.sections-pdf', ['festival_edition_id' => $this->timetable->festival_edition_id]));
        $timetableResponse->assertSee(route('site-maps.index', ['festival_edition_id' => $this->timetable->festival_edition_id, 'map_type' => 'logistics_route']));
        $timetableResponse->assertSee(route('assignments.assignments-pdf', ['festival_edition_id' => $this->timetable->festival_edition_id, 'date' => $this->timetable->target_date->toDateString()]));
        $timetableResponse->assertDontSee('スタッフ別タスク一覧');
    }

    /**
     * ユーザー管理が「開催・システム管理」セクションタブに配置され、非管理者による新規登録や非アクティブユーザーのアクセスが制限されること
     */
    public function test_user_management_is_in_system_menu_and_role_restricted(): void
    {
        $adminRes = $this->actingAs($this->admin)->get(route('festival-editions.index'));
        $adminRes->assertOk()
            ->assertSee(route('users.index'))
            ->assertSee('ユーザー管理');

        $adminUsersRes = $this->actingAs($this->admin)->get(route('users.index'));
        $adminUsersRes->assertOk()->assertSee('新規ユーザー登録');

        $operator = User::factory()->create(['role' => 'operator', 'is_active' => true]);
        $operatorUsersRes = $this->actingAs($operator)->get(route('users.index'));
        $operatorUsersRes->assertOk()->assertDontSee('新規ユーザー登録');

        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $this->actingAs($viewer)->get(route('users.index'))->assertStatus(403);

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

        $edition = FestivalEdition::factory()->create(['year' => now()->year]);
        $this->timetable->update(['festival_edition_id' => $edition->id]);

        Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'name' => '前夜祭2026',
            'target_date' => now()->addDay()->toDateString(),
            'start_time' => '17:00:00',
            'end_time' => '21:00:00',
        ]);

        $routesToTest = [
            route('dashboard'),
            route('timetable.index', ['timetable_id' => $this->timetable->id]),
            route('tasks.index'),
            route('equipments.rentals.index'),
            route('timetables.index'),
            route('sections.index'),
            route('assignments.index', ['festival_edition_id' => $this->timetable->festival_edition_id]),
            route('calendar.index'),
            route('schedules.index'),
            route('staff.index'),
            route('equipments.index'),
            route('locations.index'),
            route('site-base-maps.index'),
            route('areas.index'),
            route('assignments.assignments-pdf', ['festival_edition_id' => $this->timetable->festival_edition_id]),
            route('site-maps.index'),
            route('goza.roster.index'),
            route('goza.checkin.index', ['festival_edition_id' => $this->timetable->festival_edition_id]),
            route('goza.incidents.index', ['festival_edition_id' => $this->timetable->festival_edition_id]),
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
     * 運行日程が0件の場合、担当班編成・タスク計画・人員事前配置のリンクが無効化されグレーアウトされること（搬入出管理は開催回次単位で常時アクセス可能）
     */
    public function test_navigation_links_disabled_and_grayed_out_when_no_timetables_exist(): void
    {
        Timetable::query()->delete();

        $response = $this->actingAs($this->admin)->get(route('dashboard'));
        $response->assertStatus(200);

        $response->assertSee(route('staff.index'));
        $response->assertSee(route('tasks.index'));
        $response->assertSee(route('assignments.index'));

        $response->assertSee('当日進行表・帳票');
        $response->assertSee('タスク管理');
        $response->assertSee('人員配置');
        $response->assertDontSee('搬入出管理');

        preg_match('/<aside id="app-sidebar".*?<\/aside>/s', $response->getContent(), $sidebarMatches);
        $this->assertNotEmpty($sidebarMatches);
        $sidebarHtml = $sidebarMatches[0];
        $this->assertStringContainsString('ブース・設備マスター', $sidebarHtml);
        $this->assertStringContainsString(route('booth-facility-masters.index', ['festival_edition_id' => $this->timetable->festival_edition_id]), $sidebarHtml);
        $this->assertStringContainsString(route('site-maps.index'), $sidebarHtml);
        $this->assertStringContainsString('当日受付・事案', $sidebarHtml);
        $this->assertStringContainsString(route('goza.checkin.index'), $sidebarHtml);
        $this->assertStringNotContainsString('当日受付・巡回・事案', $sidebarHtml);

        $response->assertSee('cursor-not-allowed');
        $response->assertSee('運行日程の登録が必要です');

        $this->get(route('sections.index'))->assertStatus(200);
        $this->get(route('tasks.index'))->assertStatus(200);
        $this->get(route('assignments.index'))->assertStatus(200);
        $this->get(route('equipments.rentals.index'))->assertStatus(200);
        $this->get(route('site-maps.index'))->assertStatus(200);
    }

    /**
     * 別回次に運行日が存在していても、選択中の開催回次に運行日が0件なら別回次へフォールバックせずサイドバーが無効化されること
     */
    public function test_sidebar_disables_timetable_links_when_selected_edition_has_no_timetables_even_if_another_edition_has_one(): void
    {
        $editionWithDays = FestivalEdition::factory()->create(['year' => 2026, 'name' => '第34回 2026']);
        $emptyEdition = FestivalEdition::factory()->create(['year' => 2027, 'name' => '第35回 2027']);

        $this->timetable->update(['festival_edition_id' => $editionWithDays->id]);

        $res = $this->actingAs($this->admin)
            ->withSession(['workspace.festival_edition_id' => $emptyEdition->id])
            ->get(route('dashboard'));

        $res->assertOk();
        preg_match('/<aside id="app-sidebar".*?<\/aside>/s', $res->getContent(), $sidebarMatches);
        $this->assertNotEmpty($sidebarMatches);
        $sidebarHtml = $sidebarMatches[0];

        $this->assertStringNotContainsString(route('timetable.index', ['timetable_id' => $this->timetable->id]), $sidebarHtml);
        $this->assertStringContainsString(route('assignments.index'), $sidebarHtml);
        $this->assertStringContainsString(route('tasks.index'), $sidebarHtml);
        $this->assertStringContainsString('選択中の開催回次に運行日程の登録が必要です', $sidebarHtml);
    }
}
