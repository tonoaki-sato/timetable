<?php

namespace App\Policies;

use App\Models\EditionLane;
use App\Models\User;

class EditionLanePolicy
{
    /**
     * 開催回次別担当班体制一覧の閲覧権限
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * 開催回次別担当班体制詳細の閲覧権限
     */
    public function view(User $user, EditionLane $editionLane): bool
    {
        return $user->is_active;
    }

    /**
     * 開催回次別担当班体制の登録権限
     */
    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * 開催回次別担当班体制の更新権限（班長・固定スタッフ・過去回次コピー含む）
     */
    public function update(User $user, ?EditionLane $editionLane = null): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }

    /**
     * 開催回次別担当班体制の解除・削除権限
     */
    public function delete(User $user, EditionLane $editionLane): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isOperator());
    }
}
