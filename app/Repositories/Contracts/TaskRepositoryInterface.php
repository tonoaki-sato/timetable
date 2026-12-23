<?php

namespace App\Repositories\Contracts;

use App\DTOs\Task\TaskFilterDTO;
use App\Models\Section;
use App\Models\Task;
use App\Models\TaskGroup;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

interface TaskRepositoryInterface
{
    /**
     * IDによるタスク取得（タスクグループ・担当班付き）
     */
    public function findById(int $id): ?Task;

    /**
     * フィルタ条件に合致するタスク一覧を取得（日時順）
     *
     * @return Collection<int, Task>
     */
    public function getFiltered(TaskFilterDTO $filter): Collection;

    /**
     * 指定日に重なるタスク一覧を取得（担当班ID絞り込み対応）
     *
     * @param  array<int, int>|null  $sectionIds
     * @return Collection<int, Task>
     */
    public function getOverlappingDate(Carbon|string $date, ?array $sectionIds = null): Collection;

    /**
     * 指定日時範囲 [$from, $to) に重なるタスク一覧を取得（担当班ID絞り込み対応）
     *
     * @param  array<int, int>|null  $sectionIds
     * @return Collection<int, Task>
     */
    public function getOverlappingDateRange(Carbon $from, Carbon $to, ?array $sectionIds = null): Collection;

    /**
     * 指定日時に進行中のタスク一覧を取得
     *
     * @return Collection<int, Task>
     */
    public function getOngoingAt(Carbon $now): Collection;

    /**
     * 指定日時以降・上限日時までに開始予定のタスク一覧を取得
     *
     * @return Collection<int, Task>
     */
    public function getUpcomingAfter(Carbon $now, Carbon $until, int $limit = 0): Collection;

    /**
     * 日付範囲内の各日ごとのタスク件数・班未割当タスク件数・未割当グループID集合を集計
     *
     * @return array<string, array{count: int, unassigned_count: int, unassigned_group_ids: array<int, int>}>
     */
    public function countByDateRangeGroupedByDate(Carbon $from, Carbon $to): array;

    /**
     * 指定タスクグループ配下のタスク件数を取得
     */
    public function countByTaskGroup(TaskGroup $taskGroup): int;

    /**
     * 指定グループの全タスクを別グループへ一括移行（移行先が個別時間帯担当班の場合はスポットへ正規化）
     */
    public function migrateGroupTasks(TaskGroup $source, TaskGroup $target): int;

    /**
     * 指定グループに紐づく全タスクを削除
     */
    public function deleteByTaskGroup(TaskGroup $taskGroup): int;

    /**
     * 指定タスクグループ配下の定常タスクをスポットへ一括正規化
     */
    public function normalizeRoutineToSpotForTaskGroup(TaskGroup $taskGroup): int;

    /**
     * 指定担当班マスター配下の全タスクグループの定常タスクをスポットへ一括正規化
     */
    public function normalizeRoutineToSpotForSectionMaster(Section $section): int;

    /**
     * 新規タスク作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Task;

    /**
     * 複数タスクの一括新規作成
     *
     * @param  array<int, array<string, mixed>>  $tasksAttributes
     * @return Collection<int, Task>
     */
    public function createMany(array $tasksAttributes): Collection;

    /**
     * タスク更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Task $task, array $attributes): bool;

    /**
     * タスク削除
     */
    public function delete(Task $task): bool;

    /**
     * グローバル検索用のクイック検索
     *
     * @return Collection<int, Task>
     */
    public function searchQuick(string $keyword, int $limit = 5): Collection;
}
