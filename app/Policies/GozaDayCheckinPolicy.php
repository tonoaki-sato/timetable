<?php

namespace App\Policies;

use App\Models\GozaDayCheckin;
use App\Models\User;

class GozaDayCheckinPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, GozaDayCheckin $checkin): bool
    {
        return $user->is_active;
    }

    public function update(User $user, ?GozaDayCheckin $checkin = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
