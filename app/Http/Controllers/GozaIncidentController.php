<?php

namespace App\Http\Controllers;

use App\Enums\Goza\GozaIncidentCategory;
use App\Enums\Goza\GozaIncidentSeverity;
use App\Http\Requests\Goza\StoreGozaIncidentRequest;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Models\GozaIncident;
use App\Services\GozaCheckinService;
use App\Services\GozaIncidentService;
use App\Services\WorkspaceContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GozaIncidentController extends Controller
{
    public function __construct(
        protected GozaIncidentService $incidentService,
        protected GozaCheckinService $checkinService,
        protected WorkspaceContextService $workspaceContext,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', GozaIncident::class);

        $edition = $this->resolveEdition($request);

        if ($edition === null) {
            return view('goza.incidents.index', [
                'edition' => null,
                'dayLabels' => [1 => '1日目', 2 => '2日目'],
                'incidents' => collect(),
                'applications' => collect(),
                'boothCodesByVendorId' => [],
                'selectedApplicationId' => null,
                'categories' => GozaIncidentCategory::cases(),
                'severities' => GozaIncidentSeverity::cases(),
            ]);
        }

        $data = $this->incidentService->getScreenData($edition);
        $dayLabels = $this->checkinService->resolveDayLabels($edition);
        $requestedAppId = $request->integer('goza_application_id');
        $selectedApplicationId = $requestedAppId > 0 && $data['applications']->contains('id', $requestedAppId)
            ? $requestedAppId
            : null;

        $boothCodesByVendorId = [];
        $boothMastersByVendor = $this->checkinService->resolveBoothMastersByVendorForEdition((int) $edition->id);
        foreach ($boothMastersByVendor as $vendorId => $booths) {
            $codes = $booths
                ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
                ->filter()
                ->unique()
                ->values()
                ->all();
            if ($codes !== []) {
                $boothCodesByVendorId[(int) $vendorId] = implode(', ', $codes);
            }
        }

        return view('goza.incidents.index', [
            'edition' => $edition,
            'dayLabels' => $dayLabels,
            'incidents' => $data['incidents'],
            'applications' => $data['applications'],
            'boothCodesByVendorId' => $boothCodesByVendorId,
            'selectedApplicationId' => $selectedApplicationId,
            'categories' => GozaIncidentCategory::cases(),
            'severities' => GozaIncidentSeverity::cases(),
        ]);
    }

    public function store(StoreGozaIncidentRequest $request): JsonResponse
    {
        $edition = $this->resolveEditionOrFail($request);
        $incident = $this->incidentService->store($edition, $request->validated(), $request->user()?->id);
        $canDelete = $request->user()?->can('delete', $incident) ?? false;

        return response()->json([
            'message' => '現場インシデント・ルール違反を記録しました。事後評価画面へ自動引き継がれます。',
            'incident' => $this->incidentService->formatIncidentPayload($incident, $canDelete),
            'total_count' => $this->incidentService->countForEdition($edition),
        ], 201);
    }

    public function destroy(GozaIncident $gozaIncident): JsonResponse
    {
        $this->authorize('delete', $gozaIncident);

        $edition = FestivalEdition::find($gozaIncident->festival_edition_id);
        $deletedId = $gozaIncident->id;
        $this->incidentService->delete($gozaIncident);

        return response()->json([
            'message' => 'インシデント記録を削除しました。',
            'deleted_id' => $deletedId,
            'total_count' => $edition !== null ? $this->incidentService->countForEdition($edition) : 0,
        ]);
    }

    protected function resolveEdition(Request $request): ?FestivalEdition
    {
        $editionId = $request->integer('festival_edition_id');
        if ($editionId > 0) {
            return FestivalEdition::find($editionId);
        }

        return $this->workspaceContext->getSelectedEdition($request)
            ?? FestivalEdition::orderedDesc()->first();
    }

    protected function resolveEditionOrFail(Request $request): FestivalEdition
    {
        $editionId = $request->integer('festival_edition_id');
        if ($editionId > 0) {
            return FestivalEdition::findOrFail($editionId);
        }

        return $this->workspaceContext->getSelectedEdition($request)
            ?? FestivalEdition::orderedDesc()->firstOrFail();
    }
}
