<?php

namespace App\Policies;

use App\Models\Area;
use App\Models\User;

class AreaPolicy
{
    /**
     * エリアマスター一覧の閲覧権限
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * エリアマスター詳細の閲覧権限
     */
    public function view(User $user, Area $area): bool
    {
        return $user->is_active;
    }

    /**
     * エリアマスターの新規登録権限
     */
    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * エリアマスターの更新権限
     */
    public function update(User $user, ?Area $area = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * エリアマスターの削除権限
     */
    public function delete(User $user, ?Area $area = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
