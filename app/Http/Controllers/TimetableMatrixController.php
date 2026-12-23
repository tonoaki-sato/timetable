<?php

namespace App\Http\Controllers;

use App\Models\Timetable;
use App\Services\TimetableGridService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimetableMatrixController extends Controller
{
    public function __construct(
        protected TimetableGridService $gridService,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    /**
     * タイムテーブル（当日進行表・帳票グリッド）の表示
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Timetable::class);

        $context = $this->workspaceContextService->resolve($request);
        $hasExplicitTimetable = $request->filled('timetable_id');
        $selectedTimetableId = $hasExplicitTimetable
            ? $request->integer('timetable_id')
            : $context->timetable?->id;
        $fallbackToClosest = ! $hasExplicitTimetable && $context->edition === null;
        $timeSlotMode = $request->query('time_slot_mode') === 'expanded' ? 'expanded' : 'grouped';
        $showAllSections = $request->boolean('show_all_sections');

        return view(
            'timetables.matrix',
            $this->gridService->getMatrixViewData($selectedTimetableId, $timeSlotMode, $fallbackToClosest, $showAllSections)
        );
    }
}
