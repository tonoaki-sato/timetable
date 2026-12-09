<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface
{
    /**
     * 全ユーザー一覧の取得（ソート指定対応）
     *
     * @return Collection<int, User>
     */
    public function getAllOrdered(
        ?string $sort = null,
        ?string $direction = null,
    ): Collection;

    /**
     * 有効な管理者（admin）ユーザーの件数を取得
     */
    public function countActiveAdmins(): int;

    /**
     * ユーザー新規作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): User;

    /**
     * ユーザー情報更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, array $attributes): bool;

    /**
     * ユーザー削除
     */
    public function delete(User $user): bool;
}
