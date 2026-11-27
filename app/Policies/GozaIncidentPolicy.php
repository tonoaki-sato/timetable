<?php

namespace App\Policies;

use App\Models\GozaIncident;
use App\Models\User;

class GozaIncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, GozaIncident $incident): bool
    {
        return $user->is_active;
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    public function delete(User $user, ?GozaIncident $incident = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
