<?php

namespace Tests\Feature;

use App\Enums\FestivalEditionStatus;
use App\Models\FestivalEdition;
use App\Models\SiteBaseMap;
use App\Models\SiteMap;
use App\Models\Timetable;
use App\Models\User;
use App\Models\VisitorMap;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceContextTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_context_switch_persists_in_session_and_redirects_to_same_feature_page(): void
    {
        Carbon::setTestNow('2026-10-10 10:00:00');
        try {
            $edition2026 = FestivalEdition::factory()->create([
                'year' => 2026,
                'edition_number' => 34,
                'name' => '第34回 2026',
                'status' => FestivalEditionStatus::Active->value,
            ]);
            $day1 = Timetable::factory()->create([
                'festival_edition_id' => $edition2026->id,
                'name' => '1日目 本祭',
                'target_date' => '2026-10-10',
            ]);
            $day2 = Timetable::factory()->create([
                'festival_edition_id' => $edition2026->id,
                'name' => '2日目 本祭',
                'target_date' => '2026-10-11',
            ]);

            // 1日目本陣受付画面を開いた状態から2日目へコンテキスト切替すると2日目の本陣受付へ遷移すること
            $response = $this->actingAs($this->admin)->post(route('workspace-context.update'), [
                'timetable_id' => $day2->id,
                'changed_field' => 'timetable',
                'current_url' => "/timetables/{$day1->id}/goza/checkin",
            ]);

            $response->assertRedirect("/timetables/{$day2->id}/goza/checkin");
            $this->assertSame($day2->id, session('workspace.timetable_id'));
            $this->assertSame($edition2026->id, session('workspace.festival_edition_id'));

            // /assignments は回次単位の直接画面（リダイレクトしない）
            $this->actingAs($this->admin)
                ->get(route('assignments.index'))
                ->assertOk();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_direct_visit_to_day2_syncs_workspace_context_and_mode_switch_persists(): void
    {
        Carbon::setTestNow('2026-10-10 10:00:00');
        try {
            $edition = FestivalEdition::factory()->create([
                'year' => 2026,
                'status' => FestivalEditionStatus::Active->value,
            ]);
            Timetable::factory()->create([
                'festival_edition_id' => $edition->id,
                'name' => '1日目',
                'target_date' => '2026-10-10',
            ]);
            $day2 = Timetable::factory()->create([
                'festival_edition_id' => $edition->id,
                'name' => '2日目',
                'target_date' => '2026-10-11',
            ]);

            // 2日目詳細へ直接アクセスするとセッションコンテキストが同期される
            $this->actingAs($this->admin)->get(route('timetables.show', $day2))->assertOk();
            $this->assertSame($day2->id, session('workspace.timetable_id'));

            // 進行表 (?timetable_id=) で運行日を切り替えた場合も ?timetable_id が差し替わること
            $matrixSwitch = $this->actingAs($this->admin)->post(route('workspace-context.update'), [
                'timetable_id' => $day2->id,
                'changed_field' => 'timetable',
                'current_url' => '/timetable?timetable_id=999',
            ]);
            $matrixSwitch->assertRedirect("/timetable?timetable_id={$day2->id}");

            // モード切替（当日モード）がセッションへ保存されること
            $modeSwitch = $this->actingAs($this->admin)->post(route('workspace-context.update'), [
                'mode' => 'operations',
                'changed_field' => 'mode',
                'current_url' => '/dashboard',
            ]);
            $modeSwitch->assertRedirect('/dashboard');
            $this->assertSame('operations', session('workspace.mode'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_edition_switch_updates_edition_scoped_goza_url_and_prevents_open_redirect(): void
    {
        $edition2025 = FestivalEdition::factory()->create([
            'year' => 2025,
            'status' => FestivalEditionStatus::Completed->value,
        ]);
        $edition2026 = FestivalEdition::factory()->create([
            'year' => 2026,
            'status' => FestivalEditionStatus::Recruiting->value,
        ]);

        // 回次切替時に申込一覧URLの festival_edition_id が追従すること
        $res = $this->actingAs($this->admin)->post(route('workspace-context.update'), [
            'festival_edition_id' => $edition2025->id,
            'changed_field' => 'edition',
            'current_url' => "/goza/applications?festival_edition_id={$edition2026->id}",
        ]);
        $res->assertRedirect("/goza/applications?festival_edition_id={$edition2025->id}");

        // 外部ホスト指定（オープンリダイレクト試行）はダッシュボードへフォールバック
        $evil = $this->actingAs($this->admin)->post(route('workspace-context.update'), [
            'mode' => 'planning',
            'changed_field' => 'mode',
            'current_url' => 'https://evil.example.com/phishing',
        ]);
        $evil->assertRedirect(route('dashboard'));
    }

    public function test_edition_timetable_parent_child_consistency_and_empty_edition_handling(): void
    {
        Carbon::setTestNow('2026-10-10 10:00:00');
        try {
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
            $editionEmpty = FestivalEdition::factory()->create([
                'year' => 2028,
                'edition_number' => 36,
                'name' => '第36回 2028（準備前）',
                'status' => FestivalEditionStatus::Planning->value,
            ]);

            $day2026 = Timetable::factory()->create([
                'festival_edition_id' => $edition2026->id,
                'name' => '2026 1日目',
                'target_date' => '2026-10-10',
            ]);
            $day2027 = Timetable::factory()->create([
                'festival_edition_id' => $edition2027->id,
                'name' => '2027 1日目',
                'target_date' => '2027-10-10',
            ]);

            // 1. 2026年の運行日をセッション保持した状態で ?festival_edition_id=2027 へ遷移すると、運行日も2027年へ追従する
            $this->actingAs($this->admin)
                ->withSession([
                    'workspace.festival_edition_id' => $edition2026->id,
                    'workspace.timetable_id' => $day2026->id,
                ])
                ->get(route('goza.applications.index', ['festival_edition_id' => $edition2027->id]))
                ->assertOk();

            $this->assertSame($edition2027->id, session('workspace.festival_edition_id'));
            $this->assertSame($day2027->id, session('workspace.timetable_id'));

            // 2. 運行日0件の回次へ切り替えた場合、SESSION_TIMETABLE_ID はクリアされ別回次へフォールバックしない
            //    回次スコープ画面（/assignments）へ切り替えた場合は新回次のパラメータへ追従する
            $emptyRes = $this->actingAs($this->admin)->post(route('workspace-context.update'), [
                'festival_edition_id' => $editionEmpty->id,
                'changed_field' => 'edition',
                'current_url' => route('assignments.index', ['festival_edition_id' => $edition2027->id], false),
            ]);
            $emptyRes->assertRedirect(route('assignments.index', ['festival_edition_id' => $editionEmpty->id]));
            $this->assertSame($editionEmpty->id, session('workspace.festival_edition_id'));
            $this->assertNull(session('workspace.timetable_id'));

            // 3. /equipments/rentals・/equipments/requirements も回次切替で ?festival_edition_id= が追従する
            $rentalsRes = $this->actingAs($this->admin)->post(route('workspace-context.update'), [
                'festival_edition_id' => $edition2026->id,
                'changed_field' => 'edition',
                'current_url' => '/equipments/rentals?festival_edition_id='.$edition2027->id,
            ]);
            $rentalsRes->assertRedirect('/equipments/rentals?festival_edition_id='.$edition2026->id);

            $reqRes = $this->actingAs($this->admin)->post(route('workspace-context.update'), [
                'festival_edition_id' => $edition2027->id,
                'changed_field' => 'edition',
                'current_url' => '/equipments/requirements?festival_edition_id='.$edition2026->id.'&only_needed=1',
            ]);
            $reqRes->assertRedirect('/equipments/requirements?festival_edition_id='.$edition2027->id.'&only_needed=1');

            // 4. 白地図エディタ・来場者マップエディタ直接アクセスで回次同期され、別回次切替時は新回次の一覧へ遷移する
            $baseMap = SiteBaseMap::factory()->asDefault()->create(['is_active' => true]);
            $siteMap2026 = SiteMap::factory()->boothFacility()->create([
                'festival_edition_id' => $edition2026->id,
                'site_base_map_id' => $baseMap->id,
            ]);
            $visitorMap2026 = VisitorMap::factory()->create([
                'festival_edition_id' => $edition2026->id,
            ]);

            $this->actingAs($this->admin)->get(route('site-maps.editor', $siteMap2026))->assertOk();
            $this->assertSame($edition2026->id, session('workspace.festival_edition_id'));
            $this->assertSame($day2026->id, session('workspace.timetable_id'));

            $siteMapSwitch = $this->actingAs($this->admin)->post(route('workspace-context.update'), [
                'festival_edition_id' => $edition2027->id,
                'changed_field' => 'edition',
                'current_url' => route('site-maps.editor', $siteMap2026, false),
            ]);
            $siteMapSwitch->assertRedirect(route('site-maps.index', ['festival_edition_id' => $edition2027->id]));

            $this->actingAs($this->admin)->get(route('visitor-maps.editor', $visitorMap2026))->assertOk();
            $this->assertSame($edition2026->id, session('workspace.festival_edition_id'));

            $visitorMapSwitch = $this->actingAs($this->admin)->post(route('workspace-context.update'), [
                'festival_edition_id' => $edition2027->id,
                'changed_field' => 'edition',
                'current_url' => route('visitor-maps.editor', $visitorMap2026, false),
            ]);
            $visitorMapSwitch->assertRedirect(route('visitor-maps.index', ['festival_edition_id' => $edition2027->id]));

            // 5. 4対象画面（/pdf-reports, /site-maps, /visitor-maps, /equipments/requirements）で回次切替が追従すること
            foreach (['/pdf-reports', '/site-maps', '/visitor-maps', '/equipments/requirements', '/equipments/rentals'] as $scopedPath) {
                $switchRes = $this->actingAs($this->admin)->post(route('workspace-context.update'), [
                    'festival_edition_id' => $edition2027->id,
                    'changed_field' => 'edition',
                    'current_url' => $scopedPath.'?festival_edition_id='.$edition2026->id,
                ]);
                $switchRes->assertRedirect($scopedPath.'?festival_edition_id='.$edition2027->id);
            }
        } finally {
            Carbon::setTestNow();
        }
    }
}
