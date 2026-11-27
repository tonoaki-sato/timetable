<?php

namespace App\Policies;

use App\Models\User;

class GozaPricingMasterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function manage(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
