<?php

namespace App\Http\Controllers;

use App\Actions\Task\CreateCommonTasksAction;
use App\DTOs\Task\TaskFilterDTO;
use App\Http\Requests\StoreCommonTaskRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Services\TaskService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
        protected TaskService $taskService,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 日時・タスクグループ別 タスク管理画面の表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Task::class);

        $workspaceContext = $this->workspaceContextService->resolve($request);
        $filter = TaskFilterDTO::fromRequest($request);

        return view('tasks.index', $this->taskService->getTasksIndexViewData($filter, $workspaceContext));
    }

    /**
     * 作業タスク新規登録処理
     */
    public function store(StoreTaskRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', Task::class);

        $task = $this->taskService->createTask($request->toTaskAttributes());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "作業タスク「{$task->title}」を登録しました。",
                'task' => $task->presenter()->toModalPayload(),
            ], 201);
        }

        return redirect()->back()
            ->with('success', "作業タスク「{$task->title}」を登録しました。");
    }

    /**
     * 複数タスクグループへの共通タスク一括登録処理
     */
    public function storeCommon(
        StoreCommonTaskRequest $request,
        CreateCommonTasksAction $action
    ): RedirectResponse {
        $this->authorize('create', Task::class);

        $dto = $request->toDto();
        $createdTasks = $action->execute($dto);
        $count = $createdTasks->count();

        return redirect()->back()
            ->with('success', "共通タスク「{$dto->title}」を {$count} グループに一括登録しました。");
    }

    /**
     * 作業タスク個別更新処理
     */
    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $task);

        $updatedTask = $this->taskService->updateTask($task, $request->toTaskAttributes());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "作業タスク「{$updatedTask->title}」を更新しました。",
                'task' => $updatedTask->presenter()->toModalPayload(),
            ]);
        }

        return redirect()->back()
            ->with('success', "作業タスク「{$updatedTask->title}」を更新しました。");
    }

    /**
     * 作業タスク削除処理
     */
    public function destroy(Request $request, Task $task): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $task);

        $title = $task->title;
        $this->taskService->deleteTask($task);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "作業タスク「{$title}」を削除しました。",
            ]);
        }

        return redirect()->back()
            ->with('success', "作業タスク「{$title}」を削除しました。");
    }
}
