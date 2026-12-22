<?php

namespace App\Repositories\Contracts;

use App\Models\Task;
use App\Models\TimetableLane;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

interface TimetableCloneRepositoryInterface
{
    /**
     * 複製元の担当班編成一覧を固定スタッフ付きで取得
     *
     * @return Collection<int, TimetableLane>
     */
    public function getLanesWithFixedStaff(int $timetableId): Collection;

    /**
     * 複製先の日別担当班編成を作成し、必要に応じて固定スタッフを同期
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<int, int>  $fixedStaffIds
     */
    public function createTimetableLane(array $attributes, array $fixedStaffIds = []): TimetableLane;

    /**
     * 複製先の日別担当班編成に親班IDを設定（2パス目処理用）
     */
    public function updateTimetableLaneParent(TimetableLane $timetableLane, int $parentTimetableLaneId): void;

    /**
     * 複製元の対象日・対象担当班IDに該当する作業タスク一覧を取得
     *
     * @param  array<int, int>  $laneIds
     * @return Collection<int, Task>
     */
    public function getTasksForDateAndLaneIds(Carbon|string $date, array $laneIds): Collection;

    /**
     * 複製先の作業タスクを作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createTask(array $attributes): Task;
}
