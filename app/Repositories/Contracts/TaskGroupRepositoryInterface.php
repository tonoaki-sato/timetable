<?php

namespace App\Repositories\Contracts;

use App\Models\Section;
use App\Models\TaskGroup;
use Illuminate\Database\Eloquent\Collection;

interface TaskGroupRepositoryInterface
{
    /**
     * 全タスクグループを担当班・配下タスク件数付きで表示順に取得
     *
     * @return Collection<int, TaskGroup>
     */
    public function getAllOrderedWithSectionAndCounts(): Collection;

    /**
     * IDによるタスクグループ取得（担当班付き）
     */
    public function findById(int $id): ?TaskGroup;

    /**
     * 指定担当班マスターに割り当てられているタスクグループ件数を取得
     */
    public function countBySection(Section $section): int;

    /**
     * タスクグループの担当班割当を設定・変更・解除
     */
    public function assignSection(TaskGroup $taskGroup, ?Section $section): TaskGroup;

    /**
     * 最大表示順を取得
     */
    public function getMaxDisplayOrder(): int;

    /**
     * 新規タスクグループを作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): TaskGroup;

    /**
     * タスクグループを更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(TaskGroup $taskGroup, array $attributes): bool;

    /**
     * タスクグループを削除
     */
    public function delete(TaskGroup $taskGroup): bool;
}
