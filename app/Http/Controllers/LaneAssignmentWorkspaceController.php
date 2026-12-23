<?php

namespace App\Http\Controllers;

use App\Actions\Lane\DownloadLaneRollCallPdfAction;
use App\Actions\Timetable\DownloadTimetableAssignmentsPdfAction;
use App\Http\Requests\AttachFixedStaffRequest;
use App\Http\Requests\StoreLaneDispatchRequest;
use App\Models\EditionLane;
use App\Models\FestivalEdition;
use App\Models\LaneDispatch;
use App\Models\Staff;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\LaneDispatchService;
use App\Services\WorkspaceContextService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LaneAssignmentWorkspaceController extends Controller
{
    public function __construct(
        protected LaneDispatchService $dispatchService,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 班別人員配置（回次共通）・本部一時応援派遣（日付単位）ワークスペース画面の表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', EditionLane::class);

        $editions = $this->editionRepository->getAllWithCounts();
        $edition = $this->resolveEdition($request, $editions);

        if ($edition === null) {
            return view('assignments.index', [
                'edition' => null,
                'editions' => $editions,
            ]);
        }

        $initialTab = is_string($request->input('tab')) ? $request->input('tab') : null;
        $targetDate = is_string($request->input('date')) && trim($request->input('date')) !== ''
            ? $request->input('date')
            : $this->workspaceContextService->getSelectedTimetable($request)?->target_date?->toDateString();

        $viewData = $this->dispatchService->getAssignmentWorkspaceViewData($edition, $targetDate, $initialTab);
        $viewData['editions'] = $editions;

        return view('assignments.index', $viewData);
    }

    /**
     * 担当班への固定メンバー追加（回次共通）
     */
    public function attachFixedStaff(AttachFixedStaffRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);
        $editionLane = EditionLane::findOrFail((int) $validated['edition_lane_id']);
        $staffId = (int) $validated['staff_id'];

        try {
            $this->dispatchService->attachFixedStaff($edition, $editionLane, $staffId);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $message = "「{$editionLane->name}」に固定メンバーを追加しました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()->route('assignments.index', [
            'festival_edition_id' => $edition->id,
            'tab' => 'fixed',
        ])->with('success', $message);
    }

    /**
     * 担当班からの固定メンバー解除（回次共通）
     */
    public function detachFixedStaff(
        Request $request,
        EditionLane $editionLane,
        Staff $staff
    ): RedirectResponse|JsonResponse {
        $this->authorize('update', $editionLane);

        $edition = $editionLane->festivalEdition;
        if ($edition === null) {
            abort(404);
        }

        try {
            $this->dispatchService->detachFixedStaff($edition, $editionLane, (int) $staff->id);
        } catch (DomainException $e) {
            return $this->domainErrorResponse($request, $e);
        }

        $message = "「{$editionLane->name}」から {$staff->name} さんを解除しました。";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()->route('assignments.index', [
            'festival_edition_id' => $edition->id,
            'tab' => 'fixed',
        ])->with('success', $message);
    }

    /**
     * 本部固定メンバーを他班へ一時応援派遣（日付単位）
     */
    public function storeDispatch(StoreLaneDispatchRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $edition = FestivalEdition::findOrFail((int) $validated['festival_edition_id']);
        $targetDate = (string) $validated['target_date'];

        try {
            $dispatches = $this->dispatchService->dispatchFromHeadquarters(
                edition: $edition,
                targetDate: $targetDate,
                sourceLaneId: (int) $validated['source_lane_id'],
                targetLaneId: (int) $validated['target_lane_id'],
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

        return redirect()->route('assignments.index', [
            'festival_edition_id' => $edition->id,
            'date' => $targetDate,
            'tab' => 'dispatch',
        ])->with('success', $message);
    }

    /**
     * 一時応援派遣中のスタッフを本部へ帰任
     */
    public function returnDispatch(Request $request, LaneDispatch $dispatch): RedirectResponse|JsonResponse
    {
        $this->authorize('update', EditionLane::class);

        try {
            $returned = $this->dispatchService->returnToHeadquarters($dispatch);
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

        return redirect()->route('assignments.index', array_filter([
            'festival_edition_id' => $returned->festival_edition_id,
            'date' => $returned->target_date?->toDateString(),
            'tab' => 'dispatch',
        ]))->with('success', $message);
    }

    /**
     * 開催回次別 班別人員配置・応援一覧表PDF（またはHTMLプレビュー）
     */
    public function printAssignments(
        Request $request,
        DownloadTimetableAssignmentsPdfAction $downloadAction
    ): Response|View {
        $this->authorize('viewAny', EditionLane::class);

        $editions = $this->editionRepository->getAllWithCounts();
        $edition = $this->resolveEdition($request, $editions);
        if ($edition === null) {
            abort(404, '対象の開催回次が見つかりません。');
        }

        $targetDate = is_string($request->input('date')) && trim($request->input('date')) !== ''
            ? Carbon::parse($request->input('date'))->startOfDay()
            : $this->workspaceContextService->getSelectedTimetable($request)?->target_date?->copy()->startOfDay();

        if ($request->boolean('preview')) {
            return view('timetables.print_assignments', $downloadAction->buildViewData($edition, $targetDate));
        }

        return $downloadAction->execute($edition, $targetDate);
    }

    /**
     * 開催回次内の全担当班 現場点呼表PDF一括ダウンロード
     */
    public function printRollCall(
        Request $request,
        DownloadLaneRollCallPdfAction $rollCallPdfAction
    ): Response {
        $this->authorize('viewAny', EditionLane::class);

        $editions = $this->editionRepository->getAllWithCounts();
        $edition = $this->resolveEdition($request, $editions);
        if ($edition === null) {
            abort(404, '対象の開催回次が見つかりません。');
        }

        $targetDate = is_string($request->input('date')) && trim($request->input('date')) !== ''
            ? Carbon::parse($request->input('date'))->startOfDay()
            : $this->workspaceContextService->getSelectedTimetable($request)?->target_date?->copy()->startOfDay();

        return $rollCallPdfAction->executeForEdition($edition, $targetDate);
    }

    /**
     * 指定担当班の現場点呼表PDFダウンロード
     */
    public function printLaneRollCall(
        Request $request,
        EditionLane $editionLane,
        DownloadLaneRollCallPdfAction $rollCallPdfAction
    ): Response {
        $this->authorize('view', $editionLane);

        $targetDate = is_string($request->input('date')) && trim($request->input('date')) !== ''
            ? Carbon::parse($request->input('date'))->startOfDay()
            : $this->workspaceContextService->getSelectedTimetable($request)?->target_date?->copy()->startOfDay();

        return $rollCallPdfAction->executeForEditionLane($editionLane, includeChildren: false, targetDate: $targetDate);
    }

    /**
     * @param  Collection<int, FestivalEdition>  $editions
     */
    protected function resolveEdition(Request $request, $editions): ?FestivalEdition
    {
        if ($request->filled('festival_edition_id') && is_numeric($request->input('festival_edition_id'))) {
            $found = $editions->firstWhere('id', (int) $request->input('festival_edition_id'));
            if ($found instanceof FestivalEdition) {
                return $found;
            }
        }

        return $this->workspaceContextService->getSelectedEdition($request) ?? $editions->first();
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
