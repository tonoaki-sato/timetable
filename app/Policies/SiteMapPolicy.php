<?php

namespace App\Policies;

use App\Models\SiteMap;
use App\Models\User;

/**
 * 統合白地図（図面一覧・エディタ・API・A3 PDF出力）用ポリシー
 */
class SiteMapPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, SiteMap $siteMap): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, ?SiteMap $siteMap = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function delete(User $user, ?SiteMap $siteMap = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
