<?php

namespace App\Http\Controllers;

use App\Enums\Goza\GozaAttendanceStatus;
use App\Http\Requests\Goza\UpdateGozaCheckinRequest;
use App\Http\Requests\Goza\UpdateGozaEquipmentHandoverRequest;
use App\Http\Requests\Goza\UpdateGozaExtinguisherDistributionRequest;
use App\Http\Requests\Goza\UpdateGozaSetupCheckRequest;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaExtinguisherAllocation;
use App\Models\Timetable;
use App\Services\GozaCheckinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GozaCheckinController extends Controller
{
    public function __construct(
        protected GozaCheckinService $checkinService,
    ) {}

    /**
     * 動線1: 本陣受付（9:00〜）・集金・支給・日別備品引渡返却画面
     */
    public function index(Request $request, Timetable $timetable): View
    {
        $this->authorize('viewAny', GozaDayCheckin::class);

        $search = $request->string('search')->toString();
        $filter = $request->string('filter')->toString();
        $data = $this->checkinService->getReceptionData($timetable);

        return view('goza.checkin.index', [
            'timetable' => $timetable,
            'rows' => $data['rows'],
            'bagPrices' => $data['bag_prices'],
            'summary' => $data['summary'],
            'search' => $search,
            'filter' => $filter,
            'attendanceStatuses' => GozaAttendanceStatus::cases(),
        ]);
    }

    /**
     * 本陣受付・集金・支給・追加ゴミ袋販売記録を更新
     */
    public function update(UpdateGozaCheckinRequest $request, Timetable $timetable, GozaApplication $application): JsonResponse
    {
        $this->checkinService->recordReception($timetable, $application, $request->validated());
        $vendorName = $application->vendor?->name ?? $application->application_code;
        $payload = $this->checkinService->buildReceptionJsonPayload($timetable, $application);

        return response()->json([
            'message' => "「{$vendorName}（{$application->application_code}）」の当日受付・集金情報を保存しました。",
            ...$payload,
        ]);
    }

    /**
     * 日別 貸出備品引渡・返却記録を更新（1日目返却 → 2日目再貸出対応）
     */
    public function updateHandovers(UpdateGozaEquipmentHandoverRequest $request, Timetable $timetable, GozaApplication $application): JsonResponse
    {
        $this->checkinService->recordEquipmentHandovers($timetable, $application, $request->validated('items'));
        $vendorName = $application->vendor?->name ?? $application->application_code;
        $payload = $this->checkinService->buildReceptionJsonPayload($timetable, $application);

        return response()->json([
            'message' => "「{$vendorName}」の本日分の貸出備品引渡・返却状況を記録しました。",
            ...$payload,
        ]);
    }

    /**
     * 動線2: 設営確認（10:00〜11:00）＆ 消火器ブース持参配布・回収（17:00〜）巡回画面
     */
    public function setupPatrol(Timetable $timetable): View
    {
        $this->authorize('viewAny', GozaDayCheckin::class);

        $data = $this->checkinService->getSetupPatrolData($timetable);

        return view('goza.checkin.setup_patrol', [
            'timetable' => $timetable,
            'patrolBooths' => $data['patrol_booths'],
            'extinguisherTasks' => $data['extinguisher_tasks'],
            'summary' => $data['summary'],
        ]);
    }

    /**
     * 設営確認チェック項目を更新
     */
    public function updateSetupCheck(UpdateGozaSetupCheckRequest $request, Timetable $timetable, GozaApplication $application): JsonResponse
    {
        $this->checkinService->recordSetupCheck($timetable, $application, $request->validated());
        $vendorName = $application->vendor?->name ?? $application->application_code;
        $payload = $this->checkinService->buildSetupCheckJsonPayload($timetable, $application);

        return response()->json([
            'message' => "「{$vendorName}」の設営確認チェックを更新しました。",
            ...$payload,
        ]);
    }

    /**
     * 設営巡回時の消火器ブース持参配布・回収状態を更新
     */
    public function updateExtinguisherDistribution(
        UpdateGozaExtinguisherDistributionRequest $request,
        Timetable $timetable,
        GozaExtinguisherAllocation $gozaExtinguisherAllocation,
    ): JsonResponse {
        $action = (string) $request->validated('action');
        $updated = $this->checkinService->updateExtinguisherDistribution($timetable, $gozaExtinguisherAllocation, $action);

        $actionLabel = match ($action) {
            'distribute' => 'ブースへ持参配布完了（時刻記録）',
            'collect' => '回収完了（時刻記録）',
            default => '配布予定へリセット',
        };
        $payload = $this->checkinService->buildExtinguisherJsonPayload($timetable, $updated);

        return response()->json([
            'message' => "消火器 {$updated->extinguisher_code} を「{$actionLabel}」に更新しました。",
            ...$payload,
        ]);
    }
}
