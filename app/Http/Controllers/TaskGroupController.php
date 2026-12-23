<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignTaskGroupSectionRequest;
use App\Http\Requests\DestroyTaskGroupRequest;
use App\Http\Requests\ReorderTaskGroupsRequest;
use App\Http\Requests\StoreTaskGroupRequest;
use App\Http\Requests\UpdateTaskGroupRequest;
use App\Models\TaskGroup;
use App\Services\TaskGroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class TaskGroupController extends Controller
{
    public function __construct(
        protected TaskGroupService $taskGroupService,
    ) {}

    /**
     * タスクグループ新規登録（担当班未割当可）
     */
    public function store(StoreTaskGroupRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorize('create', TaskGroup::class);

        $group = $this->taskGroupService->createTaskGroup($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "タスクグループ「{$group->name}」を作成しました。",
                'task_group' => $group->presenter()->toModalPayload(),
            ], 201);
        }

        return redirect()->back()
            ->with('success', "タスクグループ「{$group->name}」を作成しました。");
    }

    /**
     * タスクグループ更新
     */
    public function update(UpdateTaskGroupRequest $request, TaskGroup $taskGroup): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $taskGroup);

        $updated = $this->taskGroupService->updateTaskGroup($taskGroup, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "タスクグループ「{$updated->name}」を更新しました。",
                'task_group' => $updated->presenter()->toModalPayload(),
            ]);
        }

        return redirect()->back()
            ->with('success', "タスクグループ「{$updated->name}」を更新しました。");
    }

    /**
     * タスクグループへの担当班後付け割当・変更・解除
     */
    public function assignSection(AssignTaskGroupSectionRequest $request, TaskGroup $taskGroup): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $taskGroup);

        $sectionId = $request->validated('section_id');
        $result = $this->taskGroupService->assignSection($taskGroup, $sectionId !== null ? (int) $sectionId : null);
        /** @var TaskGroup $updated */
        $updated = $result['task_group'];
        $normalizedCount = (int) $result['normalized_count'];

        $sectionText = $updated->section ? "「{$updated->section->name}」" : '未割当';
        $message = "タスクグループ「{$updated->name}」の担当班を{$sectionText}に設定しました。";
        if ($normalizedCount > 0) {
            $message .= "（個別時間帯担当班のため、定常タスク {$normalizedCount} 件をスポットへ変更しました）";
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'normalized_count' => $normalizedCount,
                'task_group' => $updated->presenter()->toModalPayload(),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * タスクグループ表示順の一括更新
     */
    public function reorder(ReorderTaskGroupsRequest $request): JsonResponse
    {
        $this->authorize('update', TaskGroup::class);

        $this->taskGroupService->reorderTaskGroups($request->validated('task_group_ids'));

        return response()->json([
            'success' => true,
            'message' => 'タスクグループの並び順を更新しました。',
        ]);
    }

    /**
     * タスクグループ削除（移行・カスケード・空確認）
     */
    public function destroy(DestroyTaskGroupRequest $request, TaskGroup $taskGroup): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $taskGroup);

        $migrateToId = $request->filled('migrate_to_task_group_id')
            ? (int) $request->validated('migrate_to_task_group_id')
            : null;
        $cascadeDelete = $request->boolean('cascade_delete_tasks');

        $result = $this->taskGroupService->deleteTaskGroupWithStrategy($taskGroup, $migrateToId, $cascadeDelete);

        $isSuccess = in_array($result['status'], ['deleted', 'migrated', 'cascaded'], true);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => $isSuccess,
                'status' => $result['status'],
                'message' => $result['message'],
            ], $isSuccess ? 200 : 422);
        }

        return redirect()->back()
            ->with($isSuccess ? 'success' : 'error', $result['message']);
    }
}
