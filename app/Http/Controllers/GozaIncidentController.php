<?php

namespace App\Http\Controllers;

use App\Enums\Goza\GozaIncidentCategory;
use App\Enums\Goza\GozaIncidentSeverity;
use App\Http\Requests\Goza\StoreGozaIncidentRequest;
use App\Models\BoothFacilityMaster;
use App\Models\GozaIncident;
use App\Models\Timetable;
use App\Services\GozaCheckinService;
use App\Services\GozaIncidentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GozaIncidentController extends Controller
{
    public function __construct(
        protected GozaIncidentService $incidentService,
        protected GozaCheckinService $checkinService,
    ) {}

    public function index(Request $request, Timetable $timetable): View
    {
        $this->authorize('viewAny', GozaIncident::class);

        $data = $this->incidentService->getScreenData($timetable);
        $requestedAppId = $request->integer('goza_application_id');
        $selectedApplicationId = $requestedAppId > 0 && $data['applications']->contains('id', $requestedAppId)
            ? $requestedAppId
            : null;

        $boothCodesByVendorId = [];
        if ($timetable->festival_edition_id !== null) {
            $boothMastersByVendor = $this->checkinService->resolveBoothMastersByVendorForDay(
                (int) $timetable->festival_edition_id,
                $timetable->resolveEditionDayNumber()
            );
            foreach ($boothMastersByVendor as $vendorId => $booths) {
                $codes = $booths
                    ->map(static fn (BoothFacilityMaster $m): ?string => $m->presenter()->primaryPlacementCode())
                    ->filter()
                    ->values()
                    ->all();
                if ($codes !== []) {
                    $boothCodesByVendorId[(int) $vendorId] = implode(', ', $codes);
                }
            }
        }

        return view('goza.incidents.index', [
            'timetable' => $timetable,
            'incidents' => $data['incidents'],
            'applications' => $data['applications'],
            'boothCodesByVendorId' => $boothCodesByVendorId,
            'selectedApplicationId' => $selectedApplicationId,
            'categories' => GozaIncidentCategory::cases(),
            'severities' => GozaIncidentSeverity::cases(),
        ]);
    }

    public function store(StoreGozaIncidentRequest $request, Timetable $timetable): JsonResponse
    {
        $incident = $this->incidentService->store($timetable, $request->validated(), $request->user()?->id);
        $canDelete = $request->user()?->can('delete', $incident) ?? false;

        return response()->json([
            'message' => '現場インシデント・ルール違反を記録しました。事後評価画面へ自動引き継がれます。',
            'incident' => $this->incidentService->formatIncidentPayload($incident, $timetable, $canDelete),
            'total_count' => $this->incidentService->countForTimetable($timetable),
        ], 201);
    }

    public function destroy(Timetable $timetable, GozaIncident $gozaIncident): JsonResponse
    {
        $this->authorize('delete', $gozaIncident);

        $deletedId = $gozaIncident->id;
        $this->incidentService->delete($gozaIncident);

        return response()->json([
            'message' => 'インシデント記録を削除しました。',
            'deleted_id' => $deletedId,
            'total_count' => $this->incidentService->countForTimetable($timetable),
        ]);
    }
}
