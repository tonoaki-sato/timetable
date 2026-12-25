<?php

namespace Tests\Feature;

use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Models\Schedule;
use App\Models\Section;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\Timetable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        $this->viewer = User::factory()->create([
            'role' => 'viewer',
            'is_active' => true,
        ]);
    }

    /**
     * 未認証ユーザーはログイン画面へリダイレクトされること
     */
    public function test_unauthenticated_users_are_redirected_to_login(): void
    {
        $this->get(route('timetables.index'))->assertRedirect(route('login'));
    }

    /**
     * 停止中ユーザーはアクセス拒否（403）されること
     */
    public function test_inactive_users_are_forbidden(): void
    {
        $inactive = User::factory()->create(['is_active' => false]);
        $this->actingAs($inactive)->get(route('timetables.index'))->assertStatus(403);
    }

    /**
     * 一覧画面が表示され、ステータス絞り込みができること
     */
    public function test_index_displays_timetables_and_filters(): void
    {
        $this->actingAs($this->operator);

        $now = Carbon::create(2026, 10, 17, 10, 0, 0, 'Asia/Tokyo');
        Carbon::setTestNow($now);

        try {
            $timetableA = Timetable::factory()->create([
                'name' => '1日目 本祭運行',
                'target_date' => '2026-10-17',
            ]);
            $timetableB = Timetable::factory()->create([
                'name' => '明日 撤収運行',
                'target_date' => '2026-10-18',
            ]);

            $response = $this->get(route('timetables.index'));
            $response->assertStatus(200);
            $response->assertSee('運行情報一覧');
            $response->assertSee('新規運行情報登録');
            $response->assertSee('1日目 本祭運行');
            $response->assertSee('明日 撤収運行');
            $response->assertSee(route('timetables.show', $timetableA));
            $response->assertSee(route('timetables.update', $timetableA));
            $response->assertSee(route('timetable.index', ['timetable_id' => $timetableA->id]));
            $response->assertSee(route('assignments.index', ['festival_edition_id' => $timetableA->festival_edition_id, 'tab' => 'planning']));
            $response->assertSee(route('tasks.index', ['date' => $timetableA->target_date->toDateString()]));
            $response->assertSee(route('assignments.index', ['festival_edition_id' => $timetableA->festival_edition_id, 'date' => $timetableA->target_date->toDateString()]));
            $response->assertSee(route('booth-facility-masters.index', ['festival_edition_id' => $timetableA->festival_edition_id]));
            $response->assertSee(route('site-maps.index'));
            $response->assertSee(route('goza.checkin.index', ['festival_edition_id' => $timetableA->festival_edition_id]));
            $response->assertSee(route('goza.incidents.index', ['festival_edition_id' => $timetableA->festival_edition_id]));
            $response->assertDontSee('設営確認巡回');
            $response->assertSee('編集');
            $response->assertSee('担当班');
            $response->assertSee('タスク管理');
            $response->assertSee('班別配置・応援');
            $response->assertSee('進行表');
            $response->assertSee('削除');
            $response->assertDontSee('班一覧');
            $response->assertDontSee('タスク一覧');
            $response->assertDontSee('タスク台帳');
            $response->assertDontSee('人員一覧');
            $response->assertDontSee('タスク・人員台帳');
            $response->assertSee('運行時間枠');
            $response->assertDontSee('登録タスク');

            // 状態列削除＋タイムテーブル名先頭アイコン表示＋1行レイアウト検証
            $response->assertDontSee('<th class="px-3.5 py-2 whitespace-nowrap text-center">状態</th>', false);
            $response->assertDontSee('id="modal_status"', false);
            $response->assertDontSee('line-clamp-1', false);
            $response->assertSee('flex-nowrap', false);
            $response->assertSee('🟢', false);
            $response->assertSee('🔵', false);

            // 管理メニュー整理検証（開催回次単位の搬入出2項目および重複進行表を除外）
            $html = (string) $response->getContent();
            $tbodyStart = strpos($html, 'id="timetables-table-body"');
            $tbodyEnd = strpos($html, '</tbody>', (int) $tbodyStart);
            $this->assertNotFalse($tbodyStart);
            $this->assertNotFalse($tbodyEnd);
            $tableBodyHtml = substr($html, $tbodyStart, $tbodyEnd - $tbodyStart);
            $this->assertStringNotContainsString('搬入出タイムライン', $tableBodyHtml);
            $this->assertStringNotContainsString('搬入出計画', $tableBodyHtml);
            $this->assertStringNotContainsString('当日進行表・帳票', $tableBodyHtml);

            // ステータス絞り込みトグルボタン群の描画検証
            $response->assertSee('絞り込み:');
            $response->assertSee('すべての運行日');
            $response->assertSee('準備中');
            $response->assertSee('運行中');
            $response->assertSee('運行完了');
            $response->assertSee('id="chip-status-all"', false);
            $response->assertSee('id="chip-status-draft"', false);
            $response->assertSee('id="chip-status-active"', false);
            $response->assertSee('id="chip-status-completed"', false);
            $response->assertSee('id="visible-timetable-count"', false);

            // 管理メニューのプルダウンDOM構造検証（detailsではなくオーバーレイドロップダウン）
            $response->assertDontSee('<details', false);
            $response->assertSee('timetable-menu-container', false);
            $response->assertSee('timetable-menu-trigger', false);
            $response->assertSee('timetable-menu-dropdown', false);

            // 専用 JavaScript アセットの読み込み検証
            $content = $response->getContent();
            $this->assertTrue(
                str_contains($content, 'timetables.js') || str_contains($content, 'timetables-'),
                'timetables.js script asset should be rendered on the page.'
            );

            $response->assertSeeInOrder([
                'タイムテーブル名 / 概要',
                '運行日',
                '運行時間枠',
                '操作',
            ]);

            // active のみ絞り込み
            $filterResponse = $this->get(route('timetables.index', ['status' => 'active']));
            $filterResponse->assertStatus(200);
            $filterResponse->assertSee('1日目 本祭運行');
            $filterResponse->assertDontSee(route('timetables.show', $timetableB));
            $filterResponse->assertViewHas('timetables', function ($timetables) use ($timetableA, $timetableB) {
                return $timetables->contains($timetableA) && ! $timetables->contains($timetableB);
            });
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 新規タイムテーブルを登録できること
     */
    public function test_can_create_timetable(): void
    {
        $this->actingAs($this->operator);

        $now = Carbon::create(2026, 10, 17, 9, 0, 0, 'Asia/Tokyo');
        Carbon::setTestNow($now);

        try {
            $edition = FestivalEdition::factory()->create(['year' => 2026]);
            $response = $this->post(route('timetables.store'), [
                'festival_edition_id' => $edition->id,
                'target_date' => '2026-10-17',
                'name' => '1日目 (Day 1) 本祭運行',
                'description' => 'パレード及びメインステージ周辺の交通規制含む',
                'start_time' => '08:00',
                'end_time' => '18:00',
            ]);

            $timetable = Timetable::where('name', '1日目 (Day 1) 本祭運行')->firstOrFail();
            $response->assertRedirect(route('timetables.index'));

            $this->assertDatabaseHas('timetables', [
                'id' => $timetable->id,
                'name' => '1日目 (Day 1) 本祭運行',
                'created_by' => $this->operator->id,
            ]);
            $this->assertSame('active', $timetable->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 一覧画面のモーダルフォーム内に共通要素が存在し、初期班自動生成の項目が存在しないこと
     */
    public function test_index_view_displays_form_modal_and_hidden_input(): void
    {
        $this->actingAs($this->operator);

        $response = $this->get(route('timetables.index'));
        $response->assertStatus(200);
        $response->assertSee('modal-timetable-form');
        $response->assertSee('id="modal_festival_edition_id"', false);
        $response->assertSee('btn-open-create-timetable');
        $response->assertDontSee('create_default_sections');
        $response->assertDontSee('まつり標準10班');
        $this->assertTrue(
            str_contains($response->getContent(), 'timetables.js') || str_contains($response->getContent(), 'timetables-'),
            'timetables script asset is loaded'
        );
    }

    /**
     * 一覧画面の開催日初期値フィールドが存在すること
     */
    public function test_modal_form_has_target_date_input(): void
    {
        $this->actingAs($this->operator);

        $response = $this->get(route('timetables.index'));
        $response->assertStatus(200);
        $today = now()->toDateString();
        $response->assertSee('value="'.$today.'"', false);
    }

    /**
     * 閲覧者ロール（viewer）は登録・編集・削除が禁止されること
     */
    public function test_viewer_cannot_create_or_edit_or_delete_timetable(): void
    {
        $this->actingAs($this->viewer);

        $timetable = Timetable::factory()->create();

        // 一覧画面に新規登録ボタンや編集ボタンが表示されないこと
        $indexResponse = $this->get(route('timetables.index'));
        $indexResponse->assertDontSee('btn-open-create-timetable');
        $indexResponse->assertDontSee('btn-edit-timetable');

        $this->post(route('timetables.store'), [
            'target_date' => '2026-10-25',
            'name' => 'テスト運行',
            'start_time' => '09:00',
            'end_time' => '17:00',
        ])->assertStatus(403);

        $this->put(route('timetables.update', $timetable), [
            'target_date' => $timetable->target_date->format('Y-m-d'),
            'name' => '改変運行',
            'start_time' => '09:00',
            'end_time' => '17:00',
        ])->assertStatus(403);

        $this->delete(route('timetables.destroy', $timetable))->assertStatus(403);

        // 詳細閲覧は許可されること
        $this->get(route('timetables.show', $timetable))->assertStatus(200);
    }

    /**
     * 詳細画面に編集モーダル起動ボタンおよびモーダルDOMが存在すること
     */
    public function test_show_view_renders_edit_modal(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create([
            'name' => '1日目 本祭運行',
        ]);

        $response = $this->get(route('timetables.show', $timetable));
        $response->assertStatus(200);
        $response->assertSee('btn-open-edit-timetable');
        $response->assertSee('modal-timetable-form');
        $response->assertSee('1日目 本祭運行');
    }

    /**
     * タイムテーブル情報を更新できること
     */
    public function test_can_update_timetable(): void
    {
        $this->actingAs($this->operator);

        $now = Carbon::create(2026, 10, 17, 9, 0, 0, 'Asia/Tokyo');
        Carbon::setTestNow($now);

        try {
            $timetable = Timetable::factory()->create([
                'name' => '更新前運行',
                'target_date' => '2026-10-18',
            ]);
            $this->assertSame('draft', $timetable->status);

            $response = $this->put(route('timetables.update', $timetable), [
                'festival_edition_id' => $timetable->festival_edition_id,
                'target_date' => '2026-10-17',
                'name' => '更新後運行名称',
                'description' => '更新された説明文',
                'start_time' => '07:30',
                'end_time' => '19:00',
            ]);

            $response->assertRedirect(route('timetables.show', $timetable));
            $this->assertDatabaseHas('timetables', [
                'id' => $timetable->id,
                'name' => '更新後運行名称',
            ]);
            $this->assertSame('active', $timetable->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * タイムテーブルを削除できること
     */
    public function test_can_delete_timetable(): void
    {
        $this->actingAs($this->operator);

        $timetable = Timetable::factory()->create(['name' => '削除対象運行']);

        $response = $this->delete(route('timetables.destroy', $timetable));
        $response->assertRedirect(route('timetables.index'));

        $this->assertDatabaseMissing('timetables', ['id' => $timetable->id]);
    }

    /**
     * レーンやタスクが紐付いたタイムテーブルでも外部キー制約エラーを起こさず安全に削除できること
     */
    public function test_can_delete_timetable_with_associated_tasks_and_sections(): void
    {
        $this->actingAs($this->operator);

        $edition = FestivalEdition::factory()->create();
        $timetable = Timetable::factory()->create([
            'festival_edition_id' => $edition->id,
            'name' => 'タスク付き運行',
        ]);
        $masterSection = Section::factory()->create();
        $editionSection = EditionSection::factory()->create([
            'festival_edition_id' => $edition->id,
            'section_id' => $masterSection->id,
        ]);
        $group = TaskGroup::factory()->create(['section_id' => $masterSection->id]);
        $dateStr = $timetable->target_date->format('Y-m-d');
        $task = Task::factory()->create([
            'task_group_id' => $group->id,
            'title' => '削除テスト用タスク',
            'start_at' => "{$dateStr} 09:00:00",
            'end_at' => "{$dateStr} 10:00:00",
        ]);

        $response = $this->delete(route('timetables.destroy', $timetable));
        $response->assertRedirect(route('timetables.index'));

        $this->assertDatabaseMissing('timetables', ['id' => $timetable->id]);
        // タスク・タスクグループ・担当班体制・マスターは運行日に依存しないため維持されること
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
        $this->assertDatabaseHas('task_groups', ['id' => $group->id]);
        $this->assertDatabaseHas('edition_sections', ['id' => $editionSection->id]);
        $this->assertDatabaseHas('sections', ['id' => $masterSection->id]);
    }

    /**
     * 道路状況・まつり状況の終了時刻が開始時刻より前の場合にバリデーションエラーとなること
     */
    public function test_validation_rejects_inverted_period_times(): void
    {
        $this->actingAs($this->operator);

        $response = $this->post(route('timetables.store'), [
            'target_date' => '2026-10-28',
            'name' => '不正時間運行',
            'start_time' => '08:00',
            'end_time' => '18:00',
            'road_periods' => [
                [
                    'start_time' => '15:00',
                    'end_time' => '10:00',
                    'label' => '逆転時間',
                ],
            ],
        ]);

        $response->assertSessionHasErrors(['road_periods.0.end_time']);
    }

    /**
     * 運行スケジュール（タイムテーブル）新規作成時にスケジュール管理へ自動同期されること
     */
    public function test_creating_timetable_automatically_syncs_to_schedules(): void
    {
        $this->actingAs($this->operator);

        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $response = $this->post(route('timetables.store'), [
            'festival_edition_id' => $edition->id,
            'target_date' => '2026-10-20',
            'name' => 'Day 1 本番運行スケジュール',
            'description' => '宿場まつり本番運行の全体タイムライン',
            'start_time' => '07:30',
            'end_time' => '20:30',
        ]);

        $timetable = Timetable::where('name', 'Day 1 本番運行スケジュール')->firstOrFail();
        $response->assertRedirect(route('timetables.index'));

        // カレンダー・スケジュールとは結合されていないため、タイムテーブル作成時に自動登録されないこと
        $this->assertDatabaseMissing('schedules', [
            'title' => 'Day 1 本番運行スケジュール',
        ]);
    }

    /**
     * タイムテーブル更新・削除が独立したスケジュールに影響しないこと
     */
    public function test_updating_and_deleting_timetable_does_not_mutate_schedules(): void
    {
        $this->actingAs($this->operator);

        $manualSchedule = Schedule::factory()->create([
            'title' => '手動登録の運行日予定',
            'category' => 'operation',
            'start_date' => '2026-10-21',
        ]);

        $edition = FestivalEdition::factory()->create(['year' => 2026]);
        $this->post(route('timetables.store'), [
            'festival_edition_id' => $edition->id,
            'target_date' => '2026-10-21',
            'name' => '独立運行計画',
            'start_time' => '08:00',
            'end_time' => '17:00',
        ]);

        $timetable = Timetable::where('name', '独立運行計画')->firstOrFail();

        $this->put(route('timetables.update', $timetable), [
            'festival_edition_id' => $edition->id,
            'target_date' => '2026-10-22',
            'name' => '独立運行計画_更新後',
            'description' => '更新後の説明',
            'start_time' => '09:00',
            'end_time' => '18:00',
        ]);

        $this->assertDatabaseMissing('schedules', ['title' => '独立運行計画']);
        $this->assertDatabaseMissing('schedules', ['title' => '独立運行計画_更新後']);

        $this->delete(route('timetables.destroy', $timetable));

        $this->assertDatabaseMissing('timetables', ['id' => $timetable->id]);
        $this->assertDatabaseHas('schedules', ['id' => $manualSchedule->id]);
    }

    /**
     * 運行情報の新規登録・編集時に所属開催回次（festival_edition_id）を保存できること
     */
    public function test_can_create_and_update_timetable_with_festival_edition(): void
    {
        $this->actingAs($this->operator);

        $editionA = FestivalEdition::factory()->create(['year' => 2026, 'edition_number' => 34, 'name' => '第34回 2026']);
        $editionB = FestivalEdition::factory()->create(['year' => 2027, 'edition_number' => 35, 'name' => '第35回 2027']);

        $this->post(route('timetables.store'), [
            'festival_edition_id' => $editionA->id,
            'target_date' => '2026-10-10',
            'name' => '第34回 1日目',
            'start_time' => '08:00',
            'end_time' => '18:00',
        ])->assertRedirect(route('timetables.index'));

        $timetable = Timetable::where('name', '第34回 1日目')->firstOrFail();
        $this->assertSame($editionA->id, $timetable->festival_edition_id);

        $this->put(route('timetables.update', $timetable), [
            'festival_edition_id' => $editionB->id,
            'target_date' => '2027-10-10',
            'name' => '第35回 1日目',
            'start_time' => '08:00',
            'end_time' => '18:00',
            'redirect_to' => 'index',
        ])->assertRedirect(route('timetables.index'));

        $this->assertSame($editionB->id, $timetable->fresh()->festival_edition_id);
    }
}
