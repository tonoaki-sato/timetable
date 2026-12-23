<?php

namespace App\Repositories\Contracts;

use App\Models\EditionTaskGroupStaff;
use App\Models\FestivalEdition;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

interface EditionTaskGroupStaffRepositoryInterface
{
    /**
     * 指定開催回次（および任意の対象日）のタスクグループ担当割当一覧を取得
     *
     * @return Collection<int, EditionTaskGroupStaff>
     */
    public function getForEdition(FestivalEdition $edition, Carbon|string|null $targetDate = null): Collection;

    /**
     * 指定開催回次・スタッフ（および任意の対象日）のタスクグループ担当割当一覧を取得
     *
     * @return Collection<int, EditionTaskGroupStaff>
     */
    public function getForEditionAndStaff(int $editionId, int $staffId, Carbon|string|null $targetDate = null): Collection;

    /**
     * 重複チェック（同一回次・タスクグループ・スタッフ・対象日）
     */
    public function findDuplicate(int $editionId, int $taskGroupId, int $staffId, ?string $targetDate): ?EditionTaskGroupStaff;

    /**
     * タスクグループ年次担当を作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): EditionTaskGroupStaff;

    /**
     * タスクグループ年次担当を更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(EditionTaskGroupStaff $assignment, array $attributes): bool;

    /**
     * タスクグループ年次担当を削除
     */
    public function delete(EditionTaskGroupStaff $assignment): bool;
}
