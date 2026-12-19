<?php

namespace App\Http\Controllers;

use App\Actions\Goza\DownloadGozaRosterPdfAction;
use App\DTOs\Goza\GozaRosterFilterDTO;
use App\Models\GozaApplication;
use App\Services\GozaRosterService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class GozaRosterController extends Controller
{
    public function __construct(
        protected GozaRosterService $rosterService,
        protected WorkspaceContextService $workspaceContextService,
        protected DownloadGozaRosterPdfAction $rosterPdfAction,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', GozaApplication::class);

        $filter = $this->resolveFilterFromRequest($request);
        $canViewSensitive = $request->user()?->can('viewSensitive', GozaApplication::class) ?? false;

        return view(
            'goza.roster.index',
            $this->rosterService->getRosterViewData($filter, $canViewSensitive),
        );
    }

    public function exportPdf(Request $request): Response
    {
        $this->authorize('viewAny', GozaApplication::class);

        $filter = $this->resolveFilterFromRequest($request);
        $canViewSensitive = $request->user()?->can('viewSensitive', GozaApplication::class) ?? false;

        return $this->rosterPdfAction->execute($filter, $canViewSensitive);
    }

    protected function resolveFilterFromRequest(Request $request): GozaRosterFilterDTO
    {
        $query = $request->query();
        if (! $request->filled('festival_edition_id')) {
            $selectedEditionId = $this->workspaceContextService->getSelectedEdition($request)?->id;
            if ($selectedEditionId !== null) {
                $query['festival_edition_id'] = $selectedEditionId;
            }
        }

        return GozaRosterFilterDTO::fromArray($query);
    }
}
