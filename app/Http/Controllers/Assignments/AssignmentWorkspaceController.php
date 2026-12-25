<?php

namespace App\Http\Controllers\Assignments;

use App\Http\Controllers\Controller;
use App\Models\EditionSection;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Services\SectionDispatchService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssignmentWorkspaceController extends Controller
{
    public function __construct(
        protected SectionDispatchService $dispatchService,
        protected FestivalEditionRepositoryInterface $editionRepository,
        protected WorkspaceContextService $workspaceContextService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', EditionSection::class);

        $editions = $this->editionRepository->getAllWithCounts();
        $edition = $this->workspaceContextService->resolveEditionForRequest($request);

        if ($edition === null) {
            return view('assignments.index', [
                'edition' => null,
            ]);
        }

        $context = $this->workspaceContextService->resolve($request);
        $initialTab = is_string($request->input('tab')) ? $request->input('tab') : null;
        $dateParam = $request->input('date');
        $allDatesScope = $dateParam === 'all';
        $targetDate = is_string($dateParam) && trim($dateParam) !== '' && $dateParam !== 'all'
            ? $dateParam
            : $context->timetable?->target_date?->toDateString();
        $filterFrom = is_string($request->input('free_from')) ? $request->input('free_from') : null;
        $filterTo = is_string($request->input('free_to')) ? $request->input('free_to') : null;

        $viewData = $this->dispatchService->getAssignmentWorkspaceViewData(
            edition: $edition,
            targetDate: $targetDate,
            initialTab: $initialTab,
            filterFrom: $filterFrom,
            filterTo: $filterTo,
            workspaceMode: $context->mode,
            allDatesScope: $allDatesScope,
        );
        $viewData['editions'] = $editions;
        $viewData['copySourceEditions'] = $editions
            ->reject(static fn (FestivalEdition $e): bool => (int) $e->id === (int) $edition->id)
            ->values();

        return view('assignments.index', $viewData);
    }
}
