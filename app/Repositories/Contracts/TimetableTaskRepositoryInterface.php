<?php

namespace App\Repositories\Contracts;

use App\Models\Lane;
use App\Models\TimetableLane;
use App\Models\TimetableTask;
use Illuminate\Database\Eloquent\Collection;

interface TimetableTaskRepositoryInterface
{
    /**
     * IDによるタスク取得（運行日・担当班・班長情報付き）
     */
    public function findById(int $id): ?TimetableTask;

    /**
     * 指定タイムテーブルに紐づくタスク一覧を取得
     *
     * @return Collection<int, TimetableTask>
     */
    public function getByTimetableId(int $timetableId): Collection;

    /**
     * マトリクス進行表用に指定タイムテーブルのタスク一覧（班・班長情報付き）を取得
     *
     * @return Collection<int, TimetableTask>
     */
    public function getWithLaneByTimetableId(int $timetableId): Collection;

    /**
     * 指定レーンのタスク一覧（除外タスクID指定対応）を取得
     *
     * @param  array<int, int>  $ignoredTaskIds
     * @return Collection<int, TimetableTask>
     */
    public function getForLaneExcludingIds(int $laneId, array $ignoredTaskIds = []): Collection;

    /**
     * 指定レーンに紐づくタスク件数を取得
     */
    public function countByTimetableLane(TimetableLane $timetableLane): int;

    /**
     * 指定レーンの全タスクを別レーンへ一括移行（移行先が個別時間帯担当の場合はスポットへ正規化）
     */
    public function migrateTimetableLaneTasks(TimetableLane $sourceTimetableLane, TimetableLane $targetTimetableLane): int;

    /**
     * 指定担当班マスター配下の定常タスクをスポットへ一括正規化（個別時間帯担当への区分変更時）
     */
    public function normalizeRoutineToSpotForLaneMaster(Lane $lane): int;

    /**
     * 指定レーンに紐づく全タスクを削除
     */
    public function deleteByTimetableLane(TimetableLane $timetableLane): int;

    /**
     * 新規タスク作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): TimetableTask;

    /**
     * 複数タスクの一括新規作成
     *
     * @param  array<int, array<string, mixed>>  $tasksAttributes
     * @return Collection<int, TimetableTask>
     */
    public function createMany(array $tasksAttributes): Collection;

    /**
     * タスク更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(TimetableTask $task, array $attributes): bool;

    /**
     * タスク削除
     */
    public function delete(TimetableTask $task): bool;

    /**
     * グローバル検索用のクイック検索
     *
     * @return Collection<int, TimetableTask>
     */
    public function searchQuick(string $keyword, int $limit = 5): Collection;
}
