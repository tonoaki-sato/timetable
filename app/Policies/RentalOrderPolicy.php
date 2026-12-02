<?php

namespace App\Policies;

use App\Models\RentalOrder;
use App\Models\User;

class RentalOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, RentalOrder $rentalOrder): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, ?RentalOrder $rentalOrder = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function delete(User $user, ?RentalOrder $rentalOrder = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
