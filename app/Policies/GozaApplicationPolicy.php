<?php

namespace App\Policies;

use App\Models\GozaApplication;
use App\Models\User;

class GozaApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, GozaApplication $application): bool
    {
        return $user->is_active;
    }

    public function viewSensitive(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, ?GozaApplication $application = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function review(User $user, ?GozaApplication $application = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function import(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function adjustFee(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function delete(User $user, ?GozaApplication $application = null): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
