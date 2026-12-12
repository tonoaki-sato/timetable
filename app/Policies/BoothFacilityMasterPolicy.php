<?php

namespace App\Policies;

use App\Models\BoothFacilityMaster;
use App\Models\User;

class BoothFacilityMasterPolicy
{
    /**
     * ブース・設備マスター一覧・集計の閲覧権限
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * ブース・設備マスター詳細の閲覧権限
     */
    public function view(User $user, BoothFacilityMaster $master): bool
    {
        return $user->is_active;
    }

    /**
     * ブース・設備マスターの新規登録権限
     */
    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * ブース・設備マスターの更新権限
     */
    public function update(User $user, ?BoothFacilityMaster $master = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * ブース・設備マスターの削除権限
     */
    public function delete(User $user, ?BoothFacilityMaster $master = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
