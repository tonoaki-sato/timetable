<?php

namespace App\Policies;

use App\Models\Staff;
use App\Models\User;

class StaffPolicy extends OperatorManagedPolicy
{
    /**
     * スタッフのマイシフトURL / QRコード / 名札カード（access_token を含む）の閲覧・出力権限
     */
    public function viewToken(User $user, ?Staff $staff = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
