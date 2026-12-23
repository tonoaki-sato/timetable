<?php

namespace App\Policies;

use App\Models\EditionPdfSnapshot;
use App\Models\User;

class EditionPdfSnapshotPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, EditionPdfSnapshot $snapshot): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($snapshot->contains_sensitive) {
            return $user->isAdmin() || $user->isOperator();
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function update(User $user, EditionPdfSnapshot $snapshot): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function lock(User $user, EditionPdfSnapshot $snapshot): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function delete(User $user, EditionPdfSnapshot $snapshot): bool
    {
        return $user->is_active && $user->isAdmin() && ! $snapshot->is_locked;
    }
}
