<?php

namespace App\Http\Controllers;

use App\Actions\Timetable\ResolveActiveTimetableRedirectAction;
use App\Actions\TimetableTask\CreateCommonTimetableTasksAction;
use App\Http\Requests\StoreCommonTimetableTaskRequest;
use App\Http\Requests\StoreTimetableTaskRequest;
use App\Http\Requests\UpdateTimetableTaskRequest;
use App\Models\Timetable;
use App\Models\TimetableTask;
use App\Services\TimetableTaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimetableTaskController extends Controller
{
    public function __construct(
        protected TimetableTaskService $taskService,
    ) {}

    /**
     * タスク管理（未指定時はアクティブな運行日へリダイレクト）
     */
    public function index(Request $request, ResolveActiveTimetableRedirectAction $redirectAction): View|RedirectResponse
    {
        if ($request->filled('timetable_id')) {
            $timetable = $redirectAction->resolveRequestedOrActive($request->integer('timetable_id'));
            if ($timetable !== null) {
                return $this->indexByTimetable($request, $timetable);
            }
        }

        return $redirectAction->execute($request, 'timetables.tasks.index');
    }

    /**
     * 運行日別 タスク管理画面の表示
     */
    public function indexByTimetable(Request $request, Timetable $timetable): View
    {
        $this->authorize('viewAny', TimetableTask::class);

        $initialLaneId = $request->filled('lane_id') ? $request->integer('lane_id') : null;

        return view('timetable_tasks.index', $this->taskService->getTasksIndexViewData($timetable, $initialLaneId));
    }

    /**
     * 作業タスク新規登録処理
     */
    public function store(StoreTimetableTaskRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', TimetableTask::class);

        $task = $this->taskService->createTask($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "作業タスク「{$task->title}」を登録しました。",
                'task' => $task->presenter()->toModalPayload(),
            ], 201);
        }

        return redirect()->route('timetables.tasks.index', $task->timetable_id)
            ->with('success', "作業タスク「{$task->title}」を登録しました。");
    }

    /**
     * 複数班・全担当班への共通タスク一括登録処理
     */
    public function storeCommon(
        StoreCommonTimetableTaskRequest $request,
        CreateCommonTimetableTasksAction $action
    ): RedirectResponse {
        $this->authorize('create', TimetableTask::class);

        $dto = $request->toDto();
        $createdTasks = $action->execute($dto);
        $count = $createdTasks->count();

        return redirect()->route('timetables.tasks.index', $dto->timetableId)
            ->with('success', "共通タスク「{$dto->title}」を {$count} 班に一括登録しました。");
    }

    /**
     * 作業タスク個別更新処理（担当班移動・内容更新）
     */
    public function update(UpdateTimetableTaskRequest $request, TimetableTask $task): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $task);

        $updatedTask = $this->taskService->updateTask($task, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "作業タスク「{$updatedTask->title}」を更新しました。",
                'task' => $updatedTask->presenter()->toModalPayload(),
            ]);
        }

        return redirect()->route('timetables.tasks.index', $updatedTask->timetable_id)
            ->with('success', "作業タスク「{$updatedTask->title}」を更新しました。");
    }

    /**
     * 作業タスク削除処理
     */
    public function destroy(Request $request, TimetableTask $task): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $task);

        $timetableId = $task->timetable_id;
        $title = $task->title;

        $this->taskService->deleteTask($task);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "作業タスク「{$title}」を削除しました。",
            ]);
        }

        return redirect()->route('timetables.tasks.index', $timetableId)
            ->with('success', "作業タスク「{$title}」を削除しました。");
    }
}
