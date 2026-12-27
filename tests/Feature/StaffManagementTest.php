<?php

namespace Tests\Feature;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StaffManagementTest extends TestCase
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
        $staff = Staff::factory()->create();

        $this->get(route('staff.index'))->assertRedirect(route('login'));
        $this->get(route('staff.qr', $staff))->assertRedirect(route('login'));
    }

    /**
     * 廃止されたページ遷移ルート（create/edit/show）が存在しないこと
     */
    public function test_obsolete_create_edit_show_pages_are_removed(): void
    {
        $staff = Staff::factory()->create();

        $this->assertFalse(Route::has('staff.create'));
        $this->assertFalse(Route::has('staff.show'));
        $this->assertFalse(Route::has('staff.edit'));

        $this->actingAs($this->operator);
        $this->get('/staff/create')->assertStatus(405);
        $this->get("/staff/{$staff->id}")->assertStatus(405);
        $this->get("/staff/{$staff->id}/edit")->assertStatus(404);
    }

    /**
     * 停止中ユーザーは403 Forbiddenとなること
     */
    public function test_inactive_users_are_forbidden(): void
    {
        $inactive = User::factory()->create(['is_active' => false]);
        $this->actingAs($inactive)->get(route('staff.index'))->assertStatus(403);
    }

    /**
     * スタッフ一覧のUI構造（Viteスクリプト・4種のモーダル・氏名先頭ステータスアイコン・QRボタン・不要列/UIの削除）が仕様通りレンダリングされること
     */
    public function test_index_renders_modernized_table_modals_and_toggle_filters(): void
    {
        $this->actingAs($this->operator);

        $activeStaff = Staff::factory()->executive()->create([
            'name' => '佐々木 直人',
            'kana' => 'ササキ ナオト',
            'affiliation' => '中央商店街',
            'is_active' => true,
        ]);
        $inactiveStaff = Staff::factory()->inactive()->external()->create([
            'name' => '高橋 美咲',
            'kana' => 'タカハシ ミサキ',
            'affiliation' => '青葉大学',
        ]);

        $response = $this->get(route('staff.index'));
        $response->assertStatus(200);

        // スタッフ氏名・属性・Viteスクリプト・4つのモーダルDOM・操作ボタンが出力されていること
        $response->assertSee('佐々木 直人');
        $response->assertSee('高橋 美咲');
        $response->assertSee('staff-', false);
        $response->assertSee('id="btn-open-create-staff"', false);
        $response->assertSee('id="modal-staff-form"', false);
        $response->assertSee('id="modal-staff-detail"', false);
        $response->assertSee('id="modal-staff-qr"', false);
        $response->assertSee('id="modal-staff-delete"', false);
        $response->assertSee('data-filter-attribute="executive_group"', false);
        $response->assertSee('data-filter-status="1"', false);
        $response->assertSee('data-filter-status="0"', false);
        $response->assertSee(route('staff.qr', $activeStaff), false);
        $response->assertSee(route('staff.qr', $inactiveStaff), false);
        $response->assertSee('QRコード');
        $response->assertSee('title="稼働可能"', false);
        $response->assertSee('title="停止中"', false);
        $response->assertSee(route('staff.print-cards'), false);
        $response->assertSee(route('staff.export-csv'), false);

        // 削除対象要素（ID列・稼働状態列・表示件数プルダウン・絞り込み/リセットボタン・旧JS・旧フォーム画面）が出力されないこと
        $response->assertDontSee('>#'.$activeStaff->id.'<', false);
        $response->assertDontSee('name="per_page"', false);
        $response->assertDontSee('🔍 絞り込み');
        $response->assertDontSee('リセット');
        $response->assertDontSee('staff-management.js', false);
        $response->assertDontSee('CSV取込');
        $response->assertDontSee('スタッフ区分');

        // 一覧テーブルヘッダーに「ID」「稼働状態」列が存在しないこと
        $html = (string) $response->getContent();
        preg_match('/<thead\b.*?<\/thead>/s', $html, $theadMatches);
        $this->assertNotEmpty($theadMatches);
        $theadHtml = $theadMatches[0];
        $this->assertStringNotContainsString('>ID<', $theadHtml);
        $this->assertStringNotContainsString('>稼働状態<', $theadHtml);
        $this->assertStringContainsString('氏名', $theadHtml);
        $this->assertStringContainsString('フリガナ', $theadHtml);
        $this->assertStringContainsString('所属団体・地域会等', $theadHtml);
        $this->assertStringContainsString('属性', $theadHtml);
        $this->assertStringContainsString('操作', $theadHtml);

        // 閲覧専用詳細モーダル内に編集・削除リンクが含まれないこと
        preg_match('/<div id="modal-staff-detail".*?<!-- スタッフ新規登録/s', $html, $detailMatches);
        $this->assertNotEmpty($detailMatches);
        $this->assertStringNotContainsString('編集', $detailMatches[0]);
        $this->assertStringNotContainsString('削除', $detailMatches[0]);
    }

    /**
     * 15名を超えるスタッフ登録時でもページネーションされず常に全件が表示されること
     */
    public function test_index_displays_all_staff_without_pagination(): void
    {
        $this->actingAs($this->operator);

        for ($i = 1; $i <= 20; $i++) {
            Staff::factory()->create([
                'name' => sprintf('全件スタッフ %02d', $i),
                'kana' => sprintf('ゼンケンスタッフ %02d', $i),
            ]);
        }

        $response = $this->get(route('staff.index'));
        $response->assertStatus(200);

        for ($i = 1; $i <= 20; $i++) {
            $response->assertSee(sprintf('全件スタッフ %02d', $i));
        }
        $response->assertDontSee('aria-label="Pagination Navigation"', false);
    }

    /**
     * 非同期JSONリクエストで検索・属性（幹事・幹事会グループ含む）・稼働状態・ソートが動作すること
     */
    public function test_json_index_supports_filtering_and_sorting(): void
    {
        $this->actingAs($this->operator);

        Staff::factory()->executive()->create(['name' => '幹事 一郎', 'kana' => 'カンジ イチロウ', 'is_active' => true]);
        Staff::factory()->executiveBoard()->create(['name' => '幹事会 次郎', 'kana' => 'カンジカイ ジロウ', 'is_active' => true]);
        Staff::factory()->create(['name' => '一般 三郎', 'kana' => 'イッパン サブロウ', 'is_active' => true]);
        Staff::factory()->inactive()->external()->create(['name' => '外部 四郎', 'kana' => 'ガイブ シロウ']);

        // 幹事・幹事会グループ絞り込み
        $groupRes = $this->getJson(route('staff.index', ['staff_attribute' => 'executive_group']));
        $groupRes->assertOk()
            ->assertJsonPath('total_count', 4)
            ->assertJsonPath('filtered_count', 2)
            ->assertJsonCount(2, 'staff');

        // 停止中のみ絞り込み
        $inactiveRes = $this->getJson(route('staff.index', ['status' => '0']));
        $inactiveRes->assertOk()
            ->assertJsonPath('filtered_count', 1)
            ->assertJsonPath('staff.0.name', '外部 四郎');

        // キーワード検索
        $searchRes = $this->getJson(route('staff.index', ['search' => '一般 三郎']));
        $searchRes->assertOk()
            ->assertJsonPath('filtered_count', 1)
            ->assertJsonPath('staff.0.name', '一般 三郎');
    }

    /**
     * スタッフ新規登録ができること（JSONレスポンスおよび正規化保存含む）
     */
    public function test_can_create_staff_with_normalization_and_json_response(): void
    {
        $this->actingAs($this->operator);

        // JSON登録（モーダル送信）
        $jsonRes = $this->postJson(route('staff.store'), [
            'name' => '　新規　太郎　',
            'kana' => 'しんき　たろう',
            'affiliation' => '一般公募',
            'staff_attribute' => 'executive',
            'is_active' => '1',
        ]);

        $jsonRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('staff.name', '新規 太郎')
            ->assertJsonPath('staff.kana', 'シンキ タロウ');

        $this->assertDatabaseHas('staff', [
            'name' => '新規 太郎',
            'kana' => 'シンキ タロウ',
            'affiliation' => '一般公募',
            'staff_attribute' => 'executive',
            'is_active' => true,
        ]);

        // 通常POST登録は一覧へリダイレクト
        $redirectRes = $this->post(route('staff.store'), [
            'name' => '別登録 花子',
            'kana' => 'ベツトウロク ハナコ',
            'staff_attribute' => 'general',
            'is_active' => '1',
        ]);
        $redirectRes->assertRedirect(route('staff.index'));
    }

    /**
     * 氏名が未入力の場合や不正な属性の場合にバリデーションエラーとなること
     */
    public function test_validation_fails_when_name_missing_or_attribute_invalid(): void
    {
        $this->actingAs($this->operator);

        $this->post(route('staff.store'), [])->assertSessionHasErrors('name');

        $this->post(route('staff.store'), [
            'name' => '検証 太郎',
            'staff_attribute' => 'invalid_attribute',
        ])->assertSessionHasErrors('staff_attribute');
    }

    /**
     * スタッフ情報を更新できること（通常・JSON両方）
     */
    public function test_can_update_staff(): void
    {
        $this->actingAs($this->operator);

        $staff = Staff::factory()->create(['name' => '更新前 太郎', 'is_active' => true]);

        $response = $this->putJson(route('staff.update', $staff), [
            'name' => '更新後　次郎',
            'kana' => 'こうしんご　じろう',
            'affiliation' => '北町青年団',
            'staff_attribute' => 'executive_board',
            'is_active' => '0',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('staff.name', '更新後 次郎')
            ->assertJsonPath('staff.kana', 'コウシンゴ ジロウ')
            ->assertJsonPath('staff.is_active', false);

        $this->assertDatabaseHas('staff', [
            'id' => $staff->id,
            'name' => '更新後 次郎',
            'kana' => 'コウシンゴ ジロウ',
            'affiliation' => '北町青年団',
            'staff_attribute' => 'executive_board',
            'is_active' => false,
        ]);

        // 通常PUTは一覧へリダイレクト
        $redirectRes = $this->put(route('staff.update', $staff), [
            'name' => '更新後 次郎',
            'is_active' => '1',
        ]);
        $redirectRes->assertRedirect(route('staff.index'));
    }

    /**
     * スタッフを削除できること
     */
    public function test_can_delete_staff(): void
    {
        $this->actingAs($this->operator);

        $staff = Staff::factory()->create(['name' => '削除対象スタッフ']);

        $response = $this->delete(route('staff.destroy', $staff));

        $response->assertRedirect(route('staff.index'));
        $this->assertDatabaseMissing('staff', ['id' => $staff->id]);
    }

    /**
     * QRコードモーダル用JSONエンドポイントがQR画像・マイシフトURL・名札PDF/再発行URLを返すこと
     */
    public function test_qr_endpoint_returns_qr_data_uri_and_urls_and_respects_authorization(): void
    {
        $staff = Staff::factory()->create([
            'name' => '山田 太郎',
            'kana' => 'ヤマダ タロウ',
            'is_active' => true,
        ]);

        // viewer はトークン・QRにアクセス不可（403）
        $this->actingAs($this->viewer)->getJson(route('staff.qr', $staff))->assertStatus(403);
        $viewerIndexRes = $this->actingAs($this->viewer)->get(route('staff.index'));
        $viewerIndexRes->assertOk()
            ->assertDontSee($staff->access_token)
            ->assertDontSee(route('staff.print-cards'), false)
            ->assertDontSee(route('staff.qr', $staff), false);

        // operator はQR・マイシフトURL・名札PDF/再発行URLを取得可能
        $operatorRes = $this->actingAs($this->operator)->getJson(route('staff.qr', $staff));
        $operatorRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('staff_id', $staff->id)
            ->assertJsonPath('name', '山田 太郎')
            ->assertJsonPath('shift_url', $staff->presenter()->myShiftUrl())
            ->assertJsonPath('print_card_url', route('staff.print-card', $staff))
            ->assertJsonPath('regenerate_token_url', route('staff.regenerate-token', $staff));

        $this->assertStringStartsWith('data:image/png;base64,', (string) $operatorRes->json('qr_data_uri'));

        // 一覧HTMLにaccess_token生値が含まれないこと
        $indexRes = $this->actingAs($this->operator)->get(route('staff.index'));
        $indexRes->assertDontSee($staff->access_token);
    }

    /**
     * 本部管理者がスタッフのアクセストークンを再生成できること（通常・JSON両方）
     */
    public function test_admin_can_regenerate_staff_access_token(): void
    {
        $this->actingAs($this->operator);

        $staff = Staff::factory()->create([
            'access_token' => 'old-token-1234567890123456789012',
        ]);

        // JSON再発行（QRモーダル内即時更新）
        $jsonRes = $this->postJson(route('staff.regenerate-token', $staff));
        $jsonRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('reissue_count', 1)
            ->assertJsonPath('is_reissued', true);

        $staff->refresh();
        $this->assertNotSame('old-token-1234567890123456789012', $staff->access_token);
        $this->assertSame(32, strlen($staff->access_token));
        $this->assertSame($staff->presenter()->myShiftUrl(), $jsonRes->json('shift_url'));

        // 通常POST再発行は一覧へリダイレクト
        $redirectRes = $this->post(route('staff.regenerate-token', $staff));
        $redirectRes->assertRedirect(route('staff.index'));
    }

    /**
     * 未認証ユーザーおよび閲覧専用ユーザーはトークン再生成を実行できないこと
     */
    public function test_guest_and_viewer_cannot_regenerate_token(): void
    {
        $staff = Staff::factory()->create();
        $this->post(route('staff.regenerate-token', $staff))->assertRedirect(route('login'));
        $this->actingAs($this->viewer)->post(route('staff.regenerate-token', $staff))->assertStatus(403);
    }

    /**
     * スタッフ登録・更新時にHTMLタグを含む氏名・フリガナが422で拒否されること
     */
    public function test_store_and_update_reject_html_tags_in_name_and_kana(): void
    {
        $this->actingAs($this->operator)->postJson(route('staff.store'), [
            'name' => '<script>alert(1)</script>テスト',
            'kana' => '<b>テスト</b>',
        ])->assertStatus(422)->assertJsonValidationErrors(['name', 'kana']);

        $staff = Staff::factory()->create(['name' => '正常 太郎', 'kana' => 'セイジョウ タロウ']);

        $this->actingAs($this->operator)->putJson(route('staff.update', $staff), [
            'name' => '<a href="https://evil.example">偽名</a>',
            'kana' => '<img src=x>',
        ])->assertStatus(422)->assertJsonValidationErrors(['name', 'kana']);

        $this->assertSame('正常 太郎', $staff->fresh()->name);
    }
}
