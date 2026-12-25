<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * 閲覧は全有効ユーザー、作成・更新・削除は管理者または本部オペレーターに許可する共通基底ポリシー
 */
abstract class OperatorManagedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Model $model): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, ?Model $model = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function delete(User $user, ?Model $model = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
