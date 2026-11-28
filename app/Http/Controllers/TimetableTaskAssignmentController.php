<?php

namespace App\Http\Controllers;

use App\Actions\TaskAssignment\AssignStaffAction;
use App\Actions\TaskAssignment\AutoAssignLanePoolAction;
use App\Actions\TaskAssignment\BulkAssignStaffAction;
use App\Actions\TaskAssignment\SwapStaffAssignmentAction;
use App\Http\Requests\AssignStaffRequest;
use App\Http\Requests\BulkAssignStaffRequest;
use App\Http\Requests\SwapStaffRequest;
use App\Http\Requests\UpdateAttendanceRequest;
use App\Http\Resources\TimetableTaskAssignModalResource;
use App\Models\Staff;
use App\Models\TaskStaffAssignment;
use App\Models\TimetableTask;
use App\Services\StaffAllocationService;
use App\Services\TimetableTaskAssignmentService;
use DomainException;
use Illuminate\Http\JsonResponse;

class TimetableTaskAssignmentController extends Controller
{
    public function __construct(
        protected TimetableTaskAssignmentService $taskAssignmentService,
        protected StaffAllocationService $allocationService,
        protected AssignStaffAction $assignStaffAction,
        protected BulkAssignStaffAction $bulkAssignStaffAction,
        protected AutoAssignLanePoolAction $autoAssignLanePoolAction,
        protected SwapStaffAssignmentAction $swapStaffAction
    ) {}

    /**
     * スタッフのタスク割り当て処理（重複検知および強制承認対応・JsonResponse一本化）
     */
    public function assignStaff(AssignStaffRequest $request, TimetableTask $task): JsonResponse
    {
        $this->authorize('update', $task);

        $staffId = (int) $request->validated('staff_id');
        $roleDescription = $request->validated('role_description');
        $isForced = $request->boolean('force');

        $result = $this->assignStaffAction->execute($task, $staffId, $roleDescription, $isForced);

        if (! $result['success'] && $result['has_conflict']) {
            $conflictingTask = $result['conflicting_task'];
            $conflictingLane = $conflictingTask?->presenter()->laneNameLabel() ?: '担当班未設定';
            $startTime = substr($conflictingTask?->start_time ?? '', 0, 5);
            $endTime = substr($conflictingTask?->end_time ?? '', 0, 5);

            return response()->json([
                'has_conflict' => true,
                'message' => $result['message'],
                'conflicting_task' => [
                    'id' => $conflictingTask?->id,
                    'title' => $conflictingTask?->title,
                    'lane' => $conflictingLane,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                ],
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
        ]);
    }

    /**
     * スタッフのタスク複数一括割り当て処理（重複検知および強制承認対応・JsonResponse一本化）
     */
    public function bulkAssignStaff(BulkAssignStaffRequest $request, TimetableTask $task): JsonResponse
    {
        $this->authorize('update', $task);

        $staffIds = $request->validated('staff_ids');
        $roleDescription = $request->validated('role_description');
        $isForced = $request->boolean('force');

        $result = $this->bulkAssignStaffAction->execute($task, $staffIds, $roleDescription, $isForced);

        if (! $result['success'] && $result['has_conflict']) {
            return response()->json([
                'has_conflict' => true,
                'message' => $result['message'],
                'conflicts' => $result['conflicts'],
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'assigned_count' => $result['assigned_count'],
        ]);
    }

    /**
     * 班（レーン）専属メンバーの自動一括割り当て処理（JsonResponse一本化）
     */
    public function assignLanePool(TimetableTask $task): JsonResponse
    {
        $this->authorize('update', $task);

        $result = $this->autoAssignLanePoolAction->execute($task);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], $result['status_code']);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'assigned_count' => $result['assigned_count'],
        ]);
    }

    /**
     * クイックアサインモーダル用のタスク詳細・スタッフ候補データ取得 (JSON)
     */
    public function getAssignModalData(TimetableTask $task): JsonResponse
    {
        $this->authorize('view', $task);

        $detailedTask = $this->taskAssignmentService->getTaskDetails($task->id) ?? $task;
        $activeStaff = $this->taskAssignmentService->getActiveStaff();
        $prioritizedStaff = $this->allocationService->getPrioritizedStaffForTask($detailedTask, $activeStaff);

        return response()->json((new TimetableTaskAssignModalResource($detailedTask, $prioritizedStaff))->resolve());
    }

    /**
     * スタッフの交代（ワンタップ代替補充）処理（JsonResponse一本化）
     */
    public function swapStaff(SwapStaffRequest $request, TimetableTask $task): JsonResponse
    {
        $this->authorize('update', $task);

        $oldStaffId = (int) $request->validated('old_staff_id');
        $newStaffId = (int) $request->validated('new_staff_id');
        $roleDescription = $request->validated('role_description');
        $isForced = $request->boolean('force');

        $result = $this->swapStaffAction->execute($task, $oldStaffId, $newStaffId, $roleDescription, $isForced);

        if (! $result['success']) {
            if ($result['has_conflict'] ?? false) {
                return response()->json([
                    'success' => false,
                    'has_conflict' => true,
                    'conflict_task' => $result['conflict_task'],
                    'message' => $result['message'],
                ], 409);
            }

            return response()->json(['success' => false, 'message' => $result['message']], $result['status_code'] ?? 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
        ]);
    }

    /**
     * スタッフの割り当て解除処理（JsonResponse一本化）
     */
    public function removeStaff(TimetableTask $task, Staff $staff): JsonResponse
    {
        $this->authorize('update', $task);

        try {
            $this->taskAssignmentService->removeStaff($task, $staff->id);
        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "スタッフ「{$staff->name}」の割り当てを解除しました。",
        ]);
    }

    /**
     * 出欠ステータスの更新処理（JsonResponse一本化）
     */
    public function updateAttendance(UpdateAttendanceRequest $request, TimetableTask $task, TaskStaffAssignment $assignment): JsonResponse
    {
        $this->authorize('update', $task);

        if ((int) $assignment->timetable_task_id !== (int) $task->id) {
            abort(404, '指定されたタスクに該当するアサイン情報が見つかりません。');
        }

        $status = (string) $request->validated('attendance_status');
        $this->taskAssignmentService->updateAttendanceStatus($assignment->id, $status);

        $assignment->refresh();
        $task->load('assignments');
        $statusLabel = $assignment->presenter()->attendanceStatusLabel();

        return response()->json([
            'success' => true,
            'message' => "出欠ステータスを「{$statusLabel}」に更新しました。",
            'assignment' => [
                'id' => $assignment->id,
                'staff_id' => $assignment->staff_id,
                'attendance_status' => $assignment->attendance_status,
                'attendance_status_label' => $statusLabel,
            ],
            'task' => [
                'id' => $task->id,
                'assigned_count' => $task->assigned_count,
                'is_satisfied' => $task->is_satisfied,
                'shortage_count' => $task->shortage_count,
            ],
        ]);
    }
}
