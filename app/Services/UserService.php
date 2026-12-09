<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Support\TableQueryOptions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function __construct(
        protected UserRepositoryInterface $userRepository
    ) {}

    /**
     * ユーザー一覧画面表示用データの取得
     *
     * @return array{
     *     users: Collection<int, User>,
     *     totalUsersCount: int,
     *     roleCounts: array{all: int, admin: int, operator: int, viewer: int},
     *     statusCounts: array{all: int, '1': int, '0': int},
     *     search: string,
     *     activeRole: string,
     *     activeStatus: string,
     *     activeSort: string,
     *     activeDirection: string
     * }
     */
    public function getIndexViewData(
        ?string $search = null,
        ?string $role = null,
        ?string $status = null,
        ?string $sort = null,
        ?string $direction = null,
    ): array {
        $resolvedSort = TableQueryOptions::resolveSort(
            $sort,
            $direction,
            ['id', 'name', 'email', 'role', 'is_active', 'last_login_at'],
            'id',
            'desc',
        );

        $users = $this->userRepository->getAllOrdered(
            $resolvedSort['sort'],
            $resolvedSort['direction'],
        );

        $activeRole = in_array($role, UserRole::values(), true) ? $role : 'all';
        $activeStatus = in_array($status, ['1', '0'], true) ? $status : 'all';

        return [
            'users' => $users,
            'totalUsersCount' => $users->count(),
            'roleCounts' => [
                'all' => $users->count(),
                'admin' => $users->where('role', UserRole::Admin->value)->count(),
                'operator' => $users->where('role', UserRole::Operator->value)->count(),
                'viewer' => $users->where('role', UserRole::Viewer->value)->count(),
            ],
            'statusCounts' => [
                'all' => $users->count(),
                '1' => $users->where('is_active', true)->count(),
                '0' => $users->where('is_active', false)->count(),
            ],
            'search' => trim((string) ($search ?? '')),
            'activeRole' => $activeRole,
            'activeStatus' => $activeStatus,
            'activeSort' => $resolvedSort['sort'],
            'activeDirection' => $resolvedSort['direction'],
        ];
    }

    /**
     * ユーザーの新規登録
     *
     * @param  array<string, mixed>  $validated
     */
    public function createUser(array $validated, bool $isActive = true): User
    {
        return $this->userRepository->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make((string) $validated['password']),
            'role' => $validated['role'],
            'is_active' => $isActive,
        ]);
    }

    /**
     * ユーザー情報の更新（自分自身の権限降格・無効化防止を含む）
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateUser(
        User $targetUser,
        User $actorUser,
        array $validated,
        bool $hasPassword,
        bool $isActive
    ): bool {
        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if ($hasPassword && ! empty($validated['password'])) {
            $data['password'] = Hash::make((string) $validated['password']);
        }

        if ($actorUser->isAdmin()) {
            if ($targetUser->id === $actorUser->id) {
                $data['role'] = 'admin';
                $data['is_active'] = true;
            } else {
                $data['role'] = $validated['role'];
                $data['is_active'] = $isActive;
            }
        }

        return $this->userRepository->update($targetUser, $data);
    }

    /**
     * ユーザーの削除
     */
    public function deleteUser(User $user): bool
    {
        return $this->userRepository->delete($user);
    }
}
