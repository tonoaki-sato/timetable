<?php

namespace App\Actions\Task;

use App\DTOs\Task\CreateCommonTaskDTO;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Database\Eloquent\Collection;

class CreateCommonTasksAction
{
    public function __construct(
        protected TaskService $taskService,
    ) {}

    /**
     * 指定された複数タスクグループへ共通タスクを一括作成する
     *
     * @return Collection<int, Task>
     */
    public function execute(CreateCommonTaskDTO $dto): Collection
    {
        return $this->taskService->createCommonTasksForGroups($dto);
    }
}
