<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VisitorMap;

/**
 * 来場者向けマップの作成・編集・削除・プレビュー・PDF出力ポリシー
 */
class VisitorMapPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, VisitorMap $visitorMap): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, ?VisitorMap $visitorMap = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function delete(User $user, ?VisitorMap $visitorMap = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
