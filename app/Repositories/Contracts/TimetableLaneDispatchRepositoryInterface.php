<?php

namespace App\Repositories\Contracts;

use App\Models\TimetableLaneDispatch;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

interface TimetableLaneDispatchRepositoryInterface
{
    /**
     * 指定運行日の全応援派遣履歴を取得（派遣日時降順・ID降順）
     *
     * @return Collection<int, TimetableLaneDispatch>
     */
    public function getForTimetable(int $timetableId): Collection;

    /**
     * 指定運行日の現在応援派遣中一覧を取得
     *
     * @return Collection<int, TimetableLaneDispatch>
     */
    public function getActiveForTimetable(int $timetableId): Collection;

    /**
     * 指定運行日で現在応援派遣中のスタッフID一覧を取得
     *
     * @return list<int>
     */
    public function getActiveDispatchedStaffIds(int $timetableId): array;

    /**
     * 指定運行日・指定スタッフの現在応援派遣中レコードを取得
     */
    public function findActiveForStaff(int $timetableId, int $staffId): ?TimetableLaneDispatch;

    /**
     * IDにより応援派遣レコードを取得（存在しない場合は例外）
     */
    public function findOrFail(int $id): TimetableLaneDispatch;

    /**
     * 新規応援派遣レコードを作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): TimetableLaneDispatch;

    /**
     * 応援派遣レコードを本部帰任済へ更新
     */
    public function markReturned(TimetableLaneDispatch $dispatch, CarbonInterface $returnedAt): bool;

    /**
     * 指定運行日の現在応援派遣中件数を取得
     */
    public function countActiveForTimetable(int $timetableId): int;
}
