<?php

namespace Tests\Feature;

use App\Models\FeatureSetting;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FeatureSettingTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $operator;

    protected User $regularUser;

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

        $this->regularUser = User::factory()->create([
            'role' => 'user',
            'is_active' => true,
        ]);
    }

    /**
     * feature_settingsテーブルのcreated_atおよびupdated_atがdatetime型で定義されていること
     */
    public function test_feature_settings_table_uses_datetime_for_created_at_and_updated_at(): void
    {
        $this->assertTrue(Schema::hasTable('feature_settings'));
        $this->assertSame('datetime', Schema::getColumnType('feature_settings', 'created_at'));
        $this->assertSame('datetime', Schema::getColumnType('feature_settings', 'updated_at'));
    }

    /**
     * 手動でis_enabled=falseの場合、セルフ登録画面で停止案内が表示されること
     */
    public function test_join_screen_shows_closed_when_manually_disabled(): void
    {
        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'is_enabled' => false,
            ]
        );

        $response = $this->get(route('staff.join'));

        $response->assertStatus(200);
        $response->assertSee('現在、セルフ登録を受け付けておりません');
        $response->assertSee('停止中（手動）');
        $response->assertDontSee('登録を完了してタイムテーブルを確認');
    }

    /**
     * 現在時刻がopened_atより前の場合、開始前案内が表示されること
     */
    public function test_join_screen_shows_closed_when_before_opened_at(): void
    {
        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'is_enabled' => true,
                'opened_at' => now()->addDays(2),
                'closed_at' => now()->addDays(5),
            ]
        );

        $response = $this->get(route('staff.join'));

        $response->assertStatus(200);
        $response->assertSee('現在、セルフ登録を受け付けておりません');
        $response->assertSee('開始前');
        $response->assertDontSee('登録を完了してタイムテーブルを確認');
    }

    /**
     * 現在時刻がclosed_atより後の場合、受付終了案内が表示されること
     */
    public function test_join_screen_shows_closed_when_after_closed_at(): void
    {
        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'is_enabled' => true,
                'opened_at' => now()->subDays(5),
                'closed_at' => now()->subDay(),
            ]
        );

        $response = $this->get(route('staff.join'));

        $response->assertStatus(200);
        $response->assertSee('現在、セルフ登録を受け付けておりません');
        $response->assertSee('受付終了');
        $response->assertDontSee('登録を完了してタイムテーブルを確認');
    }

    /**
     * 受付期間内の場合、正常に入力フォームが表示されること
     */
    public function test_join_screen_accessible_within_valid_period(): void
    {
        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'is_enabled' => true,
                'opened_at' => now()->subDay(),
                'closed_at' => now()->addDays(2),
            ]
        );

        $response = $this->get(route('staff.join'));

        $response->assertStatus(200);
        $response->assertSee('スタッフ・ボランティア登録');
        $response->assertSee('登録を完了してタイムテーブルを確認');
    }

    /**
     * カスタム案内メッセージ（notice_message）が設定されている場合、案内画面に表示されること
     */
    public function test_custom_notice_message_is_displayed_when_closed(): void
    {
        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'is_enabled' => false,
                'notice_message' => '定員に達したため受付を締め切りました。多数のご応募ありがとうございました。',
            ]
        );

        $response = $this->get(route('staff.join'));

        $response->assertStatus(200);
        $response->assertSee('定員に達したため受付を締め切りました。多数のご応募ありがとうございました。');
    }

    /**
     * 受付停止時にPOST送信された場合、登録が拒否されること
     */
    public function test_store_is_blocked_when_registration_closed(): void
    {
        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'is_enabled' => false,
            ]
        );

        $initialCount = Staff::count();

        $response = $this->post(route('staff.join.store'), [
            'name' => '山田 太郎',
            'kana' => 'ヤマダ タロウ',
        ]);

        $response->assertRedirect(route('staff.join'));
        $response->assertSessionHas('error');
        $this->assertEquals($initialCount, Staff::count());
    }

    /**
     * 受付停止中であっても、登録済みスタッフはCookie経由で完了画面を閲覧できること
     */
    public function test_registered_staff_can_view_completed_even_when_registration_closed(): void
    {
        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'is_enabled' => false,
            ]
        );

        $staff = Staff::factory()->selfRegistered()->create([
            'name' => '登録済 太郎',
            'is_active' => true,
        ]);

        $response = $this->withCookie('staff_token', $staff->access_token)
            ->get(route('staff.join.completed'));

        $response->assertStatus(200);
        $response->assertSee('登録済 太郎');
    }

    /**
     * 管理者・オペレーターが機能設定（日時・メッセージ・フラグ）を更新できること
     */
    public function test_authorized_user_can_update_feature_settings(): void
    {
        $this->actingAs($this->operator);

        $response = $this->put(route('feature-settings.update', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION), [
            'is_enabled' => '1',
            'opened_at' => now()->format('Y-m-d H:i:s'),
            'closed_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'notice_message' => '今週末までの限定受付です。',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $feature = FeatureSetting::where('feature_key', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION)->first();
        $this->assertNotNull($feature);
        $this->assertTrue($feature->is_enabled);
        $this->assertSame('今週末までの限定受付です。', $feature->notice_message);
    }

    /**
     * closed_atがopened_atより前の場合バリデーションエラーとなること
     */
    public function test_validation_rejects_closed_at_before_opened_at(): void
    {
        $this->actingAs($this->admin);

        $response = $this->put(route('feature-settings.update', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION), [
            'is_enabled' => '1',
            'opened_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'closed_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ]);

        $response->assertSessionHasErrors(['closed_at']);
    }

    /**
     * 管理者・オペレーターがワンクリックで即時トグルできること
     */
    public function test_authorized_user_can_toggle_feature(): void
    {
        $this->actingAs($this->operator);

        $feature = FeatureSetting::firstOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'is_enabled' => true,
                'closed_at' => now()->addDays(7),
            ]
        );
        $this->assertTrue($feature->is_enabled);

        // トグル実行 -> OFF
        $response = $this->patch(route('feature-settings.toggle', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $feature->refresh();
        $this->assertFalse($feature->is_enabled);

        // 再度トグル実行 -> ON
        $this->patch(route('feature-settings.toggle', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION));
        $feature->refresh();
        $this->assertTrue($feature->is_enabled);
    }

    /**
     * 権限のない一般ユーザーや未認証ユーザーは設定更新・トグルできないこと
     */
    public function test_unauthorized_user_cannot_update_or_toggle_feature(): void
    {
        // 未ログイン
        $response = $this->put(route('feature-settings.update', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION), [
            'is_enabled' => '1',
        ]);
        $response->assertRedirect(route('login'));

        // 一般ユーザー
        $this->actingAs($this->regularUser);

        $putResponse = $this->put(route('feature-settings.update', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION), [
            'is_enabled' => '1',
        ]);
        $putResponse->assertStatus(403);

        $patchResponse = $this->patch(route('feature-settings.toggle', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION));
        $patchResponse->assertStatus(403);
    }

    /**
     * スタッフ一覧画面にセルフ登録受付ステータスカードが表示されること
     */
    public function test_staff_index_displays_self_registration_status(): void
    {
        $this->actingAs($this->operator);

        $response = $this->get(route('staff.index'));

        $response->assertStatus(200);
        $response->assertSee('Webセルフ登録受付');
        $response->assertSee('即時停止');
    }

    /**
     * 日本時間基準で過去・現在・未来のスケジュール指定が即座に正しく評価されること
     */
    public function test_feature_setting_evaluates_schedule_correctly_with_jst(): void
    {
        // 1. 現在時刻を挟む期間（今から前後1時間）: 受付中
        $openSetting = FeatureSetting::create([
            'feature_key' => 'test_open',
            'name' => '受付中テスト',
            'is_enabled' => true,
            'opened_at' => now()->subHour(),
            'closed_at' => now()->addHour(),
        ]);
        $this->assertTrue($openSetting->isOpen());
        $this->assertSame('open', $openSetting->getStatus());
        $this->assertSame('受付中', $openSetting->presenter()->statusLabel());

        // 2. 開始前（明日）: 開始前
        $upcomingSetting = FeatureSetting::create([
            'feature_key' => 'test_upcoming',
            'name' => '開始前テスト',
            'is_enabled' => true,
            'opened_at' => now()->addDay(),
            'closed_at' => now()->addDays(2),
        ]);
        $this->assertFalse($upcomingSetting->isOpen());
        $this->assertSame('upcoming', $upcomingSetting->getStatus());
        $this->assertStringContainsString('開始前', $upcomingSetting->presenter()->statusLabel());

        // 3. 受付終了（昨日終了）: 受付終了
        $closedSetting = FeatureSetting::create([
            'feature_key' => 'test_closed',
            'name' => '終了テスト',
            'is_enabled' => true,
            'opened_at' => now()->subDays(2),
            'closed_at' => now()->subDay(),
        ]);
        $this->assertFalse($closedSetting->isOpen());
        $this->assertSame('closed', $closedSetting->getStatus());
        $this->assertStringContainsString('受付終了', $closedSetting->presenter()->statusLabel());
    }

    /**
     * 各ステータスに応じてナビメニュー内のボタン・ステータス表示が適切に出し分けられ、スタッフ一覧ヘッダーには旧バッジが出ないこと
     */
    public function test_staff_index_displays_proper_buttons_and_badges_for_each_status(): void
    {
        $this->actingAs($this->operator);

        // A. upcoming（開始前）
        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'is_enabled' => true,
                'opened_at' => now()->addDay(),
                'closed_at' => now()->addDays(2),
            ]
        );
        $resUpcoming = $this->get(route('staff.index'));
        $resUpcoming->assertStatus(200);
        $resUpcoming->assertSee('受付予約を停止');
        $resUpcoming->assertSee('受付前(予約)');
        $resUpcoming->assertDontSee('⏳ 開始前');

        // B. closed（受付終了）
        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'is_enabled' => true,
                'opened_at' => now()->subDays(2),
                'closed_at' => now()->subDay(),
            ]
        );
        $resClosed = $this->get(route('staff.index'));
        $resClosed->assertStatus(200);
        $resClosed->assertSee('受付期間を再設定');
        $resClosed->assertSee('受付終了');
        $resClosed->assertDontSee('⌛ 受付終了');

        // C. disabled（手動停止）
        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'is_enabled' => false,
                'opened_at' => null,
                'closed_at' => null,
            ]
        );
        $resDisabled = $this->get(route('staff.index'));
        $resDisabled->assertStatus(200);
        $resDisabled->assertSee('受付期間を設定して開始');
        $resDisabled->assertDontSee('即時再開');
        $resDisabled->assertSee('停止中(手動)');
        $resDisabled->assertDontSee('⚠️ 停止中（手動）');

        // D. disabled with future closed_at（期間設定済みの手動停止は即時再開可）
        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'is_enabled' => false,
                'opened_at' => null,
                'closed_at' => now()->addDays(3),
            ]
        );
        $resPaused = $this->get(route('staff.index'));
        $resPaused->assertStatus(200);
        $resPaused->assertSee('即時再開');
        $resPaused->assertSee('停止中(手動)');
    }

    /**
     * トグル実行時の成功フラッシュメッセージに実際の評価ステータスラベルが反映されること
     */
    public function test_toggle_success_message_contains_evaluated_status_label(): void
    {
        $this->actingAs($this->operator);

        FeatureSetting::updateOrCreate(
            ['feature_key' => FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION],
            [
                'name' => 'スタッフセルフ登録',
                'is_enabled' => true,
                'opened_at' => now()->addDay(),
                'closed_at' => now()->addDays(2),
            ]
        );

        // 有効（開始前）からトグル実行 -> 停止中（手動）
        $res1 = $this->patch(route('feature-settings.toggle', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION));
        $res1->assertSessionHas('success', '「スタッフセルフ登録」のステータスを「停止中（手動）」に変更しました。');

        // 停止中からトグル実行 -> 開始前（予約中）
        $res2 = $this->patch(route('feature-settings.toggle', FeatureSetting::FEATURE_STAFF_SELF_REGISTRATION));
        $res2->assertSessionHas('success');
        $message = session('success');
        $this->assertStringContainsString('開始前', $message);
    }
}
