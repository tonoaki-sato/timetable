<?php

namespace App\Policies;

use App\Models\FestivalEdition;
use App\Models\User;

class FestivalEditionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, FestivalEdition $edition): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function update(User $user, ?FestivalEdition $edition = null): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function delete(User $user, ?FestivalEdition $edition = null): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
