<?php

namespace App\Http\Controllers;

use App\Models\LogisticsOperation;
use App\Services\LogisticsOperationService;
use App\Services\LogisticsTimelineService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogisticsTimelineController extends Controller
{
    public function __construct(
        protected LogisticsOperationService $logisticsService,
        protected LogisticsTimelineService $timelineService,
    ) {}

    /**
     * 班別・作業主体別 搬入出タイムライン（ガントチャート）の表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', LogisticsOperation::class);

        $edition = $this->logisticsService->resolveEdition(
            $request->integer('festival_edition_id') ?: null,
            $request
        );

        if ($edition === null) {
            return view('logistics.timeline', [
                'edition' => null,
                'operations' => collect(),
                'actorRows' => [],
                'dateBlocks' => [],
                'unspecifiedDateOperations' => collect(),
                'totalCount' => 0,
                'plannedCount' => 0,
                'inProgressCount' => 0,
                'completedCount' => 0,
            ]);
        }

        return view('logistics.timeline', $this->timelineService->getTimelineViewData($edition));
    }
}
