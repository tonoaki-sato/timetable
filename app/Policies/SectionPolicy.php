<?php

namespace App\Policies;

use App\Models\Section;
use App\Models\User;

class SectionPolicy
{
    /**
     * 担当班マスター一覧の閲覧権限
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * 担当班マスター詳細の閲覧権限
     */
    public function view(User $user, Section $section): bool
    {
        return $user->is_active;
    }

    /**
     * 担当班マスター新規登録権限
     */
    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * 担当班マスター更新権限
     */
    public function update(User $user, ?Section $section = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * 担当班マスター削除権限
     */
    public function delete(User $user, Section $section): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
