<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSectionRequestStatusRequest;
use App\Models\SectionRequest;
use App\Services\EditionSectionService;
use Illuminate\Http\JsonResponse;

class SectionRequestController extends Controller
{
    public function __construct(
        protected EditionSectionService $editionSectionService
    ) {}

    /**
     * 班長からの人員応援要請・必要機材申請の対応ステータス更新（JsonResponse一本化）
     */
    public function updateStatus(UpdateSectionRequestStatusRequest $request, SectionRequest $sectionRequest): JsonResponse
    {
        $this->authorize('update', $sectionRequest);

        $validated = $request->validated();

        $sectionRequest = $this->editionSectionService->updateSectionRequestStatus(
            $sectionRequest,
            $validated['status'],
            $request->user()?->id
        );

        $counts = $this->editionSectionService->getPendingSectionRequestCounts($sectionRequest->target_date);
        $presenter = $sectionRequest->presenter();

        return response()->json([
            'success' => true,
            'id' => $sectionRequest->id,
            'status' => $sectionRequest->status,
            'status_label' => $presenter->statusLabel(),
            'pending_count' => $counts['global'],
            'timetable_pending_count' => $counts['date'],
            'message' => "班長からの「{$presenter->typeLabel()}」を「{$presenter->statusLabel()}」に更新しました。",
        ]);
    }
}
