<?php

namespace App\Repositories\Eloquent;

use App\Models\Task;
use App\Repositories\Contracts\TimetableCloneRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Override;

class TimetableCloneRepository implements TimetableCloneRepositoryInterface
{
    #[Override]
    public function getTasksForDate(Carbon|string $date): Collection
    {
        return Task::query()
            ->with(['taskGroup.section'])
            ->overlappingDate($date)
            ->orderedBySchedule()
            ->get();
    }

    #[Override]
    public function createTask(array $attributes): Task
    {
        return Task::create($attributes);
    }
}
