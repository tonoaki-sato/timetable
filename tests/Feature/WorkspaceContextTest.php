<?php

namespace Tests\Feature;

use App\Enums\Goza\FestivalEditionStatus;
use App\Models\FestivalEdition;
use App\Models\Timetable;
use App\Models\User;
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

            // ショートカットルート (/assignments) がセッションで選択中の2日目へリダイレクトすること
            $this->actingAs($this->admin)
                ->get(route('assignments.index'))
                ->assertRedirect(route('timetables.assignments', $day2));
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
}
