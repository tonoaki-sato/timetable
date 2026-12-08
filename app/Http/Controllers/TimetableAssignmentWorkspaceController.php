<?php

namespace App\Http\Controllers;

use App\Actions\Timetable\ResolveActiveTimetableRedirectAction;
use App\Http\Requests\AttachFixedStaffRequest;
use App\Http\Requests\StoreTimetableLaneDispatchRequest;
use App\Models\Staff;
use App\Models\Timetable;
use App\Models\TimetableLane;
use App\Models\TimetableLaneDispatch;
use App\Services\TimetableLaneDispatchService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimetableAssignmentWorkspaceController extends Controller
{
    public function __construct(
        protected TimetableLaneDispatchService $dispatchService,
    ) {}

    /**
     * 班別人員配置・本部一時応援派遣ワークスペースへのリダイレクト
     */
    public function redirect(Request $request, ResolveActiveTimetableRedirectAction $redirectAction): RedirectResponse
    {
        return $redirectAction->execute($request, 'timetables.assignments');
    }

    /**
     * 班別人員配置・本部一時応援派遣ワークスペース画面の表示
     */
    public function index(Request $request, Timetable $timetable): View
    {
        $this->authorize('view', $timetable);

        $initialTab = $request->input('tab');

        return view(
            'timetables.assignments.index',
            $this->dispatchService->getAssignmentWorkspaceViewData(
                $timetable,
                is_string($initialTab) ? $initialTab : null
            )
        );
    }

    /**
     * 担当班への固定メンバー追加
     */
    public function attachFixedStaff(AttachFixedStaffRequest $request, Timetable $timetable): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $timetable);

        $validated = $request->validated();
        $timetableLane = TimetableLane::findOrFail((int) $validated['timetable_lane_id']);
        $staffId = (int) $validated['staff_id'];

        try {
            $this->dispatchService->attachFixedStaff($timetable, $timetableLane, $staffId);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $message = "「{$timetableLane->name}」に固定メンバーを追加しました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()->route('timetables.assignments', ['timetable' => $timetable, 'tab' => 'fixed'])
            ->with('success', $message);
    }

    /**
     * 担当班からの固定メンバー解除
     */
    public function detachFixedStaff(
        Request $request,
        Timetable $timetable,
        TimetableLane $timetableLane,
        Staff $staff
    ): RedirectResponse|JsonResponse {
        $this->authorize('update', $timetable);

        try {
            $this->dispatchService->detachFixedStaff($timetable, $timetableLane, (int) $staff->id);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $message = "「{$timetableLane->name}」から {$staff->name} さんを解除しました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()->route('timetables.assignments', ['timetable' => $timetable, 'tab' => 'fixed'])
            ->with('success', $message);
    }

    /**
     * 本部固定メンバーを他班へ一時応援派遣
     */
    public function storeDispatch(StoreTimetableLaneDispatchRequest $request, Timetable $timetable): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $timetable);

        $validated = $request->validated();

        try {
            $dispatches = $this->dispatchService->dispatchFromHeadquarters(
                timetable: $timetable,
                sourceTimetableLaneId: (int) $validated['source_timetable_lane_id'],
                targetTimetableLaneId: (int) $validated['target_timetable_lane_id'],
                staffIds: $validated['staff_ids'],
                laneRequestId: isset($validated['lane_request_id']) ? (int) $validated['lane_request_id'] : null,
                notes: isset($validated['notes']) && trim((string) $validated['notes']) !== '' ? trim((string) $validated['notes']) : null,
                userId: $request->user()?->id,
            );
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $count = $dispatches->count();
        $message = "{$count} 名を応援先班へ一時応援派遣しました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'count' => $count,
            ], 201);
        }

        return redirect()->route('timetables.assignments', ['timetable' => $timetable, 'tab' => 'dispatch'])
            ->with('success', $message);
    }

    /**
     * 一時応援派遣中のスタッフを本部へ帰任
     */
    public function returnDispatch(
        Request $request,
        Timetable $timetable,
        TimetableLaneDispatch $dispatch
    ): RedirectResponse|JsonResponse {
        $this->authorize('update', $timetable);

        try {
            $returned = $this->dispatchService->returnToHeadquarters($timetable, $dispatch);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $staffName = $returned->staff?->name ?? 'スタッフ';
        $message = "{$staffName} さんを本部へ帰任させました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'dispatch' => $returned,
            ]);
        }

        return redirect()->route('timetables.assignments', ['timetable' => $timetable, 'tab' => 'dispatch'])
            ->with('success', $message);
    }

    protected function domainErrorResponse(Request $request, DomainException $e): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return back()->with('error', $e->getMessage())->withInput();
    }
}
