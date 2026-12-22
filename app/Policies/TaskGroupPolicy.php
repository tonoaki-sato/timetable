<?php

namespace App\Policies;

use App\Models\TaskGroup;
use App\Models\User;

class TaskGroupPolicy
{
    /**
     * タスクグループ一覧の閲覧権限
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * タスクグループ詳細の閲覧権限
     */
    public function view(User $user, TaskGroup $taskGroup): bool
    {
        return $user->is_active;
    }

    /**
     * タスクグループ新規登録権限（admin, operator同等）
     */
    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * タスクグループ更新・担当班割当権限（admin, operator同等）
     */
    public function update(User $user, ?TaskGroup $taskGroup = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * タスクグループ削除権限（admin, operator同等）
     */
    public function delete(User $user, ?TaskGroup $taskGroup = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
