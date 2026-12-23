<?php

namespace App\Repositories\Contracts;

use App\Models\LaneRequest;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

interface LaneRequestRepositoryInterface
{
    /**
     * 指定実施日における未完了の現場要請一覧を取得
     *
     * @return Collection<int, LaneRequest>
     */
    public function getPendingForDate(Carbon|string $date, int $limit = 6): Collection;

    /**
     * 指定実施日の人員応援要請（pending / approved）一覧を取得
     *
     * @return Collection<int, LaneRequest>
     */
    public function getPendingStaffingForDate(Carbon|string $date): Collection;

    /**
     * 指定実施日・担当班ID群の要請一覧を取得
     *
     * @param  array<int, int>  $laneIds
     * @return Collection<int, LaneRequest>
     */
    public function getForDateAndLaneIds(Carbon|string $date, array $laneIds): Collection;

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
     * 全日程における未完了の現場要請総数を取得
     */
    public function countPendingGlobal(): int;

    /**
     * 指定実施日における未完了の現場要請総数を取得
     */
    public function countPendingForDate(Carbon|string $date): int;

    /**
     * 全日程における直近の未完了現場要請一覧を取得
     *
     * @return Collection<int, LaneRequest>
     */
    public function getRecentPendingGlobal(int $limit = 8): Collection;
}
