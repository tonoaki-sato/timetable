<?php

namespace Tests\Feature;

use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffJoinTest extends TestCase
{
    use RefreshDatabase;

    /**
     * セルフ登録画面が正常に表示されること
     */
    public function test_join_screen_can_be_rendered(): void
    {
        $response = $this->get(route('staff.join'));
        $response->assertStatus(200);
        $response->assertSee('スタッフ・ボランティア登録');
        $response->assertSee('お名前（氏名）');
        $response->assertSee('フリガナ（全角カナ）');
    }

    /**
     * 氏名・フリガナの入力でセルフ登録でき、表記ゆれが整形されて保存されること
     */
    public function test_staff_can_register_via_join(): void
    {
        $response = $this->post(route('staff.join.store'), [
            'name' => '　神田　幸助　',
            'kana' => 'かんだ　こうすけ',
        ]);

        $response->assertRedirect(route('staff.join.completed'));

        $this->assertDatabaseHas('staff', [
            'name' => '神田 幸助',
            'kana' => 'カンダ コウスケ',
            'registered_via' => 'self',
            'is_active' => true,
        ]);

        $staff = Staff::where('name', '神田 幸助')->first();
        $this->assertNotNull($staff);
        $this->assertSame(32, strlen($staff->access_token));
    }

    /**
     * 氏名・フリガナが未入力の場合バリデーションエラーとなること
     */
    public function test_registration_requires_name_and_kana(): void
    {
        $response = $this->post(route('staff.join.store'), []);
        $response->assertSessionHasErrors(['name', 'kana']);
    }

    /**
     * 氏名・フリガナの文字数上限バリデーション
     */
    public function test_registration_validates_max_length(): void
    {
        $response = $this->post(route('staff.join.store'), [
            'name' => str_repeat('あ', 256),
            'kana' => str_repeat('ア', 256),
        ]);

        $response->assertSessionHasErrors(['name', 'kana']);
    }

    /**
     * 登録完了画面で専用URLや案内が表示されること
     */
    public function test_completed_screen_displays_token_url_and_guidance(): void
    {
        $staff = Staff::factory()->selfRegistered()->create([
            'name' => '斉藤 翔',
            'kana' => 'サイトウ ショウ',
        ]);

        $response = $this->withSession(['registered_staff_id' => $staff->id])
            ->get(route('staff.join.completed'));

        $response->assertStatus(200);
        $response->assertSee('斉藤 翔');
        $response->assertSee('私のタイムテーブルを見る');
        $response->assertSee($staff->access_token);
    }

    /**
     * 既存スタッフと氏名またはフリガナが一致する場合（表記ゆれ・停止中含む）は登録をブロックし、実行委員全体LINEへの問い合わせアラートを表示すること
     */
    public function test_duplicate_suspect_is_blocked_and_displays_line_contact_alert(): void
    {
        Staff::factory()->create([
            'name' => '鈴木 一郎',
            'kana' => 'スズキ イチロウ',
            'registered_via' => 'admin',
            'is_active' => true,
        ]);

        Staff::factory()->inactive()->create([
            'name' => '停止 花子',
            'kana' => 'テイシ ハナコ',
        ]);

        $initialCount = Staff::count();

        // 1. 空白なし・ひらがな入力の表記ゆれで重複疑いブロック
        $response = $this->followingRedirects()->post(route('staff.join.store'), [
            'name' => '鈴木一郎',
            'kana' => 'すずき いちろう',
        ]);

        $response->assertStatus(200);
        $response->assertSee('重複登録の可能性があります');
        $response->assertSee('実行委員全体LINE');
        $response->assertSee('システム管理者');
        $this->assertSame($initialCount, Staff::count());

        // 2. 漢字表記違い（異体字等）でも半角カナ一致で重複疑いブロック
        $kanaOnlyMatch = $this->post(route('staff.join.store'), [
            'name' => '鈴置 一朗',
            'kana' => 'ｽｽﾞｷ　ｲﾁﾛｳ',
        ]);
        $kanaOnlyMatch->assertRedirect(route('staff.join'));
        $kanaOnlyMatch->assertSessionHas('duplicate_alert');
        $this->assertSame($initialCount, Staff::count());

        // 3. フリガナ違いでも氏名一致（全角スペース含む）で重複疑いブロック
        $nameOnlyMatch = $this->post(route('staff.join.store'), [
            'name' => '鈴木　一郎',
            'kana' => 'ベツカナ タロウ',
        ]);
        $nameOnlyMatch->assertRedirect(route('staff.join'));
        $nameOnlyMatch->assertSessionHas('duplicate_alert');
        $this->assertSame($initialCount, Staff::count());

        // 4. 停止中スタッフとの一致でも重複疑いブロック
        $inactiveMatch = $this->post(route('staff.join.store'), [
            'name' => '停止 花子',
            'kana' => 'テイシ ハナコ',
        ]);
        $inactiveMatch->assertRedirect(route('staff.join'));
        $inactiveMatch->assertSessionHas('duplicate_alert');
        $this->assertSame($initialCount, Staff::count());
    }

    /**
     * 有効なstaff_token Cookieを保持している場合、セルフ登録画面から完了画面へリダイレクトされること（二重登録防止）
     */
    public function test_join_screen_redirects_to_completed_when_staff_token_cookie_present(): void
    {
        $staff = Staff::factory()->selfRegistered()->create([
            'name' => '佐藤 太郎',
            'kana' => 'サトウ タロウ',
            'is_active' => true,
        ]);

        $response = $this->withCookie('staff_token', $staff->access_token)
            ->get(route('staff.join'));

        $response->assertRedirect(route('staff.join.completed'));
        $response->assertSessionHas('info', 'すでにスタッフ登録が完了しています。');
    }

    /**
     * 有効なstaff_token Cookieを保持している状態でPOST送信した場合、新規登録されず完了画面へリダイレクトされること
     */
    public function test_store_does_not_duplicate_staff_when_cookie_present(): void
    {
        $staff = Staff::factory()->selfRegistered()->create([
            'name' => '田中 次郎',
            'kana' => 'タナカ ジロウ',
            'is_active' => true,
        ]);

        $initialCount = Staff::count();

        $response = $this->withCookie('staff_token', $staff->access_token)
            ->post(route('staff.join.store'), [
                'name' => '偽名 三郎',
                'kana' => 'ギメイ サブロウ',
            ]);

        $response->assertRedirect(route('staff.join.completed'));
        $this->assertEquals($initialCount, Staff::count(), '二重登録が阻止されレコードが増加しないこと');
        $this->assertDatabaseMissing('staff', ['name' => '偽名 三郎']);
    }

    /**
     * 無効なCookie（存在しないトークン）の場合は通常通り登録フォームが表示されること
     */
    public function test_invalid_cookie_does_not_prevent_registration(): void
    {
        $response = $this->withCookie('staff_token', 'non-existent-token-123456789012')
            ->get(route('staff.join'));

        $response->assertStatus(200);
        $response->assertSee('スタッフ・ボランティア登録');
    }

    /**
     * 非アクティブなスタッフのCookieの場合は通常通り登録フォームが表示されること
     */
    public function test_inactive_staff_cookie_does_not_prevent_registration(): void
    {
        $inactiveStaff = Staff::factory()->create([
            'is_active' => false,
        ]);

        $response = $this->withCookie('staff_token', $inactiveStaff->access_token)
            ->get(route('staff.join'));

        $response->assertStatus(200);
        $response->assertSee('スタッフ・ボランティア登録');
    }

    /**
     * セルフ登録時にHTMLタグを含む氏名・フリガナが拒否されること
     */
    public function test_store_rejects_html_tags_in_name_and_kana(): void
    {
        $initialCount = Staff::count();

        $response = $this->post(route('staff.join.store'), [
            'name' => '<img src=x> 山田',
            'kana' => '<a href="https://evil.example">ヤマダ</a>',
        ]);

        $response->assertSessionHasErrors(['name', 'kana']);
        $this->assertSame($initialCount, Staff::count());
    }

    /**
     * セルフ登録時に発行される staff_token Cookie が HttpOnly・SameSite=Lax・Secure連動で設定されること
     */
    public function test_store_sets_secure_attributes_on_staff_token_cookie(): void
    {
        config(['session.secure' => true]);

        $response = $this->post(route('staff.join.store'), [
            'name' => 'クッキー確認 花子',
            'kana' => 'クッキーカクニン ハナコ',
        ]);

        $response->assertRedirect(route('staff.join.completed'));

        $cookie = $response->getCookie('staff_token', decrypt: false);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', strtolower((string) $cookie->getSameSite()));
        $this->assertTrue($cookie->isSecure());
    }

    /**
     * セルフ登録POSTは5回/分を超えるリクエストを429で制限すること
     */
    public function test_store_is_rate_limited_to_five_requests_per_minute(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('staff.join.store'), [
                'name' => "レート検証 {$i}",
                'kana' => 'レートケンショウ',
            ])->assertRedirect();
        }

        $this->post(route('staff.join.store'), [
            'name' => 'レート検証 6',
            'kana' => 'レートケンショウ',
        ])->assertStatus(429);
    }
}
