<?php

namespace App\Presenters;

use App\Enums\UserRole;
use App\Models\User;

class UserPresenter
{
    public function __construct(
        protected User $user
    ) {}

    /**
     * 権限ロールの日本語ラベルを取得
     */
    public function roleLabel(): string
    {
        return $this->user->role_enum?->label() ?? 'オペレーター';
    }

    /**
     * 詳細表示用の権限ロール完全ラベルを取得
     */
    public function roleFullLabel(): string
    {
        return match ($this->user->role_enum) {
            UserRole::Admin => 'システム管理者 (admin)',
            UserRole::Viewer => '閲覧者 (viewer)',
            default => '本部オペレーター (operator)',
        };
    }

    /**
     * 権限ロールバッジの CSS クラスを取得
     */
    public function roleBadgeClasses(): string
    {
        return match ($this->user->role_enum) {
            UserRole::Admin => 'bg-indigo-50 text-indigo-700 border-indigo-200 font-bold',
            UserRole::Viewer => 'bg-slate-50 text-slate-600 border-slate-200 font-medium',
            default => 'bg-slate-100 text-slate-700 border-slate-200 font-medium',
        };
    }

    /**
     * 権限ロールアイコンを取得
     */
    public function roleIcon(): string
    {
        return $this->user->role_enum === UserRole::Admin ? '🛡️' : '';
    }

    /**
     * アカウント状態ラベルを取得
     */
    public function statusLabel(): string
    {
        return $this->user->is_active ? '有効' : '停止中';
    }

    /**
     * 詳細表示用のアカウント状態ラベルを取得
     */
    public function statusDetailLabel(): string
    {
        return $this->user->is_active
            ? '● 有効 (ログイン可能)'
            : '× 停止中 (アクセス遮断)';
    }

    /**
     * アカウント状態バッジの CSS クラスを取得
     */
    public function statusBadgeClasses(): string
    {
        return $this->user->is_active
            ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
            : 'bg-red-50 text-red-700 border-red-200';
    }

    /**
     * 詳細・編集モーダル連携用ペイロードを構築
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     initial: string,
     *     email: string,
     *     role: string,
     *     role_label: string,
     *     role_full_label: string,
     *     role_badge_classes: string,
     *     is_active: bool,
     *     status_label: string,
     *     status_detail_label: string,
     *     status_badge_classes: string,
     *     last_login_at: string,
     *     created_at: string,
     *     is_self: bool,
     *     can_update: bool,
     *     can_edit_role_and_status: bool,
     *     update_url: string
     * }
     */
    public function toModalPayload(User $actor): array
    {
        $isSelf = $this->user->id === $actor->id;

        return [
            'id' => $this->user->id,
            'name' => $this->user->name,
            'initial' => mb_substr($this->user->name, 0, 1),
            'email' => $this->user->email,
            'role' => (string) $this->user->role,
            'role_label' => $this->roleLabel(),
            'role_full_label' => $this->roleFullLabel(),
            'role_badge_classes' => $this->roleBadgeClasses(),
            'is_active' => (bool) $this->user->is_active,
            'status_label' => $this->statusLabel(),
            'status_detail_label' => $this->statusDetailLabel(),
            'status_badge_classes' => $this->statusBadgeClasses(),
            'last_login_at' => $this->user->last_login_at?->format('Y/m/d H:i:s') ?? '未ログイン',
            'created_at' => $this->user->created_at?->format('Y/m/d H:i') ?? '-',
            'is_self' => $isSelf,
            'can_update' => $actor->can('update', $this->user),
            'can_edit_role_and_status' => $actor->isAdmin() && ! $isSelf,
            'update_url' => route('users.update', $this->user),
        ];
    }
}
