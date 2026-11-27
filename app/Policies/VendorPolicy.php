<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vendor;

class VendorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Vendor $vendor): bool
    {
        return $user->is_active;
    }

    /**
     * 個人情報（住所・電話・メール）・評価詳細・相性NG理由の閲覧権限（viewer不可）
     */
    public function viewSensitive(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, ?Vendor $vendor = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function delete(User $user, ?Vendor $vendor = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * 要注意・出禁フラグ（is_watchlisted）の更新権限（adminのみ）
     */
    public function manageWatchlist(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    /**
     * 開催回別評価・相性NGペアの登録・削除権限（admin / operator）
     */
    public function manageEvaluations(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function manageRelations(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
