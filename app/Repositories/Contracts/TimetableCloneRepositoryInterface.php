<?php

namespace App\Repositories\Contracts;

use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

interface TimetableCloneRepositoryInterface
{
    /**
     * 複製元の対象日に重なる作業タスク一覧を取得
     *
     * @return Collection<int, Task>
     */
    public function getTasksForDate(Carbon|string $date): Collection;

    /**
     * 複製先の作業タスクを作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createTask(array $attributes): Task;
}
