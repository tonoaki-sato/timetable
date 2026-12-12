<?php

namespace App\Policies;

use App\Models\SiteMapPlacement;
use App\Models\User;

/**
 * 会場図面エディタ・配置API・A3 PDF出力用ポリシー
 */
class SiteMapPlacementPolicy
{
    /**
     * 会場図面エディタ・配置一覧・PDFの閲覧権限
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * 会場図面配置詳細の閲覧権限
     */
    public function view(User $user, SiteMapPlacement $placement): bool
    {
        return $user->is_active;
    }

    /**
     * 会場図面配置の新規作成権限
     */
    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * 会場図面配置の更新・一括更新権限
     */
    public function update(User $user, ?SiteMapPlacement $placement = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * 会場図面配置の解除・全クリア権限
     */
    public function delete(User $user, ?SiteMapPlacement $placement = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
