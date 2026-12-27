<?php

namespace Tests\Feature;

use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UserAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_is_authorized_for_user_list_with_modals_and_toggle_filters(): void
    {
        $user = User::factory()->create([
            'name' => 'テスト運用者',
            'email' => 'operator-test@example.com',
            'role' => 'operator',
            'is_active' => true,
        ]);

        $this->actingAs($user);

        $controller = app(UserController::class);
        $view = $controller->index(new Request);
        $this->assertSame('users.index', $view->name());

        $response = $this->get(route('users.index'));
        $response->assertOk();
        $response->assertSee('ユーザー管理');
        $response->assertSee('id="user-filter-search"', false);
        $response->assertSee('id="user-visible-count"', false);
        $response->assertSee('data-filter-role="all"', false);
        $response->assertSee('data-filter-status="1"', false);
        $response->assertSee('id="modal-user-detail"', false);
        $response->assertSee('id="modal-user-form"', false);
        $response->assertDontSee('btn-open-create-user');
        $response->assertDontSee('🔍 絞り込み');
        $response->assertDontSee('リセット');
        $response->assertDontSee('name="per_page"', false);

        $html = (string) $response->getContent();
        $this->assertMatchesRegularExpression('/users(?:-[a-zA-Z0-9_-]+)?\.js/', $html);
        $this->assertStringNotContainsString('style="', $html);
        $this->assertStringNotContainsString('onclick="', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*src=)[^>]*>/i', $html);
    }

    public function test_inactive_user_is_unauthorized_for_user_list(): void
    {
        $user = User::factory()->create([
            'role' => 'operator',
            'is_active' => false,
        ]);

        $this->actingAs($user);

        $this->expectException(AuthorizationException::class);

        $controller = app(UserController::class);
        $controller->index(new Request);
    }

    public function test_viewer_is_forbidden_from_user_list_and_profile_shortcut(): void
    {
        $admin = User::factory()->create([
            'email' => 'secret-admin@example.com',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $viewer = User::factory()->create([
            'role' => 'viewer',
            'is_active' => true,
        ]);

        $this->actingAs($viewer)->get(route('users.index'))->assertStatus(403);
        $this->actingAs($viewer)->get(route('profile'))->assertStatus(403);

        $dashboardRes = $this->actingAs($viewer)->get(route('dashboard'));
        $dashboardRes->assertOk()
            ->assertDontSee(route('profile'), false)
            ->assertDontSee($admin->email);
    }

    public function test_obsolete_user_create_show_edit_routes_are_removed_and_profile_redirects_to_detail_modal(): void
    {
        $this->assertFalse(Route::has('users.create'));
        $this->assertFalse(Route::has('users.show'));
        $this->assertFalse(Route::has('users.edit'));

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('users.index'));
        $response->assertOk();
        $response->assertSee('id="btn-open-create-user"', false);
        $response->assertSee('id="modal-user-detail"', false);
        $response->assertSee('id="modal-user-form"', false);

        $this->actingAs($admin)
            ->get(route('profile'))
            ->assertRedirect(route('users.index', ['detail' => $admin->id]));
    }

    public function test_admin_can_crud_users_while_operator_can_only_update_self(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $operator = User::factory()->create([
            'role' => 'operator',
            'is_active' => true,
        ]);

        // operator は新規作成不可
        $this->actingAs($operator)->post(route('users.store'), [
            'name' => '不正登録',
            'email' => 'illegal@example.com',
            'role' => 'operator',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(403);

        // operator は他者更新・削除不可、自身の氏名更新は可能
        $this->actingAs($operator)->put(route('users.update', $admin), [
            'name' => '乗っ取り',
            'email' => $admin->email,
        ])->assertStatus(403);
        $this->actingAs($operator)->delete(route('users.destroy', $admin))->assertStatus(403);

        $this->actingAs($operator)->put(route('users.update', $operator), [
            'name' => '本人更新テスト',
            'email' => $operator->email,
        ])->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', ['id' => $operator->id, 'name' => '本人更新テスト']);

        // admin は新規登録・編集・削除可能、かつ本人更新時にロール降格されない
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => '新規担当者',
            'email' => 'new-user@example.com',
            'role' => 'operator',
            'is_active' => '1',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('users.index'));

        $created = User::where('email', 'new-user@example.com')->firstOrFail();

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'name' => '管理者更新',
            'email' => $admin->email,
        ])->assertRedirect(route('users.index'));
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertTrue((bool) $admin->fresh()->is_active);

        $this->actingAs($admin)->put(route('users.update', $created), [
            'name' => '更新済み担当者',
            'email' => 'new-user@example.com',
            'role' => 'admin',
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));
        $this->assertSame('admin', $created->fresh()->role);

        $this->actingAs($admin)->delete(route('users.destroy', $created))
            ->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }

    public function test_password_policy_and_current_password_verification_on_self_update(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => 'OldAdminPass1',
            'is_active' => true,
        ]);
        $operator = User::factory()->create([
            'role' => 'operator',
            'password' => 'OldOperPass1',
            'is_active' => true,
        ]);

        // 弱いパスワードは拒否（短い / 数字のみ / 英字のみ）
        foreach (['short1a', '1234567890', 'abcdefghij'] as $weakPassword) {
            $this->actingAs($admin)->postJson(route('users.store'), [
                'name' => '弱パス確認',
                'email' => 'weak-pass@example.com',
                'role' => 'operator',
                'password' => $weakPassword,
                'password_confirmation' => $weakPassword,
            ])->assertStatus(422)->assertJsonValidationErrors(['password']);
        }

        // 10文字以上・英数字混在は登録成功
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => '強パス確認',
            'email' => 'strong-pass@example.com',
            'role' => 'operator',
            'password' => 'StrongPass12',
            'password_confirmation' => 'StrongPass12',
        ])->assertRedirect(route('users.index'));

        // 本人パスワード変更: current_password 未入力・不一致は拒否
        $this->actingAs($operator)->putJson(route('users.update', $operator), [
            'name' => $operator->name,
            'email' => $operator->email,
            'password' => 'NewStrong99',
            'password_confirmation' => 'NewStrong99',
        ])->assertStatus(422)->assertJsonValidationErrors(['current_password']);

        $this->actingAs($operator)->putJson(route('users.update', $operator), [
            'name' => $operator->name,
            'email' => $operator->email,
            'current_password' => 'WrongPass123',
            'password' => 'NewStrong99',
            'password_confirmation' => 'NewStrong99',
        ])->assertStatus(422)->assertJsonValidationErrors(['current_password']);

        // 本人パスワード変更: current_password 一致なら成功
        $this->actingAs($operator)->put(route('users.update', $operator), [
            'name' => $operator->name,
            'email' => $operator->email,
            'current_password' => 'OldOperPass1',
            'password' => 'NewStrong99',
            'password_confirmation' => 'NewStrong99',
        ])->assertRedirect(route('users.index'));
        $this->assertTrue(Hash::check('NewStrong99', $operator->fresh()->password));

        // 管理者による他ユーザーのパスワードリセットは current_password 不要
        $this->actingAs($admin)->put(route('users.update', $operator), [
            'name' => $operator->name,
            'email' => $operator->email,
            'role' => 'operator',
            'is_active' => '1',
            'password' => 'AdminReset99',
            'password_confirmation' => 'AdminReset99',
        ])->assertRedirect(route('users.index'));
        $this->assertTrue(Hash::check('AdminReset99', $operator->fresh()->password));
    }

    public function test_admin_can_create_and_update_viewer_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => '閲覧ユーザー',
            'email' => 'viewer-new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'viewer',
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        $viewer = User::where('email', 'viewer-new@example.com')->firstOrFail();
        $this->assertSame('viewer', $viewer->role);

        $this->actingAs($admin)->put(route('users.update', $viewer), [
            'name' => '閲覧ユーザー更新',
            'email' => 'viewer-new@example.com',
            'role' => 'viewer',
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));
        $this->assertSame('viewer', $viewer->fresh()->role);
    }
}
