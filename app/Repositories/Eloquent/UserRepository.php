<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Support\TableQueryOptions;
use Illuminate\Database\Eloquent\Collection;
use Override;

class UserRepository implements UserRepositoryInterface
{
    #[Override]
    public function getAllOrdered(
        ?string $sort = null,
        ?string $direction = null,
    ): Collection {
        $resolved = TableQueryOptions::resolveSort(
            $sort,
            $direction,
            ['id', 'name', 'email', 'role', 'is_active', 'last_login_at'],
            'id',
            'desc',
        );

        return User::query()
            ->orderBy($resolved['sort'], $resolved['direction'])
            ->orderBy('id', 'desc')
            ->get();
    }

    #[Override]
    public function countActiveAdmins(): int
    {
        return User::where('role', 'admin')->where('is_active', true)->count();
    }

    #[Override]
    public function create(array $attributes): User
    {
        return User::create($attributes);
    }

    #[Override]
    public function update(User $user, array $attributes): bool
    {
        return $user->update($attributes);
    }

    #[Override]
    public function delete(User $user): bool
    {
        return (bool) $user->delete();
    }
}
