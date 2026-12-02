<?php

namespace App\Policies;

use App\Models\LogisticsOperation;
use App\Models\User;

class LogisticsOperationPolicy
{
    /**
     * 搬入出作業一覧の閲覧権限
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * 搬入出作業詳細の閲覧権限
     */
    public function view(User $user, LogisticsOperation $operation): bool
    {
        return $user->is_active;
    }

    /**
     * 搬入出作業の新規登録権限
     */
    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * 搬入出作業の更新権限
     */
    public function update(User $user, LogisticsOperation $operation): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * 搬入出作業の削除権限
     */
    public function delete(User $user, LogisticsOperation $operation): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
