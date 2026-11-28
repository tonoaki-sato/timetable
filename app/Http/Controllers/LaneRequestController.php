<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateLaneRequestStatusRequest;
use App\Models\LaneRequest;
use App\Services\TimetableLaneService;
use Illuminate\Http\JsonResponse;

class LaneRequestController extends Controller
{
    public function __construct(
        protected TimetableLaneService $timetableLaneService
    ) {}

    /**
     * 班長からの人員応援要請・必要機材申請の対応ステータス更新（JsonResponse一本化）
     */
    public function updateStatus(UpdateLaneRequestStatusRequest $request, LaneRequest $laneRequest): JsonResponse
    {
        $this->authorize('update', $laneRequest);

        $validated = $request->validated();

        $laneRequest = $this->timetableLaneService->updateLaneRequestStatus(
            $laneRequest,
            $validated['status'],
            $request->user()?->id
        );

        $laneRequest->loadMissing('timetableLane');
        $timetableId = $laneRequest->timetable_id ? (int) $laneRequest->timetable_id : ($laneRequest->timetableLane?->timetable_id ? (int) $laneRequest->timetableLane->timetable_id : null);
        $counts = $this->timetableLaneService->getPendingLaneRequestCounts($timetableId);
        $presenter = $laneRequest->presenter();

        return response()->json([
            'success' => true,
            'id' => $laneRequest->id,
            'status' => $laneRequest->status,
            'status_label' => $presenter->statusLabel(),
            'pending_count' => $counts['global'],
            'timetable_pending_count' => $counts['timetable'],
            'message' => "班長からの「{$presenter->typeLabel()}」を「{$presenter->statusLabel()}」に更新しました。",
        ]);
    }
}
