<?php

namespace App\Http\Controllers;

use App\Enums\WorkspaceMode;
use App\Services\GlobalDashboardService;
use App\Services\WorkspaceContextService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected GlobalDashboardService $globalDashboardService,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * 本部総合統括ダッシュボードの表示
     */
    public function index(Request $request): View
    {
        $now = Carbon::now('Asia/Tokyo');
        $nowDatetime = $now->translatedFormat('n月j日 (D) H:i:s');
        $context = $this->workspaceContextService->resolve($request, $now);
        $overview = $this->globalDashboardService->getOverview($now, $context);

        return view('dashboard', [
            'overview' => $overview,
            'workspaceContext' => $context,
            'nowDatetime' => $nowDatetime,
        ]);
    }

    /**
     * ダッシュボードのサーバー時刻・稼働ステータス取得（リアルタイム同期用）
     */
    public function realtime(Request $request): JsonResponse
    {
        $now = Carbon::now('Asia/Tokyo');
        $sessionModeRaw = $request->hasSession()
            ? $request->session()->get(WorkspaceContextService::SESSION_MODE)
            : null;
        $sessionTimetableId = $request->hasSession()
            ? $request->session()->get(WorkspaceContextService::SESSION_TIMETABLE_ID)
            : null;

        $mode = is_string($sessionModeRaw) ? WorkspaceMode::tryFrom($sessionModeRaw) : null;
        $timetableId = is_numeric($sessionTimetableId) ? (int) $sessionTimetableId : null;

        $metrics = $this->globalDashboardService->getRealtimeMetrics($now, $mode, $timetableId);

        return response()->json([
            'server_time_ms' => $now->valueOf(),
            'updated_at_label' => $now->format('H:i:s'),
            'status' => 'ok',
            ...$metrics,
        ]);
    }
}
