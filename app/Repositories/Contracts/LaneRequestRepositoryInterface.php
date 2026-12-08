<?php

namespace App\Repositories\Contracts;

use App\Models\LaneRequest;
use Illuminate\Database\Eloquent\Collection;

interface LaneRequestRepositoryInterface
{
    /**
     * 指定日別担当班群に紐づく未完了の現場要請を取得
     *
     * @param  array<int, int>  $timetableLaneIds
     * @return Collection<int, LaneRequest>
     */
    public function getPendingForLanes(array $timetableLaneIds, int $limit = 6): Collection;

    /**
     * 指定運行日の人員応援要請（pending / approved）一覧を取得
     *
     * @return Collection<int, LaneRequest>
     */
    public function getPendingStaffingForTimetable(int $timetableId): Collection;

    /**
     * 新規要請を作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): LaneRequest;

    /**
     * 要請を更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(LaneRequest $laneRequest, array $attributes): bool;

    /**
     * 指定タイムテーブルに紐づく要請を一括削除
     */
    public function deleteByTimetableId(int $timetableId): int;

    /**
     * 全運行日における未完了の現場要請総数を取得
     */
    public function countPendingGlobal(): int;

    /**
     * 指定運行日における未完了の現場要請総数を取得
     */
    public function countPendingForTimetable(int $timetableId): int;

    /**
     * 全運行日における直近の未完了現場要請一覧を取得
     *
     * @return Collection<int, LaneRequest>
     */
    public function getRecentPendingGlobal(int $limit = 8): Collection;
}
