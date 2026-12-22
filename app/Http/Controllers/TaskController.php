<?php

namespace App\Http\Controllers;

use App\Actions\Task\CreateCommonTasksAction;
use App\DTOs\Task\TaskFilterDTO;
use App\Http\Requests\StoreCommonTaskRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\Timetable;
use App\Services\TaskService;
use App\Services\WorkspaceContextService;
use Carbon\Carbon;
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
        $filter = $this->buildFilterFromRequest($request, $workspaceContext->editionTimetables);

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

    /**
     * クエリパラメータから TaskFilterDTO を構築
     *
     * @param  iterable<Timetable>  $editionTimetables
     */
    private function buildFilterFromRequest(Request $request, iterable $editionTimetables): TaskFilterDTO
    {
        $scope = (string) $request->query('scope', '');
        $dateFrom = null;
        $dateTo = null;
        $activePreset = 'edition';

        if ($scope === 'all') {
            $activePreset = 'all';
        } elseif ($request->filled('date')) {
            $parsed = $this->safeParseDate((string) $request->query('date'));
            $dateFrom = $parsed;
            $dateTo = $parsed?->copy();
            $activePreset = 'single';
        } elseif ($request->filled('date_from') || $request->filled('date_to')) {
            $dateFrom = $request->filled('date_from') ? $this->safeParseDate((string) $request->query('date_from')) : null;
            $dateTo = $request->filled('date_to') ? $this->safeParseDate((string) $request->query('date_to')) : null;
            $activePreset = 'custom';
        } else {
            // 初期表示時は全期間（前日〜翌日・単発タスクも含めて見落としを防ぐため、回次期間があれば絞り込み or 全期間）
            $dates = collect($editionTimetables)
                ->filter(fn (Timetable $t): bool => $t->target_date !== null)
                ->sortBy(fn (Timetable $t): string => $t->target_date->toDateString())
                ->values();

            if ($dates->isNotEmpty()) {
                $dateFrom = $dates->first()->target_date->copy();
                $dateTo = $dates->last()->target_date->copy();
                $activePreset = 'edition';
            } else {
                $activePreset = 'all';
            }
        }

        $taskGroupId = $request->filled('task_group_id') && ctype_digit((string) $request->query('task_group_id'))
            ? (int) $request->query('task_group_id')
            : null;

        $laneFilterRaw = (string) $request->query('lane', 'all');
        $laneFilter = ($laneFilterRaw === 'unassigned' || ctype_digit($laneFilterRaw)) ? $laneFilterRaw : 'all';

        $viewMode = $request->query('view') === 'timeline' ? 'timeline' : 'grouped';
        $sort = $request->query('sort') === 'group' ? 'group' : 'datetime';
        $keyword = $request->filled('search') ? (string) $request->query('search') : null;

        return new TaskFilterDTO(
            dateFrom: $dateFrom,
            dateTo: $dateTo,
            taskGroupId: $taskGroupId,
            laneFilter: $laneFilter,
            viewMode: $viewMode,
            keyword: $keyword,
            sort: $sort,
            activePreset: $activePreset,
        );
    }

    private function safeParseDate(string $value): ?Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m-d', substr($value, 0, 10))?->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
