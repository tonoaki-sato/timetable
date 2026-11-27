<?php

namespace App\Policies;

use App\Models\GozaExtinguisherAllocation;
use App\Models\User;

class GozaExtinguisherAllocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, GozaExtinguisherAllocation $allocation): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, ?GozaExtinguisherAllocation $allocation = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function delete(User $user, ?GozaExtinguisherAllocation $allocation = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
